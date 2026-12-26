<?php

declare(strict_types=1);

namespace Rocket\Foundation;

use Closure;
use ErrorException;
use LogicException;
use Psr\Log\LoggerInterface;
use ReflectionFunction;
use ReflectionMethod;
use Rocket\Container\Container;
use Rocket\Http\Guard;
use Rocket\Http\Middleware;
use Rocket\Http\Request;
use Rocket\Http\Response;
use Rocket\Log\ErrorLogLogger;
use Rocket\Routing\Route;
use Rocket\Routing\RouteMatch;
use Rocket\Routing\Router;
use Throwable;

final class Application
{
    public readonly Container $container;

    public readonly Router $router;

    public readonly Config $config;

    /** @var list<class-string<Middleware>> */
    private array $middleware = [];

    /** @var array<class-string<Throwable>, int> */
    private array $exceptionStatuses = [];

    /** @var array<string, string> cache file => directory */
    private array $cacheable = [];

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config = [])
    {
        $this->container = new Container();
        $this->router = new Router();
        $this->config = new Config($config);

        $this->container->instance(self::class, $this);
        $this->container->instance(Config::class, $this->config);
        $this->container->instance(Router::class, $this->router);
        $this->container->singleton(LoggerInterface::class, ErrorLogLogger::class);
    }

    /**
     * With a cache file, the directory is only scanned until that file has been compiled.
     * Setting ROCKET_NO_CACHE ignores existing cache files.
     */
    public function discover(string $directory, ?string $cache = null): self
    {
        $manifest = null;

        if ($cache !== null) {
            $this->cacheable[$cache] = $directory;
            $manifest = Env::bool('ROCKET_NO_CACHE') ? null : Discovery::read($cache);
        }

        Discovery::apply($manifest ?? Discovery::scan($directory), $this->container, $this->router);

        return $this;
    }

    /**
     * @return list<string> the cache files written
     */
    public function compile(): array
    {
        foreach ($this->cacheable as $file => $directory) {
            Discovery::write($file, Discovery::scan($directory));
        }

        return array_keys($this->cacheable);
    }

    /**
     * @param class-string<Middleware> ...$middleware
     */
    public function middleware(string ...$middleware): self
    {
        $this->middleware = [...$this->middleware, ...array_values($middleware)];

        return $this;
    }

    /**
     * @param array{class-string, string}|Closure $handler
     */
    public function get(string $path, array|Closure $handler): Route
    {
        return $this->router->add('GET', $path, $handler);
    }

    /**
     * @param array{class-string, string}|Closure $handler
     */
    public function post(string $path, array|Closure $handler): Route
    {
        return $this->router->add('POST', $path, $handler);
    }

    /**
     * @param array{class-string, string}|Closure $handler
     */
    public function put(string $path, array|Closure $handler): Route
    {
        return $this->router->add('PUT', $path, $handler);
    }

    /**
     * @param array{class-string, string}|Closure $handler
     */
    public function patch(string $path, array|Closure $handler): Route
    {
        return $this->router->add('PATCH', $path, $handler);
    }

    /**
     * @param array{class-string, string}|Closure $handler
     */
    public function delete(string $path, array|Closure $handler): Route
    {
        return $this->router->add('DELETE', $path, $handler);
    }

    /**
     * Lets domain code throw its own exceptions without knowing about HTTP.
     *
     * @param class-string<Throwable> $exception
     */
    public function mapException(string $exception, int $status): self
    {
        $this->exceptionStatuses[$exception] = $status;

        return $this;
    }

    public function handle(Request $request): Response
    {
        try {
            $response = $this->through($this->middleware, $this->dispatch(...))($request);
        } finally {
            $this->container->forgetScoped();
        }

        return $request->method === 'HEAD' ? $response->withoutBody() : $response;
    }

    public function run(): void
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if ((error_reporting() & $severity) === 0 || ($severity & (E_DEPRECATED | E_USER_DEPRECATED)) !== 0) {
                return false;
            }

            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            $this->handle(Request::fromGlobals())->send();
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Every layer renders its own exceptions, so outer middleware always receives a response.
     *
     * @param list<class-string<Middleware>>  $middleware
     * @param Closure(Request): Response     $core
     *
     * @return Closure(Request): Response
     */
    private function through(array $middleware, Closure $core): Closure
    {
        $next = $this->safely($core);

        foreach (array_reverse($middleware) as $class) {
            $inner = $next;
            $next = $this->safely(function (Request $request) use ($class, $inner): Response {
                return $this->container->get($class)->handle($request, $inner);
            });
        }

        return $next;
    }

    /**
     * @param Closure(Request): Response $layer
     *
     * @return Closure(Request): Response
     */
    private function safely(Closure $layer): Closure
    {
        return function (Request $request) use ($layer): Response {
            try {
                return $layer($request);
            } catch (Throwable $error) {
                return $this->errorHandler()->render($error);
            }
        };
    }

    private function errorHandler(): ErrorHandler
    {
        return new ErrorHandler(
            $this->container->get(LoggerInterface::class),
            $this->config->get('app.debug', false) === true,
            $this->exceptionStatuses,
        );
    }

    private function dispatch(Request $request): Response
    {
        $match = $this->router->match($request->method, $request->path);
        $core = fn(Request $request): Response => $this->invoke($match, $request);

        return $this->through($match->route->middlewareStack(), $core)($request);
    }

    private function invoke(RouteMatch $match, Request $request): Response
    {
        if ($match->route->isProtected()) {
            $request = $this->guard()->authorize($request, $match->route->abilities());
        }

        $handler = $match->route->handler;

        if ($handler instanceof Closure) {
            $reflection = new ReflectionFunction($handler);
            $callable = $handler;
        } else {
            [$class, $method] = $handler;
            $reflection = new ReflectionMethod($class, $method);
            $callable = $reflection->getClosure($this->container->get($class));
        }

        $arguments = $this->container->get(ArgumentResolver::class)
            ->resolve($reflection, $request, $match->parameters);

        return $this->toResponse($callable(...$arguments));
    }

    private function guard(): Guard
    {
        if (!$this->container->has(Guard::class)) {
            throw new LogicException('This route requires authorization, but no ' . Guard::class . ' is bound.');
        }

        return $this->container->get(Guard::class);
    }

    private function toResponse(mixed $result): Response
    {
        return match (true) {
            $result instanceof Response => $result,
            $result === null => Response::noContent(),
            is_string($result) => Response::text($result),
            default => Response::json($result),
        };
    }
}

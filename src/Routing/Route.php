<?php

declare(strict_types=1);

namespace Rocket\Routing;

use Closure;
use InvalidArgumentException;
use Rocket\Http\Middleware;

final class Route
{
    public readonly string $path;

    /** @var list<class-string<Middleware>> */
    private array $middleware = [];

    /** @var list<string> */
    private array $abilities = [];

    private bool $protected = false;

    private readonly string $regex;

    private readonly string $specificity;

    /**
     * @param array{class-string, string}|Closure $handler
     */
    public function __construct(
        public readonly string $method,
        string $path,
        public readonly array|Closure $handler,
    ) {
        $this->path = '/' . trim($path, '/');
        $this->regex = $this->compile($this->path);
        $this->specificity = $this->rank($this->path);
    }

    /**
     * @param class-string<Middleware> ...$middleware
     */
    public function middleware(string ...$middleware): self
    {
        $this->middleware = [...$this->middleware, ...array_values($middleware)];

        return $this;
    }

    public function authorize(string ...$abilities): self
    {
        $this->protected = true;
        $this->abilities = array_values(array_unique([...$this->abilities, ...$abilities]));

        return $this;
    }

    public function isProtected(): bool
    {
        return $this->protected;
    }

    /**
     * @return list<string>
     */
    public function abilities(): array
    {
        return $this->abilities;
    }

    /**
     * @return list<class-string<Middleware>>
     */
    public function middlewareStack(): array
    {
        return $this->middleware;
    }

    /**
     * @return array<string, string>|null
     */
    public function parametersFor(string $path): ?array
    {
        if (preg_match($this->regex, $path, $matches) !== 1) {
            return null;
        }

        return array_map('rawurldecode', array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));
    }

    /**
     * Two routes with the same shape match exactly the same paths.
     */
    public function shape(): string
    {
        return $this->method . ' ' . preg_replace('/\{\w+}/', '{}', $this->path);
    }

    /**
     * Orders static segments ahead of parameters, segment by segment.
     */
    public function specificity(): string
    {
        return $this->specificity;
    }

    private function rank(string $path): string
    {
        return implode('', array_map(
            static fn(string $segment): string => str_contains($segment, '{') ? '1' : '0',
            explode('/', $path),
        ));
    }

    private function compile(string $path): string
    {
        $pattern = '';

        foreach (preg_split('/(\{\w+})/', $path, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $part) {
            if (preg_match('/^\{([a-zA-Z_]\w*)}$/', $part, $match) === 1) {
                $pattern .= "(?<{$match[1]}>[^/]+)";
            } elseif (strpbrk($part, '{}') !== false) {
                throw new InvalidArgumentException("Invalid route path: {$path}");
            } else {
                $pattern .= preg_quote($part, '#');
            }
        }

        return "#^{$pattern}$#D";
    }
}

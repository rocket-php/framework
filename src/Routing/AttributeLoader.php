<?php

declare(strict_types=1);

namespace Rocket\Routing;

use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use Rocket\Http\Middleware as HttpMiddleware;
use Rocket\Routing\Attributes\Authorize;
use Rocket\Routing\Attributes\Controller;
use Rocket\Routing\Attributes\Middleware;
use Rocket\Routing\Attributes\Verb;

/**
 * @phpstan-type Definition array{
 *     method: string,
 *     path: string,
 *     handler: array{class-string, string},
 *     middleware: list<class-string<HttpMiddleware>>,
 *     abilities: list<string>|null
 * }
 */
final class AttributeLoader
{
    /**
     * @param list<class-string> $classes
     */
    public static function load(Router $router, array $classes): void
    {
        self::apply($router, self::describe($classes));
    }

    /**
     * @param list<class-string> $classes
     *
     * @return list<Definition>
     */
    public static function describe(array $classes): array
    {
        $definitions = [];

        foreach ($classes as $class) {
            $reflection = new ReflectionClass($class);
            $controller = ($reflection->getAttributes(Controller::class)[0] ?? null)?->newInstance();

            if ($controller === null || !$reflection->isInstantiable()) {
                continue;
            }

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                foreach ($method->getAttributes(Verb::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                    $verb = $attribute->newInstance();
                    $definitions[] = [
                        'method' => $verb->method,
                        'path' => trim($controller->prefix, '/') . '/' . trim($verb->path, '/'),
                        'handler' => [$class, $method->getName()],
                        'middleware' => [...self::middlewareOn($reflection), ...self::middlewareOn($method)],
                        'abilities' => self::abilitiesOn($reflection, $method),
                    ];
                }
            }
        }

        return $definitions;
    }

    /**
     * @param list<Definition> $definitions
     */
    public static function apply(Router $router, array $definitions): void
    {
        foreach ($definitions as $definition) {
            $route = $router->add($definition['method'], $definition['path'], $definition['handler'])
                ->middleware(...$definition['middleware']);

            if ($definition['abilities'] !== null) {
                $route->authorize(...$definition['abilities']);
            }
        }
    }

    /**
     * @param ReflectionClass<object>|ReflectionMethod $target
     *
     * @return list<class-string<HttpMiddleware>>
     */
    private static function middlewareOn(ReflectionClass|ReflectionMethod $target): array
    {
        return array_map(
            static fn(ReflectionAttribute $attribute): string => $attribute->newInstance()->class,
            $target->getAttributes(Middleware::class),
        );
    }

    /**
     * Null means the route is public; an empty list means any authenticated caller.
     *
     * @param ReflectionClass<object>|ReflectionMethod ...$targets
     *
     * @return list<string>|null
     */
    private static function abilitiesOn(ReflectionClass|ReflectionMethod ...$targets): ?array
    {
        $abilities = null;

        foreach ($targets as $target) {
            foreach ($target->getAttributes(Authorize::class) as $attribute) {
                $ability = $attribute->newInstance()->ability;
                $abilities = [...$abilities ?? [], ...($ability === null ? [] : [$ability])];
            }
        }

        return $abilities;
    }
}

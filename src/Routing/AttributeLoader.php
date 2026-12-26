<?php

declare(strict_types=1);

namespace Rocket\Routing;

use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use Rocket\Routing\Attributes\Authorize;
use Rocket\Routing\Attributes\Controller;
use Rocket\Routing\Attributes\Middleware;
use Rocket\Routing\Attributes\Verb;

final class AttributeLoader
{
    /**
     * @param list<class-string> $classes
     */
    public static function load(Router $router, array $classes): void
    {
        foreach ($classes as $class) {
            $reflection = new ReflectionClass($class);
            $controller = ($reflection->getAttributes(Controller::class)[0] ?? null)?->newInstance();

            if ($controller === null || !$reflection->isInstantiable()) {
                continue;
            }

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                foreach ($method->getAttributes(Verb::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                    $verb = $attribute->newInstance();
                    $path = trim($controller->prefix, '/') . '/' . trim($verb->path, '/');
                    $route = $router->add($verb->method, $path, [$class, $method->getName()]);

                    self::decorate($route, $reflection);
                    self::decorate($route, $method);
                }
            }
        }
    }

    /**
     * @param ReflectionClass<object>|ReflectionMethod $target
     */
    private static function decorate(Route $route, ReflectionClass|ReflectionMethod $target): void
    {
        foreach ($target->getAttributes(Middleware::class) as $attribute) {
            $route->middleware($attribute->newInstance()->class);
        }

        foreach ($target->getAttributes(Authorize::class) as $attribute) {
            $ability = $attribute->newInstance()->ability;
            $route->authorize(...($ability === null ? [] : [$ability]));
        }
    }
}

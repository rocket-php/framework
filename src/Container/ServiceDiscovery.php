<?php

declare(strict_types=1);

namespace Rocket\Container;

use ReflectionAttribute;
use ReflectionClass;

final class ServiceDiscovery
{
    /**
     * @param list<class-string> $classes
     */
    public static function register(Container $container, array $classes): void
    {
        self::apply($container, self::describe($classes));
    }

    /**
     * @param list<class-string> $classes
     *
     * @return array{services: list<array{class-string, Lifetime, list<class-string>}>, providers: list<class-string>}
     */
    public static function describe(array $classes): array
    {
        $services = [];
        $providers = [];

        foreach ($classes as $class) {
            $reflection = new ReflectionClass($class);

            if (!$reflection->isInstantiable()) {
                continue;
            }

            if ($reflection->implementsInterface(ServiceProvider::class)) {
                $providers[] = $class;

                continue;
            }

            $service = ($reflection->getAttributes(Service::class)[0] ?? null)?->newInstance();

            if ($service === null) {
                continue;
            }

            $bindings = array_map(
                static fn(ReflectionAttribute $bind): string => $bind->newInstance()->abstract,
                $reflection->getAttributes(Bind::class),
            );
            $services[] = [$class, $service->lifetime, $bindings];
        }

        return ['services' => $services, 'providers' => $providers];
    }

    /**
     * Providers run last so that they can override discovered services.
     *
     * @param array{services: list<array{class-string, Lifetime, list<class-string>}>, providers: list<class-string>} $manifest
     */
    public static function apply(Container $container, array $manifest): void
    {
        foreach ($manifest['services'] as [$class, $lifetime, $bindings]) {
            $container->define($class, null, $lifetime);

            foreach ($bindings as $abstract) {
                $container->define($abstract, $class, $lifetime);
            }
        }

        foreach ($manifest['providers'] as $provider) {
            $instance = $container->get($provider);
            assert($instance instanceof ServiceProvider);
            $instance->register($container);
        }
    }
}

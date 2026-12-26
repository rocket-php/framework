<?php

declare(strict_types=1);

namespace Rocket\Container;

use ReflectionClass;

final class ServiceDiscovery
{
    /**
     * Providers run last so that they can override discovered services.
     *
     * @param list<class-string> $classes
     */
    public static function register(Container $container, array $classes): void
    {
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

            $container->define($class, null, $service->lifetime);

            foreach ($reflection->getAttributes(Bind::class) as $bind) {
                $container->define($bind->newInstance()->abstract, $class, $service->lifetime);
            }
        }

        foreach ($providers as $provider) {
            $instance = $container->get($provider);
            assert($instance instanceof ServiceProvider);
            $instance->register($container);
        }
    }
}

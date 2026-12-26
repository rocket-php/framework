<?php

declare(strict_types=1);

namespace Rocket\Container;

use Closure;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;

final class Container implements ContainerInterface
{
    /** @var array<string, array{Closure|class-string, Lifetime}> */
    private array $definitions = [];

    /** @var array<string, class-string> */
    private array $aliases = [];

    /** @var array<string, object> */
    private array $singletons = [];

    /** @var array<string, object> */
    private array $scoped = [];

    /** @var array<string, Lifetime> */
    private array $resolving = [];

    public function __construct()
    {
        $this->instance(self::class, $this);
        $this->instance(ContainerInterface::class, $this);
    }

    public function singleton(string $id, Closure|string|null $concrete = null): void
    {
        $this->define($id, $concrete, Lifetime::Singleton);
    }

    public function scoped(string $id, Closure|string|null $concrete = null): void
    {
        $this->define($id, $concrete, Lifetime::Scoped);
    }

    public function transient(string $id, Closure|string|null $concrete = null): void
    {
        $this->define($id, $concrete, Lifetime::Transient);
    }

    public function instance(string $id, object $instance): void
    {
        $this->forget($id);
        $this->singletons[$id] = $instance;
    }

    public function define(string $id, Closure|string|null $concrete, Lifetime $lifetime): void
    {
        $this->forget($id);
        $concrete ??= $id;

        if ($concrete instanceof Closure) {
            $this->definitions[$id] = [$concrete, $lifetime];

            return;
        }

        if (!class_exists($concrete)) {
            throw new ContainerException("Cannot register {$id}: class {$concrete} does not exist.");
        }

        if ($concrete === $id) {
            $this->definitions[$id] = [$concrete, $lifetime];

            return;
        }

        if (!isset($this->definitions[$concrete])) {
            $this->definitions[$concrete] = [$concrete, $lifetime];
        }

        $this->aliases[$id] = $concrete;
    }

    public function has(string $id): bool
    {
        return isset($this->singletons[$id])
            || isset($this->definitions[$id])
            || isset($this->aliases[$id])
            || (class_exists($id) && new ReflectionClass($id)->isInstantiable());
    }

    /**
     * @template T of object
     *
     * @param class-string<T>|string $id
     *
     * @return ($id is class-string<T> ? T : object)
     */
    public function get(string $id): object
    {
        $id = $this->concreteId($id);

        if (isset($this->singletons[$id])) {
            return $this->singletons[$id];
        }

        [$concrete, $lifetime] = $this->definitions[$id] ?? [$id, Lifetime::Transient];
        $this->guardAgainstCaptiveDependency($id, $lifetime);

        if (isset($this->scoped[$id])) {
            return $this->scoped[$id];
        }

        $instance = $this->resolve($id, $concrete, $lifetime);

        match ($lifetime) {
            Lifetime::Singleton => $this->singletons[$id] = $instance,
            Lifetime::Scoped => $this->scoped[$id] = $instance,
            Lifetime::Transient => null,
        };

        return $instance;
    }

    private function concreteId(string $id): string
    {
        $seen = [];

        while (isset($this->aliases[$id])) {
            if (isset($seen[$id])) {
                throw new ContainerException("Circular binding involving {$id}.");
            }

            $seen[$id] = true;
            $id = $this->aliases[$id];
        }

        return $id;
    }

    public function forgetScoped(): void
    {
        $this->scoped = [];
    }

    private function forget(string $id): void
    {
        unset($this->definitions[$id], $this->aliases[$id], $this->singletons[$id], $this->scoped[$id]);
    }

    private function guardAgainstCaptiveDependency(string $id, Lifetime $lifetime): void
    {
        if ($lifetime !== Lifetime::Scoped) {
            return;
        }

        $owner = array_search(Lifetime::Singleton, $this->resolving, true);

        if ($owner !== false) {
            throw new ContainerException("Singleton {$owner} cannot depend on scoped service {$id}.");
        }
    }

    private function resolve(string $id, Closure|string $concrete, Lifetime $lifetime): object
    {
        if (isset($this->resolving[$id])) {
            $chain = implode(' -> ', [...array_keys($this->resolving), $id]);

            throw new ContainerException("Circular dependency: {$chain}");
        }

        $this->resolving[$id] = $lifetime;

        try {
            return $concrete instanceof Closure ? $this->fromFactory($id, $concrete) : $this->build($concrete);
        } finally {
            unset($this->resolving[$id]);
        }
    }

    private function fromFactory(string $id, Closure $factory): object
    {
        $instance = $factory($this);

        if (!is_object($instance)) {
            throw new ContainerException("The factory for {$id} must return an object.");
        }

        return $instance;
    }

    private function build(string $class): object
    {
        if (!class_exists($class)) {
            throw new NotFoundException("No service registered for {$class}.");
        }

        $reflection = new ReflectionClass($class);

        if (!$reflection->isInstantiable()) {
            throw new ContainerException("{$class} is not instantiable. Bind it to a concrete class.");
        }

        $parameters = $reflection->getConstructor()?->getParameters() ?? [];
        $arguments = [];

        foreach ($parameters as $parameter) {
            if ($parameter->isVariadic()) {
                break;
            }

            $arguments[] = $this->argumentFor($class, $parameter);
        }

        return $reflection->newInstanceArgs($arguments);
    }

    private function argumentFor(string $class, ReflectionParameter $parameter): mixed
    {
        $type = $parameter->getType();

        if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
            $dependency = $type->getName();

            if ($this->has($dependency) || !$parameter->isDefaultValueAvailable()) {
                return $this->get($dependency);
            }
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        throw new ContainerException("Cannot resolve parameter \${$parameter->getName()} of {$class}.");
    }
}

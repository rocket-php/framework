<?php

declare(strict_types=1);

namespace Rocket\Foundation;

use LogicException;
use ReflectionFunctionAbstract;
use ReflectionNamedType;
use ReflectionParameter;
use Rocket\Container\Container;
use Rocket\Http\HttpException;
use Rocket\Http\Request;
use Rocket\Routing\Attributes\FromBody;
use Rocket\Routing\Attributes\FromQuery;
use Rocket\Validation\Caster;
use Rocket\Validation\Hydrator;
use Rocket\Validation\InvalidValue;
use Rocket\Validation\ValidationException;

final readonly class ArgumentResolver
{
    public function __construct(private Container $container, private Hydrator $hydrator) {}

    /**
     * @param array<string, string> $routeParameters
     *
     * @return list<mixed>
     */
    public function resolve(ReflectionFunctionAbstract $function, Request $request, array $routeParameters): array
    {
        return array_map(
            fn(ReflectionParameter $parameter): mixed => $this->argument($parameter, $request, $routeParameters),
            $function->getParameters(),
        );
    }

    /**
     * @param array<string, string> $routeParameters
     */
    private function argument(ReflectionParameter $parameter, Request $request, array $routeParameters): mixed
    {
        $named = $parameter->getType();
        $type = $named instanceof ReflectionNamedType ? $named->getName() : 'mixed';
        $name = $parameter->getName();

        if ($parameter->getAttributes(FromBody::class) !== []) {
            return $this->fromInput($parameter, $type, $request->body());
        }

        if ($parameter->getAttributes(FromQuery::class) !== []) {
            return $this->fromInput($parameter, $type, $request->query);
        }

        if (array_key_exists($name, $routeParameters)) {
            if (!Caster::supports($type)) {
                throw new LogicException("Route parameter \${$name} cannot be of type {$type}.");
            }

            try {
                return Caster::cast($routeParameters[$name], $type);
            } catch (InvalidValue) {
                throw new HttpException(404, 'Not Found');
            }
        }

        if ($type === Request::class) {
            return $request;
        }

        $isService = class_exists($type) || interface_exists($type);

        if ($isService && ($this->container->has($type) || !$parameter->isDefaultValueAvailable())) {
            return $this->container->get($type);
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        throw new LogicException("Cannot resolve handler parameter \${$name}.");
    }

    /**
     * @param array<array-key, mixed> $input
     */
    private function fromInput(ReflectionParameter $parameter, string $type, array $input): mixed
    {
        if (class_exists($type) && !Caster::supports($type)) {
            return $this->hydrator->hydrate($type, $input);
        }

        $name = $parameter->getName();

        if ($type === 'array') {
            return $input;
        }

        if (!array_key_exists($name, $input)) {
            return $parameter->isDefaultValueAvailable()
                ? $parameter->getDefaultValue()
                : throw new ValidationException([$name => "{$name} is required"]);
        }

        if ($input[$name] === null && $parameter->allowsNull()) {
            return null;
        }

        try {
            return Caster::cast($input[$name], $type);
        } catch (InvalidValue $error) {
            throw new ValidationException([$name => "{$name} {$error->getMessage()}"]);
        }
    }
}

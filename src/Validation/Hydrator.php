<?php

declare(strict_types=1);

namespace Rocket\Validation;

use LogicException;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;

final class Hydrator
{
    /**
     * Builds a DTO from its constructor, collecting every error before failing.
     *
     * @template T of object
     *
     * @param class-string<T>          $class
     * @param array<array-key, mixed> $data
     *
     * @return T
     */
    public function hydrate(string $class, array $data): object
    {
        $errors = [];
        $arguments = [];
        $reflection = new ReflectionClass($class);

        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $field = $this->fieldName($parameter);

            try {
                $arguments[$parameter->getName()] = $this->value($parameter, $field, $data);
            } catch (InvalidValue $error) {
                $errors[$field] = "{$field} {$error->getMessage()}";
            } catch (ValidationException $nested) {
                foreach ($nested->errors as $path => $message) {
                    $errors["{$field}.{$path}"] = "{$field}.{$message}";
                }
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $reflection->newInstanceArgs($arguments);
    }

    private function fieldName(ReflectionParameter $parameter): string
    {
        $field = ($parameter->getAttributes(Field::class)[0] ?? null)?->newInstance();

        return $field->name ?? $parameter->getName();
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private function value(ReflectionParameter $parameter, string $field, array $data): mixed
    {
        $type = $parameter->getType();

        if (!array_key_exists($field, $data)) {
            return match (true) {
                $parameter->isDefaultValueAvailable() => $parameter->getDefaultValue(),
                $type?->allowsNull() === true => null,
                default => throw new InvalidValue('is required'),
            };
        }

        if ($data[$field] === null) {
            return $type === null || $type->allowsNull() ? null : throw new InvalidValue('cannot be null');
        }

        if ($type !== null && !$type instanceof ReflectionNamedType) {
            throw new LogicException("Union and intersection types are not supported: \${$parameter->getName()}");
        }

        $value = $this->convert($data[$field], $type?->getName() ?? 'mixed');
        $itemType = ($parameter->getAttributes(ArrayOf::class)[0] ?? null)?->newInstance()->type;

        if ($itemType !== null && is_array($value)) {
            $value = $this->items($value, $itemType);
        }

        foreach ($parameter->getAttributes(Rule::class, ReflectionAttribute::IS_INSTANCEOF) as $rule) {
            $message = $rule->newInstance()->check($value);

            if ($message !== null) {
                throw new InvalidValue($message);
            }
        }

        return $value;
    }

    private function convert(mixed $value, string $type): mixed
    {
        if (Caster::supports($type)) {
            return Caster::cast($value, $type);
        }

        if (!class_exists($type) || enum_exists($type)) {
            throw new LogicException("Cannot hydrate a value of type {$type}.");
        }

        return is_array($value) ? $this->hydrate($type, $value) : throw new InvalidValue('must be an object');
    }

    /**
     * @param array<array-key, mixed> $items
     *
     * @return array<array-key, mixed>
     */
    private function items(array $items, string $type): array
    {
        $converted = [];
        $errors = [];

        foreach ($items as $key => $item) {
            try {
                $converted[$key] = $this->convert($item, $type);
            } catch (InvalidValue $error) {
                $errors[(string) $key] = "{$key} {$error->getMessage()}";
            } catch (ValidationException $nested) {
                foreach ($nested->errors as $path => $message) {
                    $errors["{$key}.{$path}"] = "{$key}.{$message}";
                }
            }
        }

        return $errors === [] ? $converted : throw new ValidationException($errors);
    }
}

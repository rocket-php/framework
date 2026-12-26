<?php

declare(strict_types=1);

namespace Rocket\Validation;

use BackedEnum;
use DateTimeImmutable;
use DateTimeInterface;
use Exception;
use LogicException;
use ReflectionEnum;

final class Caster
{
    private const string ISO_8601 = '/^(\d{4})-(\d{2})-(\d{2})([T ]([01]\d|2[0-3]):[0-5]\d(:[0-5]\d(\.\d+)?)?(Z|[+-]\d{2}:?\d{2})?)?$/D';

    public static function supports(string $type): bool
    {
        return in_array($type, ['int', 'float', 'bool', 'string', 'array', 'mixed'], true)
            || is_subclass_of($type, BackedEnum::class)
            || self::isDate($type);
    }

    private static function isDate(string $type): bool
    {
        return in_array($type, [DateTimeImmutable::class, DateTimeInterface::class], true);
    }

    public static function cast(mixed $value, string $type): mixed
    {
        return match (true) {
            $type === 'mixed' => $value,
            $type === 'int' => self::toInt($value),
            $type === 'float' => self::toFloat($value),
            $type === 'bool' => self::toBool($value),
            $type === 'string' => is_string($value) ? $value : throw new InvalidValue('must be a string'),
            $type === 'array' => is_array($value) ? $value : throw new InvalidValue('must be an array'),
            is_subclass_of($type, BackedEnum::class) => self::toEnum($value, $type),
            self::isDate($type) => self::toDate($value),
            default => throw new LogicException("Cannot cast to {$type}."),
        };
    }

    private static function toInt(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        $int = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;

        return is_int($int) ? $int : throw new InvalidValue('must be an integer');
    }

    private static function toFloat(mixed $value): float
    {
        if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
            throw new InvalidValue('must be a number');
        }

        $float = (float) $value;

        return is_finite($float) ? $float : throw new InvalidValue('must be a number');
    }

    private static function toBool(mixed $value): bool
    {
        return match ($value) {
            true, 1, '1', 'true' => true,
            false, 0, '0', 'false' => false,
            default => throw new InvalidValue('must be true or false'),
        };
    }

    /**
     * @param class-string<BackedEnum> $enum
     */
    private static function toEnum(mixed $value, string $enum): BackedEnum
    {
        $backing = (string) new ReflectionEnum($enum)->getBackingType();
        $allowed = implode(', ', array_column($enum::cases(), 'value'));

        try {
            $scalar = $backing === 'int' ? self::toInt($value) : self::cast($value, 'string');
        } catch (InvalidValue) {
            throw new InvalidValue("must be one of: {$allowed}");
        }

        assert(is_int($scalar) || is_string($scalar));

        return $enum::tryFrom($scalar) ?? throw new InvalidValue("must be one of: {$allowed}");
    }

    private static function toDate(mixed $value): DateTimeImmutable
    {
        $invalid = new InvalidValue('must be an ISO 8601 date');

        if (!is_string($value) || !preg_match(self::ISO_8601, $value, $parts)) {
            throw $invalid;
        }

        if (!checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw $invalid;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Exception) {
            throw $invalid;
        }
    }
}

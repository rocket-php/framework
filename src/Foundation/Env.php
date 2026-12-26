<?php

declare(strict_types=1);

namespace Rocket\Foundation;

final class Env
{
    /**
     * Variables already set in the real environment win over the file.
     */
    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }

        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (str_starts_with(ltrim($line), '#') || !str_contains($line, '=')) {
                continue;
            }

            [$name, $value] = array_map('trim', explode('=', $line, 2));

            if (preg_match('/^(["\'])(.*)\1$/', $value, $quoted) === 1) {
                $value = $quoted[2];
            }

            if (getenv($name) === false) {
                $_ENV[$name] ??= $value;
            }
        }
    }

    public static function get(string $name, ?string $default = null): ?string
    {
        $value = getenv($name);

        if ($value !== false) {
            return $value;
        }

        return isset($_ENV[$name]) && is_string($_ENV[$name]) ? $_ENV[$name] : $default;
    }

    public static function bool(string $name, bool $default = false): bool
    {
        $value = self::get($name);

        return $value === null ? $default : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}

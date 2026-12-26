<?php

declare(strict_types=1);

namespace Rocket\Support;

use FilesystemIterator;
use InvalidArgumentException;
use PhpToken;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class ClassFinder
{
    /**
     * @return list<class-string>
     */
    public static function in(string $directory): array
    {
        if (!is_dir($directory)) {
            throw new InvalidArgumentException("Directory does not exist: {$directory}");
        }

        $classes = [];
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            foreach (self::declaredIn($file->getPathname()) as $class) {
                if (!class_exists($class)) {
                    require_once $file->getPathname();
                }

                if (class_exists($class, false)) {
                    $classes[] = $class;
                }
            }
        }

        sort($classes);

        return $classes;
    }

    /**
     * @return list<string>
     */
    private static function declaredIn(string $path): array
    {
        $tokens = array_values(array_filter(
            PhpToken::tokenize((string) file_get_contents($path)),
            static fn(PhpToken $token): bool => !$token->isIgnorable(),
        ));

        $namespace = '';
        $classes = [];

        foreach ($tokens as $index => $token) {
            $next = $tokens[$index + 1] ?? null;

            if ($next === null) {
                break;
            }

            if ($token->is(T_NAMESPACE) && $next->is([T_STRING, T_NAME_QUALIFIED])) {
                $namespace = $next->text . '\\';
            }

            if ($token->is(T_CLASS) && $next->is(T_STRING)) {
                $classes[] = $namespace . $next->text;
            }
        }

        return $classes;
    }
}

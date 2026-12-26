<?php

declare(strict_types=1);

namespace Rocket\Foundation;

use Rocket\Container\Container;
use Rocket\Container\ServiceDiscovery;
use Rocket\Routing\AttributeLoader;
use Rocket\Routing\Router;
use Rocket\Support\ClassFinder;
use RuntimeException;

/**
 * @phpstan-import-type Definition from AttributeLoader
 *
 * @phpstan-type Manifest array{
 *     version: int,
 *     services: array{services: list<array{class-string, \Rocket\Container\Lifetime, list<class-string>}>, providers: list<class-string>},
 *     routes: list<Definition>
 * }
 */
final class Discovery
{
    private const int VERSION = 1;

    /**
     * @return Manifest
     */
    public static function scan(string $directory): array
    {
        $classes = ClassFinder::in($directory);

        return [
            'version' => self::VERSION,
            'services' => ServiceDiscovery::describe($classes),
            'routes' => AttributeLoader::describe($classes),
        ];
    }

    /**
     * @param Manifest $manifest
     */
    public static function apply(array $manifest, Container $container, Router $router): void
    {
        ServiceDiscovery::apply($container, $manifest['services']);
        AttributeLoader::apply($router, $manifest['routes']);
    }

    /**
     * Returns null when there is no usable cache, including one written by another format version.
     *
     * @return Manifest|null
     */
    public static function read(string $file): ?array
    {
        $manifest = is_file($file) ? require $file : null;

        if (!is_array($manifest) || ($manifest['version'] ?? null) !== self::VERSION) {
            return null;
        }

        /** @var Manifest $manifest */
        return $manifest;
    }

    /**
     * Renames a finished file into place so that no request reads a partial cache.
     *
     * @param Manifest $manifest
     */
    public static function write(string $file, array $manifest): void
    {
        $temporary = $file . '.' . bin2hex(random_bytes(6));
        $code = "<?php\n\nreturn " . var_export($manifest, true) . ";\n";

        if (file_put_contents($temporary, $code) === false || !rename($temporary, $file)) {
            throw new RuntimeException("Cannot write {$file}.");
        }

        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($file, true);
        }
    }
}

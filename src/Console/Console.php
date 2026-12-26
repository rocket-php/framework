<?php

declare(strict_types=1);

namespace Rocket\Console;

use Closure;
use Rocket\Foundation\Application;

final class Console
{
    private const string USAGE = <<<'TEXT'
        Usage:
          rocket routes <bootstrap.php>            List the registered routes
          rocket cache <bootstrap.php>             Compile the discovery cache
          rocket serve <public-dir> [host:port]    Start the PHP development server

        TEXT;

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments): int
    {
        [$command, $target, $address] = array_pad($arguments, 3, null);

        return match (true) {
            $command === 'routes' && $target !== null => $this->routes($target),
            $command === 'cache' && $target !== null => $this->cache($target),
            $command === 'serve' && $target !== null => $this->serve($target, $address ?? '127.0.0.1:8000'),
            default => $this->usage(),
        };
    }

    private function routes(string $bootstrap): int
    {
        $app = $this->load($bootstrap);

        if ($app === null) {
            return 1;
        }

        foreach ($app->router->routes() as $route) {
            $handler = $route->handler instanceof Closure ? 'Closure' : implode('::', $route->handler);
            $lock = $route->isProtected() ? ' [' . trim('auth ' . implode(',', $route->abilities())) . ']' : '';

            printf("%-7s %-30s %s%s\n", $route->method, $route->path, $handler, $lock);
        }

        return 0;
    }

    private function cache(string $bootstrap): int
    {
        $app = $this->load($bootstrap);

        if ($app === null) {
            return 1;
        }

        $files = $app->compile();

        foreach ($files as $file) {
            echo "Wrote {$file}\n";
        }

        if ($files === []) {
            echo "Nothing to cache: pass a cache file to discover().\n";
        }

        return 0;
    }

    /**
     * Console commands always reflect the source, so a stale cache cannot stop them from running.
     */
    private function load(string $bootstrap): ?Application
    {
        putenv('ROCKET_NO_CACHE=1');
        $app = is_file($bootstrap) ? require $bootstrap : null;

        if (!$app instanceof Application) {
            echo "{$bootstrap} must return a " . Application::class . ".\n";

            return null;
        }

        return $app;
    }

    private function serve(string $directory, string $address): int
    {
        if (!is_file("{$directory}/index.php")) {
            echo "No index.php in {$directory}.\n";

            return 1;
        }

        $command = [PHP_BINARY, '-S', $address, '-t', $directory, __DIR__ . '/dev-router.php'];
        $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes);

        return $process === false ? 1 : proc_close($process);
    }

    private function usage(): int
    {
        echo self::USAGE;

        return 1;
    }
}

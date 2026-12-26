<?php

declare(strict_types=1);

$size = (int) ($argv[1] ?? 50);
$requests = (int) ($argv[2] ?? 500);
$root = dirname(__DIR__);
$app = sys_get_temp_dir() . '/rocket-bench-' . getmypid();
mkdir("{$app}/src", recursive: true);
mkdir("{$app}/public");

for ($i = 0; $i < $size; $i++) {
    file_put_contents("{$app}/src/Service{$i}.php", <<<PHP
        <?php

        namespace Bench;

        #[\Rocket\Container\Service]
        final class Service{$i}
        {
        }
        PHP);

    $methods = '';

    for ($action = 0; $action < 5; $action++) {
        $methods .= <<<PHP
                #[\Rocket\Routing\Attributes\Get('/{$action}/{id}')]
                public function action{$action}(int \$id): array
                {
                    return ['id' => \$id];
                }

            PHP;
    }

    file_put_contents("{$app}/src/Controller{$i}.php", <<<PHP
        <?php

        namespace Bench;

        #[\Rocket\Routing\Attributes\Controller('/c{$i}')]
        final class Controller{$i}
        {
            public function __construct(Service{$i} \$service)
            {
            }

        {$methods}}
        PHP);
}

file_put_contents("{$app}/public/index.php", <<<PHP
    <?php

    require '{$root}/vendor/autoload.php';

    spl_autoload_register(static function (string \$class): void {
        if (str_starts_with(\$class, 'Bench\\\\')) {
            require '{$app}/src/' . substr(\$class, 6) . '.php';
        }
    });

    \$app = new Rocket\Foundation\Application();
    \$app->discover('{$app}/src', getenv('BENCH_CACHE') ?: null);

    if (PHP_SAPI === 'cli') {
        \$app->compile();
        return;
    }

    \$app->run();
    PHP);

$measure = static function (array $environment) use ($app, $requests, $size): float {
    $command = [PHP_BINARY, '-d', 'opcache.enable=1', '-S', '127.0.0.1:8799', "{$app}/public/index.php"];
    $quiet = [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']];
    $server = proc_open($command, $quiet, $pipes, null, [...getenv(), ...$environment]);
    usleep(500_000);
    $url = 'http://127.0.0.1:8799/c' . ($size - 1) . '/4/1';

    for ($i = 0; $i < 20; $i++) {
        file_get_contents($url);
    }

    $start = hrtime(true);

    for ($i = 0; $i < $requests; $i++) {
        if (file_get_contents($url) !== '{"id":1}') {
            throw new RuntimeException('Unexpected response.');
        }
    }

    $milliseconds = (hrtime(true) - $start) / 1e6 / $requests;
    proc_terminate($server);
    proc_close($server);

    return $milliseconds;
};

printf("%d controllers, %d routes, %d services, %d requests\n", $size, $size * 5, $size, $requests);
printf("scanning: %.3f ms per request\n", $measure([]));

$cache = "{$app}/discovery.php";
exec('BENCH_CACHE=' . escapeshellarg($cache) . ' ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("{$app}/public/index.php"));
printf("cached:   %.3f ms per request\n", $measure(['BENCH_CACHE' => $cache]));

exec('rm -rf ' . escapeshellarg($app));

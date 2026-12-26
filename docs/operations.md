# Console, testing and deployment

## Console

```bash
vendor/bin/rocket routes bootstrap/app.php        # method, path, handler, abilities
vendor/bin/rocket cache bootstrap/app.php         # compile the discovery cache
vendor/bin/rocket serve public 127.0.0.1:8000     # development server
```

`routes` and `cache` need a bootstrap file that returns the `Application`. Both ignore existing cache files. `serve` uses PHP's built-in server and is not for production. It serves existing files in the public directory, such as CSS and images, and sends everything else to `index.php`.

## Testing

No server is needed: build a request and inspect the response.

```php
$app = require __DIR__ . '/../bootstrap/app.php';
$app->container->instance(Mailer::class, new FakeMailer());

$response = $app->handle(Request::create('POST', '/signup', json: ['email' => 'a@example.com']));

self::assertSame(201, $response->status);
```

Replace services before the first request that builds them, because singletons are cached.

## Deployment

- Point the web root at `public/` and send every request that is not a file to `index.php`.
- Run `composer install --no-dev --optimize-autoloader`.
- Turn off `app.debug` and `display_errors`.
- Serve the app at the root of a host. Subdirectory installs are not supported.

nginx:

```nginx
root /var/www/app/public;

location / {
    try_files $uri /index.php$is_args$args;
}

location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_pass unix:/run/php/php-fpm.sock;
}
```

## Discovery cache

Without a cache, every request reads and reflects over your source files. Give `discover()` a file to compile into:

```php
$app->discover(__DIR__ . '/../src', __DIR__ . '/../storage/discovery.php');
```

Then run this on every deployment, after the code is in place:

```bash
vendor/bin/rocket cache bootstrap/app.php
```

- Until the file exists, the directory is scanned, so development needs no extra step.
- Once it exists it is trusted completely. Run `cache` again, or delete the file, after changing services or controllers.
- Cached classes must be loadable by your autoloader.
- Use one cache file per `discover()` call, in a directory that exists.
- `ROCKET_NO_CACHE=1` ignores existing cache files.

`$app->compile()` does the same from code and returns the files written. `Rocket\Foundation\Discovery` provides `scan`, `apply`, `read` and `write`.

Keep OPcache enabled, or the cache file is parsed on every request.

`php bench/run.php 100` compares both modes on a generated app. On an Apple Silicon Mac with PHP 8.5's built-in server:

| App size | Scanning | Cached |
|---|---|---|
| 50 routes, 10 services | 1.1 ms | 0.3 ms |
| 500 routes, 100 services | 7.4 ms | 1.1 ms |

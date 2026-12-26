# Console, testing and deployment

## Console

```bash
vendor/bin/rocket routes bootstrap/app.php        # method, path, handler, abilities
vendor/bin/rocket serve public 127.0.0.1:8000     # development server
```

`routes` needs a bootstrap file that returns the `Application`. `serve` uses PHP's built-in server and is not for production.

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

Routes and services are discovered on every request. There is no compiled cache yet.

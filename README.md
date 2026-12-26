# Rocket PHP

A small, readable PHP framework for JSON APIs: attribute routing, an autowiring container and validated DTOs.

- PHP 8.4 or newer, with `ext-json` and `ext-mbstring`
- Two runtime dependencies, both interface packages: `psr/container` and `psr/log`

## Quick start

The package is not on Packagist yet, so point Composer at the repository. In your app's `composer.json`:

```json
{
    "repositories": [{ "type": "vcs", "url": "https://github.com/rocket-php/framework" }],
    "require": { "rocket-php/framework": "dev-main" },
    "autoload": { "psr-4": { "App\\": "src/" } }
}
```

Run `composer install`, then create three files.

`bootstrap/app.php`

```php
<?php

declare(strict_types=1);

use Rocket\Foundation\Application;

require_once __DIR__ . '/../vendor/autoload.php';

$app = new Application();
$app->discover(__DIR__ . '/../src');

return $app;
```

`public/index.php`

```php
<?php

declare(strict_types=1);

(require __DIR__ . '/../bootstrap/app.php')->run();
```

`src/HelloController.php`

```php
<?php

declare(strict_types=1);

namespace App;

use Rocket\Routing\Attributes\Controller;
use Rocket\Routing\Attributes\Get;

#[Controller('/hello')]
final class HelloController
{
    #[Get('/{name}')]
    public function greet(string $name): array
    {
        return ['message' => "Hello, {$name}"];
    }
}
```

```bash
vendor/bin/rocket serve public
curl http://127.0.0.1:8000/hello/world    # {"message":"Hello, world"}
```

## Documentation

1. [Application, configuration and environment](docs/application.md)
2. [Container and services](docs/container.md)
3. [Routing](docs/routing.md)
4. [Requests and responses](docs/http.md)
5. [Middleware and authorization](docs/middleware.md)
6. [Validation and DTOs](docs/validation.md)
7. [Errors and logging](docs/errors.md)
8. [Console, testing and deployment](docs/operations.md)
9. [What is not included](docs/limitations.md)

## Example

[rocket-php/todo-app](https://github.com/rocket-php/todo-app) is a full app with accounts, SQLite and a DDD layout.

[`examples/todo`](examples/todo) is a complete API with a repository, DTO validation, token authorization and middleware.

```bash
php bin/rocket serve examples/todo/public
curl -X POST http://127.0.0.1:8000/todos \
  -H 'Authorization: Bearer secret' -H 'Content-Type: application/json' \
  -d '{"title":"Ship it","priority":"high"}'
```

## Contributing

`composer check` runs the code style check, static analysis and tests.

## License

[MIT](LICENSE)

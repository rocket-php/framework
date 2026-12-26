# Application, configuration and environment

## Application

`Rocket\Foundation\Application` wires the framework together.

```php
$app = new Application(['app' => ['debug' => false]]);
```

| Member | Purpose |
|---|---|
| `discover($directory, $cache)` | Registers the services, providers and controllers found under a directory. Call it once per directory. The optional [cache file](operations.md#discovery-cache) skips scanning. |
| `compile()` | Writes those cache files. |
| `mapException($class, $status)` | Answers with that status when the exception is thrown. See [errors](errors.md). |
| `middleware(...$classes)` | Adds global middleware, run in the order given. |
| `get`, `post`, `put`, `patch`, `delete` | Register a route without a controller attribute. |
| `handle($request)` | Turns a `Request` into a `Response`. Never throws for errors raised while handling. |
| `run()` | Handles the current PHP request and sends the response. |
| `$app->container` | The [container](container.md). |
| `$app->router` | The [router](routing.md). |
| `$app->config` | The configuration. |

`Application`, `Config`, `Router` and `Container` can be injected into your classes.

While `run()` handles a request, PHP warnings and notices become exceptions, so they produce a 500 response instead of leaking into the output. Deprecation notices are left alone.

### How discovery works

`discover()` reads every `.php` file under the directory and loads the classes it declares. Use PSR-4 autoloading for that code, so that parent classes and interfaces can be found in any order.

## Configuration

Configuration is a plain array passed to the constructor. Read it with dot notation.

```php
$app = new Application(['mail' => ['from' => 'team@example.com']]);

$app->config->get('mail.from');          // 'team@example.com'
$app->config->get('mail.port', 25);      // 25, the default
```

A stored `null` is returned as `null`, not replaced by the default.

The framework itself reads one key: `app.debug`, which must be exactly `true` to show [error details](errors.md).

## Environment

```php
use Rocket\Foundation\Env;

Env::load(__DIR__ . '/../.env');

Env::get('DB_HOST', 'localhost');
Env::bool('APP_DEBUG');                 // true for 1, true, on, yes
```

`Env::load` reads `NAME=value` lines. It skips blank lines and lines starting with `#`, and strips one pair of surrounding quotes. It does not support multi-line values, `export` or variable expansion. A missing file is ignored. Variables already set in the real environment win over the file.

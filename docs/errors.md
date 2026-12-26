# Errors and logging

Every error becomes a JSON response.

| Thrown | Status | Body |
|---|---|---|
| `ValidationException` | 422 | `message` and `errors` |
| `HttpException` | Its status and headers | `message` |
| Anything else | 500 | `{"message": "Server Error"}` |

Only the last kind is logged.

## Debug mode

With `'app' => ['debug' => true]`, a 500 response also includes the exception message, class, file and trace. Never enable it in production.

## Custom error pages

Catch and translate in global middleware if you need another format. Because errors arrive from `$next` as responses, check the status:

```php
$response = $next($request);

return $response->status === 404 ? Response::html($this->notFoundPage(), 404) : $response;
```

## Your own exceptions

Keep HTTP out of your domain code by mapping its exceptions when the app boots:

```php
$app->mapException(OrderNotFound::class, 404);
```

The response carries the exception's message with that status, subclasses included, and nothing is logged. Only map exceptions whose messages are safe to show. In code that already belongs to the HTTP layer, throw `HttpException` instead.

## Logging

The default logger writes to PHP's `error_log`. Replace it with any PSR-3 logger:

```php
$app->container->singleton(Psr\Log\LoggerInterface::class, FileLogger::class);
```

Inject `LoggerInterface` wherever you need to log.

`Rocket\Foundation\ErrorHandler` and `Rocket\Log\ErrorLogLogger` are the classes behind this.

Errors thrown while your bootstrap file runs, before a request is handled, are PHP's to report. Set `display_errors=0` in production.

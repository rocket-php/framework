# Routing

## Controllers

```php
use Rocket\Routing\Attributes\Controller;
use Rocket\Routing\Attributes\Get;
use Rocket\Routing\Attributes\Post;

#[Controller('/posts')]
final class PostController
{
    #[Get]
    public function index(): array
    {
        return [];
    }

    #[Get('/{id}')]
    public function show(int $id): array
    {
        return ['id' => $id];
    }
}
```

Only public methods of classes marked `#[Controller]` become routes. The verb attributes are `#[Get]`, `#[Post]`, `#[Put]`, `#[Patch]` and `#[Delete]`; they are repeatable. Controllers are resolved from the container.

## Routes without controllers

```php
$app->get('/health', fn () => ['status' => 'ok']);
$app->post('/hooks', [HookController::class, 'receive'])
    ->middleware(VerifySignature::class)
    ->authorize('hooks.write');
$app->router->add('OPTIONS', '/posts', fn () => Response::noContent());
```

## Matching

- A `{name}` placeholder matches one path segment, or part of one as in `/files/{name}.json`.
- Values are URL-decoded.
- Trailing slashes are ignored.
- Static segments win over placeholders, so `/users/me` is tried before `/users/{id}` whatever the order of registration.
- `HEAD` uses the `GET` route and sends no body.
- An unknown path gives 404. A known path with the wrong method gives 405 with an `Allow` header.
- Two routes that match the same paths, such as `/a/{id}` and `/a/{slug}`, throw at registration.

`$app->router->match($method, $path)` returns a `RouteMatch` holding the `route` and its `parameters`, and `routes()` lists all routes in matching order.

## Handler parameters

Each parameter is filled by the first rule that applies.

| Parameter | Value |
|---|---|
| `#[FromBody]` | [Request body](validation.md) |
| `#[FromQuery]` | [Query string](validation.md) |
| Named like a placeholder | The path value, converted to the parameter type |
| `Request` | The current request |
| A class or interface | Resolved from the container, or the default if it cannot be |
| Anything with a default | The default |

Placeholders can be typed `string`, `int`, `float`, `bool`, a backed enum or `DateTimeImmutable`. A value that does not convert gives 404.

## Return values

| Returned | Response |
|---|---|
| `Response` | As is |
| `null` or `void` | 204 |
| `string` | 200, `text/plain` |
| Anything else | 200, JSON |

Return `Response::html()` for HTML.

## Route objects and internals

`$app->router->routes()` returns `Route` objects.

| Member | Purpose |
|---|---|
| `method`, `path`, `handler` | What was registered |
| `middleware(...)`, `authorize(...)` | Add to the route |
| `middlewareStack()` | Its middleware classes |
| `isProtected()`, `abilities()` | Its authorization requirements |
| `parametersFor($path)` | Placeholder values, or `null` if the path does not match |
| `shape()` | Method and path without placeholder names, used to detect duplicates |
| `specificity()` | Sort key that puts static segments first |

`AttributeLoader` turns controller attributes into routes, and `Rocket\Foundation\ArgumentResolver` fills handler parameters. The verb attributes extend `Rocket\Routing\Attributes\Verb`; extend it for another method, such as `OPTIONS`.

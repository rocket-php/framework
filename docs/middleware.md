# Middleware and authorization

## Middleware

```php
use Rocket\Http\Middleware;

final class Cors implements Middleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $request->method === 'OPTIONS' ? Response::noContent() : $next($request);

        return $response->withHeader('Access-Control-Allow-Origin', 'https://app.example.com');
    }
}
```

Middleware is resolved from the container, so it can take constructor dependencies. It may change the request before `$next`, change the response after it, or answer without calling it.

| Scope | How |
|---|---|
| Every request | `$app->middleware(Cors::class)` |
| A controller or method | `#[Middleware(Throttle::class)]` from `Rocket\Routing\Attributes` |
| A fluent route | `->middleware(Throttle::class)` |

Order: global, then controller, then method, then the guard, then the handler.

Global middleware also runs for 404 and 405. When a later layer throws, `$next` returns the error response, so headers you add afterwards are still applied.

## Authorization

Mark routes with `#[Authorize]` and provide one `Guard`.

```php
use Rocket\Routing\Attributes\Authorize;

#[Controller('/posts')]
#[Authorize]                          // every method needs a signed-in caller
final class PostController
{
    #[Delete('/{id}')]
    #[Authorize('posts.delete')]      // and this one also needs the ability
    public function destroy(int $id): void
    {
    }
}
```

```php
use Rocket\Container\Bind;
use Rocket\Container\Service;
use Rocket\Http\Guard;

#[Service]
#[Bind(Guard::class)]
final class SessionGuard implements Guard
{
    public function authorize(Request $request, array $abilities): Request
    {
        $user = $this->userFor($request) ?? throw new HttpException(401, 'Unauthorized');

        foreach ($abilities as $ability) {
            if (!$user->can($ability)) {
                throw new HttpException(403, 'Forbidden');
            }
        }

        return $request->withAttribute('user', $user);
    }
}
```

`$abilities` is the combined list from the controller and the method, and is empty for a bare `#[Authorize]`.

A protected route with no bound guard answers 500 and never runs the handler. The guard runs before the handler's parameters are bound, so unauthenticated callers do not see validation errors.

The framework ships no users, sessions or token verification. That is your guard's job.

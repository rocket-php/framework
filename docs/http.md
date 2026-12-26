# Requests and responses

## Request

`Rocket\Http\Request` is immutable. Ask for it as a handler parameter.

| Member | Content |
|---|---|
| `method` | Upper-case verb |
| `path` | Path without query string or trailing slash |
| `query` | Parsed query string |
| `headers` | Headers with lower-cased names |
| `content` | Raw body |
| `form` | Form fields (`$_POST`) |
| `cookies` | Cookies |
| `files` | `$_FILES`, unprocessed |
| `ip` | Address of the connecting client. Behind a proxy this is the proxy; `X-Forwarded-For` is not read, because clients can forge it |
| `header($name, $default)` | One header, case-insensitive |
| `bearerToken()` | Token from `Authorization: Bearer`, or `null` |
| `body()` | Decoded JSON for JSON content types, otherwise `form` |
| `attribute($name, $default)` | A value added by middleware or a guard |
| `withAttribute($name, $value)` | A copy with that value |

`body()` answers 400 for malformed JSON or a JSON body that is not an object or array.

`Request::fromGlobals()` builds the request PHP received. `Request::create($method, $uri, $headers, $json, $content)` builds one by hand, mainly for tests.

PHP only fills `form` and `files` for `POST`. Send `PUT` and `PATCH` bodies as JSON.

### Uploads

`files` is PHP's own array. Check `error`, use `move_uploaded_file()`, and never trust the client's file name or MIME type.

## Response

```php
use Rocket\Http\Response;

Response::json(['ok' => true], 201);
Response::text('pong');
Response::html('<h1>Hi</h1>');
Response::noContent();
Response::redirect('/login');           // 302; pass 301, 303, 307 or 308 as needed
new Response($bytes, 200, ['Content-Type' => 'image/png']);
```

Responses are immutable. `withHeader`, `withStatus`, `withCookie` and `withoutBody` return copies. `body`, `status`, `headers` and `cookies` are readable. A header containing a line break is rejected.

`send()` writes the response; `Application::run()` calls it for you.

## Cookies

```php
use Rocket\Http\Cookie;

return Response::noContent()->withCookie(new Cookie('session', $id, maxAge: 3600));
```

| Argument | Default |
|---|---|
| `maxAge` | `null`, until the browser closes |
| `path` | `/` |
| `domain` | current host |
| `secure` | `true` |
| `httpOnly` | `true` |
| `sameSite` | `Lax` |

`options()` returns the array passed to `setcookie()`.

Secure cookies are not sent over plain HTTP, apart from `localhost` in most browsers. Cookie values are not signed or encrypted.

## HTTP errors

Throw `HttpException` from anywhere while handling a request.

```php
throw new HttpException(429, 'Slow down.', ['Retry-After' => '60']);
```

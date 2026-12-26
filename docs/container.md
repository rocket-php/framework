# Container and services

`Rocket\Container\Container` implements PSR-11. Constructor dependencies are resolved by type.

## Autowiring

Any instantiable class can be requested without registering it. Each request builds a new object.

```php
$mailer = $container->get(Mailer::class);
```

For each constructor parameter the container:

1. resolves a class or interface type if it knows how to,
2. otherwise uses the default value,
3. otherwise throws `ContainerException`.

Variadic parameters receive no arguments.

## Registering

```php
$container->singleton(Clock::class);                          // one instance
$container->scoped(RequestContext::class);                    // one per request
$container->transient(Report::class);                         // new every time
$container->singleton(Mailer::class, SmtpMailer::class);      // interface to class
$container->singleton(PDO::class, fn (Container $c) => new PDO(
    $c->get(Config::class)->get('db.dsn'),
));                                                           // factory
$container->instance('clock', new Clock());                   // existing object
$container->define(Clock::class, null, Lifetime::Scoped);     // lifetime as a value
```

Registering an id again replaces it. A factory must return an object.

When you bind an interface to a class that is already registered, the class keeps its own lifetime.

`has($id)` is true for registered ids and for any instantiable class.

## Lifetimes

| Lifetime | Instance |
|---|---|
| `Singleton` | Shared for the life of the container. |
| `Scoped` | Shared until `forgetScoped()`. `Application` calls it after every request. |
| `Transient` | New on every request to the container. |

A singleton may not depend on a scoped service, directly or through other services. The container throws rather than letting one request's object leak into the next.

## Attributes and discovery

```php
use Rocket\Container\Bind;
use Rocket\Container\Lifetime;
use Rocket\Container\Service;

#[Service(Lifetime::Scoped)]
#[Bind(CartRepository::class)]
final class SqlCartRepository implements CartRepository
{
}
```

`#[Service]` registers the class, as a singleton unless you pass another lifetime. `#[Bind]` is repeatable and only takes effect together with `#[Service]`.

## Service providers

Use a provider for anything an attribute cannot express, such as third-party classes.

```php
use Rocket\Container\Container;
use Rocket\Container\ServiceProvider;

final class DatabaseProvider implements ServiceProvider
{
    public function register(Container $container): void
    {
        $container->singleton(PDO::class, fn () => new PDO('sqlite::memory:'));
    }
}
```

`discover()` finds providers and runs them after registering attribute services, so a provider can override them.

`ServiceDiscovery::register($container, $classes)` does the same for a list of classes, and `Rocket\Support\ClassFinder::in($directory)` produces such a list.

## Errors

- `NotFoundException`: nothing is registered and there is no such class.
- `ContainerException`: unresolvable parameter, unbound interface or abstract class, circular dependency or binding (the message shows the chain), captive scoped service, or a factory that returned no object.

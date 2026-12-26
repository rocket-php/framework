# Validation and DTOs

A DTO is a class whose constructor describes the expected input.

```php
use Rocket\Validation\ArrayOf;
use Rocket\Validation\Field;
use Rocket\Validation\Rules\Email;
use Rocket\Validation\Rules\Length;

final readonly class NewOrder
{
    public function __construct(
        #[Email]
        public string $email,
        #[ArrayOf(OrderLine::class), Length(min: 1)]
        public array $lines,
        #[Field('coupon_code')]
        public ?string $coupon = null,
    ) {
    }
}
```

```php
#[Post]
public function store(#[FromBody] NewOrder $order): Response
```

## Binding

| Declaration | Receives |
|---|---|
| `#[FromBody] SomeDto $x` | The body, hydrated and validated |
| `#[FromQuery] SomeDto $x` | The query string, hydrated and validated |
| `#[FromBody] array $x` | The whole body, unvalidated |
| `#[FromQuery] array $x` | The whole query string, unvalidated |
| `#[FromBody] int $age` | The `age` key, converted |
| `#[FromQuery] int $page = 1` | The `page` key, or 1 |

## Presence

| Input | Result |
|---|---|
| Key missing, parameter has a default | The default |
| Key missing, nullable parameter | `null` |
| Key missing otherwise | Error: is required |
| Value `null`, nullable parameter | `null` |
| Value `null` otherwise | Error: cannot be null |

Rules run only on supplied, non-null values. Unknown keys are ignored.

## Types

Values are converted strictly.

| Type | Accepts |
|---|---|
| `int` | Integers and integer strings |
| `float` | Numbers and numeric strings, finite only |
| `bool` | `true`, `false`, `1`, `0` and the same as strings |
| `string` | Strings only |
| `array` | Arrays only |
| `mixed` or none | Anything |
| Backed enum | One of its values |
| `DateTimeImmutable`, `DateTimeInterface` | ISO 8601 date, or date and time, such as `2027-01-31T09:30:00+04:00` |
| Another class | An object, hydrated the same way |

Union types, intersection types and enums without values are not supported.

`#[ArrayOf(...)]` converts each item to a class, enum or scalar type: `#[ArrayOf('int')]`.

`#[Field('name')]` reads the value from a different key, which also appears in error messages.

## Rules

| Rule | Checks |
|---|---|
| `#[Length(min: 1, max: 120)]` | Characters of a string or items of an array |
| `#[Range(min: 0, max: 100)]` | A numeric value |
| `#[Email]` | An email address |
| `#[OneOf(['card', 'cash'])]` | Strict membership |
| `#[Pattern('/^\d{4}$/', 'must be four digits')]` | A regular expression; the message is optional |

Several rules on one parameter run in order and the first failure is reported.

### Custom rules

```php
use Rocket\Validation\Rule;

#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class Even implements Rule
{
    public function check(mixed $value): ?string
    {
        return is_int($value) && $value % 2 === 0 ? null : 'must be even';
    }
}
```

Return `null` to pass, or a message that reads after the field name. Rules cannot take injected services; do database checks in your handler and throw `ValidationException`.

## Errors

All failing fields are reported together with status 422.

```json
{
    "message": "The given data was invalid.",
    "errors": {
        "email": "email must be a valid email address",
        "lines.0.quantity": "lines.0.quantity must be at least 1"
    }
}
```

```php
throw new ValidationException(['email' => 'email is already taken']);
```

## Outside a request

```php
$order = new Rocket\Validation\Hydrator()->hydrate(NewOrder::class, $data);
```

`Rocket\Validation\Caster::cast($value, $type)` converts a single value and throws `InvalidValue`; `Caster::supports($type)` tells whether it can.

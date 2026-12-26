<?php

declare(strict_types=1);

namespace Rocket\Validation\Rules;

use Attribute;
use Rocket\Validation\Rule;

#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class Email implements Rule
{
    public function check(mixed $value): ?string
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) === false ? 'must be a valid email address' : null;
    }
}

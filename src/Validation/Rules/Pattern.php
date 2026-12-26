<?php

declare(strict_types=1);

namespace Rocket\Validation\Rules;

use Attribute;
use Rocket\Validation\Rule;

#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class Pattern implements Rule
{
    public function __construct(private string $regex, private string $message = 'has an invalid format') {}

    public function check(mixed $value): ?string
    {
        return is_string($value) && preg_match($this->regex, $value) === 1 ? null : $this->message;
    }
}

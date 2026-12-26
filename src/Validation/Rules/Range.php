<?php

declare(strict_types=1);

namespace Rocket\Validation\Rules;

use Attribute;
use Rocket\Validation\Rule;

#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class Range implements Rule
{
    public function __construct(private int|float|null $min = null, private int|float|null $max = null) {}

    public function check(mixed $value): ?string
    {
        return match (true) {
            !is_int($value) && !is_float($value) => 'must be a number',
            $this->min !== null && $value < $this->min => "must be at least {$this->min}",
            $this->max !== null && $value > $this->max => "must be at most {$this->max}",
            default => null,
        };
    }
}

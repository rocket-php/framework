<?php

declare(strict_types=1);

namespace Rocket\Validation\Rules;

use Attribute;
use Rocket\Validation\Rule;

#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class OneOf implements Rule
{
    /**
     * @param list<int|string> $values
     */
    public function __construct(private array $values) {}

    public function check(mixed $value): ?string
    {
        return in_array($value, $this->values, true) ? null : 'must be one of: ' . implode(', ', $this->values);
    }
}

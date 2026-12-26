<?php

declare(strict_types=1);

namespace Rocket\Validation\Rules;

use Attribute;
use Rocket\Validation\Rule;

#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class Length implements Rule
{
    public function __construct(private int $min = 0, private ?int $max = null) {}

    public function check(mixed $value): ?string
    {
        [$size, $unit] = match (true) {
            is_string($value) => [mb_strlen($value), 'characters'],
            is_array($value) => [count($value), 'items'],
            default => [null, ''],
        };

        return match (true) {
            $size === null => 'must be text or a list',
            $size < $this->min => "must have at least {$this->min} {$unit}",
            $this->max !== null && $size > $this->max => "must have at most {$this->max} {$unit}",
            default => null,
        };
    }
}

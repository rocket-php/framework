<?php

declare(strict_types=1);

namespace Rocket\Validation;

use Attribute;

#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class ArrayOf
{
    public function __construct(public string $type) {}
}

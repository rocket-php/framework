<?php

declare(strict_types=1);

namespace Rocket\Tests\Fixtures;

use Rocket\Validation\Rules\Range;

final readonly class Line
{
    public function __construct(
        #[Range(min: 1)]
        public int $quantity,
    ) {}
}

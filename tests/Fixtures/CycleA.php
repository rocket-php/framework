<?php

declare(strict_types=1);

namespace Rocket\Tests\Fixtures;

final readonly class CycleA
{
    public function __construct(public CycleB $other) {}
}

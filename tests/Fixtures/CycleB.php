<?php

declare(strict_types=1);

namespace Rocket\Tests\Fixtures;

final readonly class CycleB
{
    public function __construct(public CycleA $other) {}
}

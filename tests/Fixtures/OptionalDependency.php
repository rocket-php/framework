<?php

declare(strict_types=1);

namespace Rocket\Tests\Fixtures;

final readonly class OptionalDependency
{
    public function __construct(public ?Greeter $greeter = null) {}
}

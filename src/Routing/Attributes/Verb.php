<?php

declare(strict_types=1);

namespace Rocket\Routing\Attributes;

abstract readonly class Verb
{
    public function __construct(public string $method, public string $path) {}
}

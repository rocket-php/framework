<?php

declare(strict_types=1);

namespace Rocket\Container;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Service
{
    public function __construct(public Lifetime $lifetime = Lifetime::Singleton) {}
}

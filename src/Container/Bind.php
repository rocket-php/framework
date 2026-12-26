<?php

declare(strict_types=1);

namespace Rocket\Container;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class Bind
{
    /**
     * @param class-string $abstract
     */
    public function __construct(public string $abstract) {}
}

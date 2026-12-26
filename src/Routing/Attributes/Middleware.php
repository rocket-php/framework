<?php

declare(strict_types=1);

namespace Rocket\Routing\Attributes;

use Attribute;
use Rocket\Http\Middleware as HttpMiddleware;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class Middleware
{
    /**
     * @param class-string<HttpMiddleware> $class
     */
    public function __construct(public string $class) {}
}

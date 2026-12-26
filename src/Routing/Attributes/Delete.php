<?php

declare(strict_types=1);

namespace Rocket\Routing\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class Delete extends Verb
{
    public function __construct(string $path = '')
    {
        parent::__construct('DELETE', $path);
    }
}

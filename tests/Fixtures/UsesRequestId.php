<?php

declare(strict_types=1);

namespace Rocket\Tests\Fixtures;

final readonly class UsesRequestId
{
    public function __construct(public RequestId $id) {}
}

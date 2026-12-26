<?php

declare(strict_types=1);

namespace Rocket\Validation;

interface Rule
{
    /**
     * Returns null when the value passes, otherwise a message that completes "<field> ...".
     */
    public function check(mixed $value): ?string;
}

<?php

declare(strict_types=1);

namespace Rocket\Tests\Fixtures;

final class MemoryLogger extends \Psr\Log\AbstractLogger
{
    /** @var list<string> */
    public array $messages = [];

    /**
     * @param mixed                   $level
     * @param array<array-key, mixed> $context
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->messages[] = (string) $message;
    }
}

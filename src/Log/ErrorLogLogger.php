<?php

declare(strict_types=1);

namespace Rocket\Log;

use Psr\Log\AbstractLogger;
use Stringable;
use Throwable;

final class ErrorLogLogger extends AbstractLogger
{
    /**
     * @param mixed                   $level
     * @param array<array-key, mixed> $context
     */
    public function log($level, string|Stringable $message, array $context = []): void
    {
        $line = '[' . (is_string($level) ? $level : 'log') . '] ' . $message;
        $exception = $context['exception'] ?? null;

        if ($exception instanceof Throwable) {
            $line .= PHP_EOL . $exception;
        }

        error_log($line);
    }
}

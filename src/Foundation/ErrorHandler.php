<?php

declare(strict_types=1);

namespace Rocket\Foundation;

use Psr\Log\LoggerInterface;
use Rocket\Http\HttpException;
use Rocket\Http\Response;
use Rocket\Validation\ValidationException;
use Throwable;

final readonly class ErrorHandler
{
    /**
     * @param array<class-string<Throwable>, int> $statuses
     */
    public function __construct(
        private LoggerInterface $logger,
        private bool $debug = false,
        private array $statuses = [],
    ) {}

    public function render(Throwable $error): Response
    {
        if ($error instanceof ValidationException) {
            return Response::json(['message' => $error->getMessage(), 'errors' => $error->errors], 422);
        }

        if ($error instanceof HttpException) {
            $response = Response::json(['message' => $error->getMessage()], $error->status);

            foreach ($error->headers as $name => $value) {
                $response = $response->withHeader($name, $value);
            }

            return $response;
        }

        foreach ($this->statuses as $class => $status) {
            if ($error instanceof $class) {
                return Response::json(['message' => $error->getMessage()], $status);
            }
        }

        $this->logger->error($error->getMessage(), ['exception' => $error]);

        if (!$this->debug) {
            return Response::json(['message' => 'Server Error'], 500);
        }

        return Response::json([
            'message' => mb_scrub($error->getMessage()),
            'exception' => $error::class,
            'file' => "{$error->getFile()}:{$error->getLine()}",
            'trace' => explode("\n", mb_scrub($error->getTraceAsString())),
        ], 500);
    }
}

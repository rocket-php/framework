<?php

declare(strict_types=1);

namespace TodoApp\Todos;

final readonly class Todo
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $priority,
        public ?string $dueDate,
        public array $tags,
        public bool $done = false,
    ) {}
}

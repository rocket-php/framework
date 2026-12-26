<?php

declare(strict_types=1);

namespace TodoApp\Todos;

use DateTimeImmutable;
use Rocket\Validation\ArrayOf;
use Rocket\Validation\Field;
use Rocket\Validation\Rules\Length;

final readonly class NewTodo
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        #[Length(min: 1, max: 120)]
        public string $title,
        public Priority $priority = Priority::Normal,
        #[Field('due_date')]
        public ?DateTimeImmutable $dueDate = null,
        #[ArrayOf('string'), Length(max: 5)]
        public array $tags = [],
    ) {}
}

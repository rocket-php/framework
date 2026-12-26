<?php

declare(strict_types=1);

namespace TodoApp\Todos;

final readonly class TodoFilter
{
    public function __construct(public ?bool $done = null, public ?Priority $priority = null) {}
}

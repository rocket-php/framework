<?php

declare(strict_types=1);

namespace TodoApp\Todos;

interface TodoRepository
{
    /**
     * @return list<Todo>
     */
    public function all(): array;

    public function find(int $id): ?Todo;

    public function add(NewTodo $new): Todo;

    public function complete(int $id): ?Todo;

    public function remove(int $id): bool;
}

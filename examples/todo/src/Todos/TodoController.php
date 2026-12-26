<?php

declare(strict_types=1);

namespace TodoApp\Todos;

use Rocket\Http\HttpException;
use Rocket\Http\Response;
use Rocket\Routing\Attributes\Authorize;
use Rocket\Routing\Attributes\Controller;
use Rocket\Routing\Attributes\Delete;
use Rocket\Routing\Attributes\FromBody;
use Rocket\Routing\Attributes\FromQuery;
use Rocket\Routing\Attributes\Get;
use Rocket\Routing\Attributes\Patch;
use Rocket\Routing\Attributes\Post;

#[Controller('/todos')]
final readonly class TodoController
{
    public function __construct(private TodoRepository $todos) {}

    /**
     * @return list<Todo>
     */
    #[Get]
    public function index(#[FromQuery] TodoFilter $filter): array
    {
        return array_values(array_filter(
            $this->todos->all(),
            static fn(Todo $todo): bool => ($filter->done === null || $todo->done === $filter->done)
                && ($filter->priority === null || $todo->priority === $filter->priority->value),
        ));
    }

    #[Get('/{id}')]
    public function show(int $id): Todo
    {
        return $this->todos->find($id) ?? throw new HttpException(404, 'Todo not found.');
    }

    #[Post]
    #[Authorize('todos.write')]
    public function store(#[FromBody] NewTodo $todo): Response
    {
        return Response::json($this->todos->add($todo), 201);
    }

    #[Patch('/{id}/done')]
    #[Authorize('todos.write')]
    public function complete(int $id): Todo
    {
        return $this->todos->complete($id) ?? throw new HttpException(404, 'Todo not found.');
    }

    #[Delete('/{id}')]
    #[Authorize('todos.write')]
    public function destroy(int $id): Response
    {
        return $this->todos->remove($id)
            ? Response::noContent()
            : throw new HttpException(404, 'Todo not found.');
    }
}

<?php

declare(strict_types=1);

namespace TodoApp\Todos;

use Closure;
use Rocket\Container\Bind;
use Rocket\Container\Service;
use Rocket\Foundation\Config;
use RuntimeException;

#[Service]
#[Bind(TodoRepository::class)]
final readonly class JsonTodoRepository implements TodoRepository
{
    private string $file;

    public function __construct(Config $config)
    {
        $file = $config->get('todos.file');
        $this->file = is_string($file) ? $file : throw new RuntimeException('todos.file is not configured.');
    }

    public function all(): array
    {
        return array_values($this->transaction(static fn(array &$todos): array => $todos));
    }

    public function find(int $id): ?Todo
    {
        return $this->transaction(static fn(array &$todos): ?Todo => $todos[$id] ?? null);
    }

    public function add(NewTodo $new): Todo
    {
        return $this->transaction(static function (array &$todos) use ($new): Todo {
            $id = $todos === [] ? 1 : max(array_keys($todos)) + 1;

            return $todos[$id] = new Todo(
                $id,
                $new->title,
                $new->priority->value,
                $new->dueDate?->format('Y-m-d'),
                $new->tags,
            );
        });
    }

    public function complete(int $id): ?Todo
    {
        return $this->transaction(static function (array &$todos) use ($id): ?Todo {
            $todo = $todos[$id] ?? null;

            if ($todo === null) {
                return null;
            }

            return $todos[$id] = new Todo($id, $todo->title, $todo->priority, $todo->dueDate, $todo->tags, true);
        });
    }

    public function remove(int $id): bool
    {
        return $this->transaction(static function (array &$todos) use ($id): bool {
            $existed = isset($todos[$id]);
            unset($todos[$id]);

            return $existed;
        });
    }

    /**
     * Holds an exclusive lock across read and write so concurrent requests cannot lose updates.
     *
     * @template T
     *
     * @param Closure(array<int, Todo>): T $operation
     *
     * @return T
     */
    private function transaction(Closure $operation): mixed
    {
        $handle = fopen($this->file, 'c+') ?: throw new RuntimeException("Cannot open {$this->file}.");

        try {
            flock($handle, LOCK_EX);
            $rows = json_decode((string) stream_get_contents($handle), true) ?: [];
            $todos = [];

            /** @var array{id: int, title: string, priority: string, dueDate: ?string, tags: list<string>, done: bool} $row */
            foreach ($rows as $row) {
                $todos[$row['id']] = new Todo(...$row);
            }

            $result = $operation($todos);

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode(array_values($todos), JSON_THROW_ON_ERROR));

            return $result;
        } finally {
            fclose($handle);
        }
    }
}

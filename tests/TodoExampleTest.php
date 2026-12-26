<?php

declare(strict_types=1);

namespace Rocket\Tests;

use PHPUnit\Framework\TestCase;
use Rocket\Foundation\Application;
use Rocket\Http\Request;
use Rocket\Http\Response;

final class TodoExampleTest extends TestCase
{
    private string $file;

    private Application $app;

    protected function setUp(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'todo');
        putenv("TODO_FILE={$this->file}");
        putenv('ROCKET_NO_CACHE=1');
        $app = require __DIR__ . '/../examples/todo/bootstrap/app.php';
        assert($app instanceof Application);
        $this->app = $app;
    }

    protected function tearDown(): void
    {
        putenv('TODO_FILE');
        putenv('ROCKET_NO_CACHE');
        unlink($this->file);
    }

    /**
     * @param array<array-key, mixed>|null $json
     */
    private function call(string $method, string $uri, ?array $json = null, string $token = 'secret'): Response
    {
        return $this->app->handle(Request::create($method, $uri, ['Authorization' => "Bearer {$token}"], $json));
    }

    public function testFullLifecycle(): void
    {
        $created = $this->call('POST', '/todos', ['title' => 'Ship it', 'priority' => 'high', 'due_date' => '2027-01-01']);
        self::assertSame(201, $created->status);
        self::assertSame('nosniff', $created->headers['X-Content-Type-Options']);

        self::assertSame(200, $this->call('GET', '/todos/1')->status);
        self::assertStringContainsString('"done":true', $this->call('PATCH', '/todos/1/done')->body);
        self::assertSame('[]', $this->call('GET', '/todos?done=false')->body);
        self::assertStringContainsString('Ship it', $this->call('GET', '/todos?priority=high')->body);
        self::assertSame(204, $this->call('DELETE', '/todos/1')->status);
        self::assertSame(404, $this->call('GET', '/todos/1')->status);
        self::assertSame(404, $this->call('PATCH', '/todos/1/done')->status);
        self::assertSame(404, $this->call('DELETE', '/todos/1')->status);
    }

    public function testRejectsBadInputAndBadTokens(): void
    {
        self::assertSame(422, $this->call('POST', '/todos', ['title' => ''])->status);
        self::assertSame(401, $this->call('POST', '/todos', ['title' => 'x'], 'wrong')->status);
        self::assertSame(200, $this->call('GET', '/health')->status);
    }
}

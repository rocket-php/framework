<?php

declare(strict_types=1);

namespace Rocket\Tests;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Rocket\Foundation\Application;
use Rocket\Http\Guard;
use Rocket\Http\Request;
use Rocket\Tests\Fixtures\MemoryLogger;

final class ApplicationTest extends TestCase
{
    private MemoryLogger $logger;

    protected function setUp(): void
    {
        $this->logger = new MemoryLogger();
    }

    /**
     * @param array<string, mixed> $config
     */
    private function app(array $config = []): Application
    {
        $app = new Application($config)->discover(__DIR__ . '/Fixtures/App');
        $app->container->instance(LoggerInterface::class, $this->logger);

        return $app;
    }

    public function testEnumRouteParameterAndRouteMiddleware(): void
    {
        $response = $this->app()->handle(Request::create('GET', '/probe/color/red'));

        self::assertSame([200, 'red', 'yes'], [$response->status, $response->body, $response->headers['X-Stamp']]);
        self::assertSame(404, $this->app()->handle(Request::create('GET', '/probe/color/green'))->status);
    }

    public function testBindsBodyAndQuery(): void
    {
        $response = $this->app()->handle(Request::create('POST', '/probe/echo?page=3', json: ['a' => 1]));

        self::assertSame('{"data":{"a":1},"page":3}', $response->body);
        self::assertSame(422, $this->app()->handle(Request::create('POST', '/probe/echo?page=x'))->status);
    }

    public function testScalarBodyParameter(): void
    {
        $app = $this->app();

        self::assertSame(204, $app->handle(Request::create('PUT', '/probe/name', json: ['name' => null]))->status);
        self::assertSame(422, $app->handle(Request::create('PUT', '/probe/name'))->status);
        self::assertSame(422, $app->handle(Request::create('PUT', '/probe/name', json: ['name' => 4]))->status);
    }

    public function testUnexpectedErrorsAreHiddenAndLogged(): void
    {
        $response = $this->app()->handle(Request::create('GET', '/probe/boom'));

        self::assertSame(500, $response->status);
        self::assertSame('{"message":"Server Error"}', $response->body);
        self::assertSame(['secret detail'], $this->logger->messages);
    }

    public function testDebugModeShowsDetails(): void
    {
        $response = $this->app(['app' => ['debug' => true]])->handle(Request::create('GET', '/probe/boom'));

        self::assertStringContainsString('secret detail', $response->body);
    }

    public function testProtectedRouteWithoutGuardFailsClosed(): void
    {
        self::assertSame(500, $this->app()->handle(Request::create('GET', '/probe/me'))->status);
    }

    public function testGuardReceivesAbilitiesAndCanAddAttributes(): void
    {
        $app = $this->app();
        $guard = new class implements Guard {
            /** @var list<string> */
            public array $seen = [];

            public function authorize(Request $request, array $abilities): Request
            {
                $this->seen = $abilities;

                return $request->withAttribute('user', 'ada');
            }
        };
        $app->container->instance(Guard::class, $guard);

        self::assertSame('ada', $app->handle(Request::create('GET', '/probe/me'))->body);
        self::assertSame(['profile.read'], $guard->seen);
    }

    public function testMappedExceptionsBecomeTheirStatus(): void
    {
        $app = $this->app()->mapException(\RuntimeException::class, 409);
        $response = $app->handle(Request::create('GET', '/probe/boom'));

        self::assertSame([409, '{"message":"secret detail"}'], [$response->status, $response->body]);
        self::assertSame([], $this->logger->messages);
    }

    public function testClosureRoutesAndHead(): void
    {
        $app = $this->app();

        foreach (['get', 'post', 'put', 'patch', 'delete'] as $verb) {
            $app->{$verb}('/c', fn(): array => ['ok' => true]);
        }

        self::assertSame('{"ok":true}', $app->handle(Request::create('PATCH', '/c'))->body);
        self::assertSame('', $app->handle(Request::create('HEAD', '/c'))->body);
    }

    public function testGlobalMiddlewareSeesErrorResponses(): void
    {
        $app = $this->app()->middleware(Fixtures\App\Stamp::class);
        $response = $app->handle(Request::create('GET', '/missing'));

        self::assertSame([404, 'yes'], [$response->status, $response->headers['X-Stamp']]);
    }
}

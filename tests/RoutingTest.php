<?php

declare(strict_types=1);

namespace Rocket\Tests;

use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;
use Rocket\Http\HttpException;
use Rocket\Routing\Router;

final class RoutingTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
    }

    public function testStaticSegmentsWinRegardlessOfOrder(): void
    {
        $this->router->add('GET', '/users/{id}', fn(): string => 'one');
        $this->router->add('GET', '/users/me', fn(): string => 'me');

        self::assertSame('/users/me', $this->router->match('GET', '/users/me')->route->path);
        self::assertSame(['id' => '7'], $this->router->match('GET', '/users/7')->parameters);
    }

    public function testDecodesParametersAndQuotesStaticText(): void
    {
        $this->router->add('GET', '/files/{name}.json', fn(): string => '');

        self::assertSame(['name' => 'a b'], $this->router->match('GET', '/files/a%20b.json')->parameters);
        $this->expectException(HttpException::class);
        $this->router->match('GET', '/files/axjson');
    }

    public function testHeadFallsBackToGet(): void
    {
        $this->router->add('GET', '/', fn(): string => '');

        self::assertSame('GET', $this->router->match('HEAD', '/')->route->method);
    }

    public function testWrongMethodListsAllowedOnes(): void
    {
        $this->router->add('GET', '/a', fn(): string => '');
        $this->router->add('PUT', '/a', fn(): string => '');

        try {
            $this->router->match('POST', '/a');
            self::fail('Expected 405.');
        } catch (HttpException $e) {
            self::assertSame(405, $e->status);
            self::assertSame(['Allow' => 'GET, PUT'], $e->headers);
        }
    }

    public function testDuplicateShapesAreRejected(): void
    {
        $this->router->add('GET', '/a/{id}', fn(): string => '');

        $this->expectException(LogicException::class);
        $this->router->add('GET', '/a/{slug}/', fn(): string => '');
    }

    public function testInvalidPlaceholderIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->router->add('GET', '/a/{id', fn(): string => '');
    }
}

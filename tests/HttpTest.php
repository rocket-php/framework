<?php

declare(strict_types=1);

namespace Rocket\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Rocket\Foundation\Config;
use Rocket\Foundation\Env;
use Rocket\Http\Cookie;
use Rocket\Http\HttpException;
use Rocket\Http\Request;
use Rocket\Http\Response;

final class HttpTest extends TestCase
{
    public function testRequestCreation(): void
    {
        $request = Request::create('post', '/a/?page=2', ['Authorization' => 'Bearer abc'], ['x' => 1]);

        self::assertSame(['POST', '/a', ['page' => '2']], [$request->method, $request->path, $request->query]);
        self::assertSame('abc', $request->bearerToken());
        self::assertSame(['x' => 1], $request->body());
        self::assertSame('me', $request->withAttribute('user', 'me')->attribute('user'));
        self::assertNull($request->attribute('user'));
    }

    public function testReadsGlobals(): void
    {
        $server = $_SERVER;
        $_SERVER = ['REQUEST_METHOD' => 'PUT', 'REQUEST_URI' => '//x/y?z=1', 'HTTP_X_TRACE_ID' => '9', 'CONTENT_TYPE' => 'text/plain', 'REMOTE_ADDR' => '10.0.0.7'];
        $request = Request::fromGlobals();
        $_SERVER = $server;

        self::assertSame(['PUT', '/x/y'], [$request->method, $request->path]);
        self::assertSame('10.0.0.7', $request->withAttribute('a', 1)->ip);
        self::assertSame('9', $request->header('X-Trace-Id'));
        self::assertSame('text/plain', $request->header('content-type'));
    }

    public function testMalformedJsonIsABadRequest(): void
    {
        $request = Request::create('POST', '/', ['content-type' => 'application/json'], content: '{');

        $this->expectException(HttpException::class);
        $request->body();
    }

    public function testResponses(): void
    {
        self::assertSame('{"a":"/ə"}', Response::json(['a' => '/ə'])->body);
        self::assertSame('/next', Response::redirect('/next')->headers['Location']);
        self::assertSame(204, Response::noContent()->status);
        self::assertSame(201, Response::text('ok')->withStatus(201)->status);
        self::assertStringStartsWith('text/html', Response::html('<p>')->headers['Content-Type']);

        $this->expectOutputString('hi');
        Response::text('hi')->send();
    }

    public function testCookiesHaveSafeDefaultsAndSurviveCopies(): void
    {
        $response = Response::text('a')
            ->withCookie(new Cookie('session', 'abc'))
            ->withCookie(new Cookie('theme', 'dark', maxAge: 60, httpOnly: false))
            ->withHeader('X-A', 'b')
            ->withStatus(201)
            ->withoutBody();

        self::assertCount(2, $response->cookies);
        self::assertSame(
            ['expires' => 0, 'path' => '/', 'domain' => '', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax'],
            $response->cookies[0]->options(),
        );
        self::assertGreaterThan(time(), $response->cookies[1]->options()['expires']);
    }

    public function testHeaderInjectionIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Response::text('')->withHeader('X-A', "a\r\nSet-Cookie: b");
    }

    public function testConfigUsesDotNotation(): void
    {
        $config = new Config(['db' => ['host' => 'x', 'port' => null]]);

        self::assertSame('x', $config->get('db.host'));
        self::assertNull($config->get('db.port', 1));
        self::assertSame(2, $config->get('db.host.deeper', 2));
    }

    public function testEnvFile(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($file, "# note\nROCKET_A=\"quoted value\"\nROCKET_B=true\nHOME=/nope\n");
        Env::load($file);
        unlink($file);

        self::assertSame('quoted value', Env::get('ROCKET_A'));
        self::assertTrue(Env::bool('ROCKET_B'));
        self::assertNotSame('/nope', Env::get('HOME'));
        self::assertSame('d', Env::get('ROCKET_MISSING', 'd'));
    }
}

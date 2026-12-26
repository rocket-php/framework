<?php

declare(strict_types=1);

namespace TodoApp\Auth;

use Rocket\Container\Bind;
use Rocket\Container\Service;
use Rocket\Foundation\Config;
use Rocket\Http\Guard;
use Rocket\Http\HttpException;
use Rocket\Http\Request;

#[Service]
#[Bind(Guard::class)]
final readonly class TokenGuard implements Guard
{
    public function __construct(private Config $config) {}

    public function authorize(Request $request, array $abilities): Request
    {
        $expected = $this->config->get('todos.token');
        $given = $request->bearerToken();

        if (!is_string($expected) || $expected === '' || $given === null || !hash_equals($expected, $given)) {
            throw new HttpException(401, 'Unauthorized', ['WWW-Authenticate' => 'Bearer']);
        }

        return $request->withAttribute('user', 'owner');
    }
}

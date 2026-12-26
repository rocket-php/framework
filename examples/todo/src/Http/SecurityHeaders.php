<?php

declare(strict_types=1);

namespace TodoApp\Http;

use Closure;
use Rocket\Http\Middleware;
use Rocket\Http\Request;
use Rocket\Http\Response;

final class SecurityHeaders implements Middleware
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request)->withHeader('X-Content-Type-Options', 'nosniff');
    }
}

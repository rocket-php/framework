<?php

declare(strict_types=1);

namespace Rocket\Tests\Fixtures\App;

use Closure;
use Rocket\Http\Middleware;
use Rocket\Http\Request;
use Rocket\Http\Response;

final class Stamp implements Middleware
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request)->withHeader('X-Stamp', 'yes');
    }
}

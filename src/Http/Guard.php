<?php

declare(strict_types=1);

namespace Rocket\Http;

interface Guard
{
    /**
     * Throw an HttpException (401 or 403) to reject. Return the request, optionally
     * with attributes such as the current user, to let it through.
     *
     * @param list<string> $abilities
     */
    public function authorize(Request $request, array $abilities): Request;
}

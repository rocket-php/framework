<?php

declare(strict_types=1);

namespace Rocket\Tests\Fixtures\App;

use Rocket\Http\Request;
use Rocket\Routing\Attributes\Authorize;
use Rocket\Routing\Attributes\Controller;
use Rocket\Routing\Attributes\FromBody;
use Rocket\Routing\Attributes\FromQuery;
use Rocket\Routing\Attributes\Get;
use Rocket\Routing\Attributes\Middleware;
use Rocket\Routing\Attributes\Post;
use Rocket\Routing\Attributes\Put;
use Rocket\Tests\Fixtures\Color;

#[Controller('probe')]
#[Middleware(Stamp::class)]
final class ProbeController
{
    #[Get('/color/{color}')]
    public function color(Color $color): string
    {
        return $color->value;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<string, mixed>
     */
    #[Post('/echo')]
    public function echoBack(#[FromBody] array $data, #[FromQuery] int $page = 1): array
    {
        return ['data' => $data, 'page' => $page];
    }

    #[Put('/name')]
    public function name(#[FromBody] ?string $name): void {}

    #[Get('/boom')]
    public function boom(): never
    {
        throw new \RuntimeException('secret detail');
    }

    #[Get('/me')]
    #[Authorize]
    #[Authorize('profile.read')]
    public function me(Request $request): mixed
    {
        return $request->attribute('user');
    }
}

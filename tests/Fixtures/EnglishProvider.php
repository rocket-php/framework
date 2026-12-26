<?php

declare(strict_types=1);

namespace Rocket\Tests\Fixtures;

use Rocket\Container\Container;
use Rocket\Container\ServiceProvider;

final class EnglishProvider implements ServiceProvider
{
    public function register(Container $container): void
    {
        $container->singleton(Greeter::class, LoudGreeter::class);
    }
}

<?php

declare(strict_types=1);

namespace Rocket\Container;

interface ServiceProvider
{
    public function register(Container $container): void;
}

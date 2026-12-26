<?php

declare(strict_types=1);

namespace Rocket\Container;

enum Lifetime
{
    case Singleton;
    case Scoped;
    case Transient;
}

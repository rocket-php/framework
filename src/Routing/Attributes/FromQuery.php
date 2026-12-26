<?php

declare(strict_types=1);

namespace Rocket\Routing\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class FromQuery {}

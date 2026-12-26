<?php

declare(strict_types=1);

namespace Rocket\Tests\Fixtures;

use Rocket\Container\Bind;
use Rocket\Container\Service;

#[Service]
#[Bind(Tagged::class)]
final class TaggedService implements Tagged {}

<?php

declare(strict_types=1);

namespace Rocket\Tests\Fixtures;

use DateTimeImmutable;
use Rocket\Validation\ArrayOf;
use Rocket\Validation\Field;
use Rocket\Validation\Rules\Email;
use Rocket\Validation\Rules\Length;
use Rocket\Validation\Rules\OneOf;
use Rocket\Validation\Rules\Pattern;

final readonly class Order
{
    /**
     * @param list<Line> $lines
     */
    public function __construct(
        #[Email]
        public string $email,
        #[ArrayOf(Line::class), Length(min: 1)]
        public array $lines,
        public Color $color = Color::Red,
        public ?Line $gift = null,
        public ?DateTimeImmutable $at = null,
        public ?string $note = null,
        #[Field("zip_code"), Pattern("/^\d{4}$/")]
        public string $zip = "1000",
        #[OneOf(["card", "cash"])]
        public string $payment = "card",
    ) {}
}

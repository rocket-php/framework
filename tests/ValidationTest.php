<?php

declare(strict_types=1);

namespace Rocket\Tests;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rocket\Tests\Fixtures\Color;
use Rocket\Tests\Fixtures\Order;
use Rocket\Tests\Fixtures\Size;
use Rocket\Validation\Caster;
use Rocket\Validation\Hydrator;
use Rocket\Validation\InvalidValue;
use Rocket\Validation\Rules;
use Rocket\Validation\ValidationException;

final class ValidationTest extends TestCase
{
    /**
     * @return iterable<array{mixed, string, mixed}>
     */
    public static function accepted(): iterable
    {
        yield ['5', 'int', 5];
        yield [-3, 'int', -3];
        yield ['1.5', 'float', 1.5];
        yield [2, 'float', 2.0];
        yield ['false', 'bool', false];
        yield [1, 'bool', true];
        yield ['red', Color::class, Color::Red];
        yield ['2', Size::class, Size::Large];
        yield [['a'], 'array', ['a']];
    }

    /**
     * @return iterable<array{mixed, string}>
     */
    public static function rejected(): iterable
    {
        yield ['1.5', 'int'];
        yield ['abc', 'int'];
        yield [true, 'int'];
        yield ['1e999', 'float'];
        yield ['', 'bool'];
        yield ['yes please', 'bool'];
        yield [5, 'string'];
        yield ['a', 'array'];
        yield ['green', Color::class];
        yield [['red'], Color::class];
        yield ['tomorrow', DateTimeImmutable::class];
        yield ['2026-02-30', DateTimeImmutable::class];
        yield ['2026-01-01T25:00', DateTimeImmutable::class];
    }

    #[DataProvider('accepted')]
    public function testCasts(mixed $input, string $type, mixed $expected): void
    {
        self::assertSame($expected, Caster::cast($input, $type));
    }

    #[DataProvider('rejected')]
    public function testRejects(mixed $input, string $type): void
    {
        $this->expectException(InvalidValue::class);
        Caster::cast($input, $type);
    }

    public function testHydratesNestedData(): void
    {
        $order = new Hydrator()->hydrate(Order::class, [
            'email' => 'a@example.com',
            'lines' => [['quantity' => '2']],
            'color' => 'blue',
            'gift' => ['quantity' => 1],
            'at' => '2026-03-01T10:30:00Z',
            'zip_code' => '2000',
            'unknown' => 'ignored',
        ]);

        self::assertSame(2, $order->lines[0]->quantity);
        self::assertSame(Color::Blue, $order->color);
        self::assertSame(1, $order->gift?->quantity);
        self::assertSame('2026-03-01', $order->at?->format('Y-m-d'));
        self::assertSame('2000', $order->zip);
        self::assertNull($order->note);
    }

    public function testReportsEveryErrorAtOnce(): void
    {
        try {
            new Hydrator()->hydrate(Order::class, [
                'lines' => [['quantity' => 0], 'nope'],
                'color' => null,
                'gift' => ['quantity' => 'x'],
                'zip_code' => 'abc',
                'payment' => 'iou',
            ]);
            self::fail('Expected a validation error.');
        } catch (ValidationException $e) {
            self::assertSame([
                'email' => 'email is required',
                'lines.0.quantity' => 'lines.0.quantity must be at least 1',
                'lines.1' => 'lines.1 must be an object',
                'color' => 'color cannot be null',
                'gift.quantity' => 'gift.quantity must be an integer',
                'zip_code' => 'zip_code has an invalid format',
                'payment' => 'payment must be one of: card, cash',
            ], $e->errors);
        }
    }

    public function testRuleMessages(): void
    {
        self::assertSame('must have at least 2 characters', new Rules\Length(min: 2)->check('a'));
        self::assertSame('must have at most 1 items', new Rules\Length(max: 1)->check([1, 2]));
        self::assertSame('must be text or a list', new Rules\Length()->check(5));
        self::assertSame('must be at most 3', new Rules\Range(max: 3)->check(4));
        self::assertSame('must be a number', new Rules\Range()->check('4'));
        self::assertSame('must be a valid email address', new Rules\Email()->check('x'));
        self::assertNull(new Rules\Length(min: 2)->check('əə'));
    }
}

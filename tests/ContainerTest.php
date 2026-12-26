<?php

declare(strict_types=1);

namespace Rocket\Tests;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Rocket\Container\Container;
use Rocket\Container\ContainerException;
use Rocket\Container\NotFoundException;
use Rocket\Container\ServiceDiscovery;
use Rocket\Tests\Fixtures\Clock;
use Rocket\Tests\Fixtures\CycleA;
use Rocket\Tests\Fixtures\Greeter;
use Rocket\Tests\Fixtures\LoudGreeter;
use Rocket\Tests\Fixtures\NeedsScalar;
use Rocket\Tests\Fixtures\OptionalDependency;
use Rocket\Tests\Fixtures\PoliteGreeter;
use Rocket\Tests\Fixtures\RequestId;
use Rocket\Tests\Fixtures\UsesRequestId;

final class ContainerTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        $this->container = new Container();
    }

    public function testResolvesItself(): void
    {
        self::assertSame($this->container, $this->container->get(ContainerInterface::class));
    }

    public function testUnregisteredClassesAreAutowiredAsTransient(): void
    {
        self::assertNotSame($this->container->get(Clock::class), $this->container->get(Clock::class));
    }

    public function testLifetimes(): void
    {
        $this->container->singleton(Clock::class);
        $this->container->scoped(RequestId::class);

        self::assertSame($this->container->get(Clock::class), $this->container->get(Clock::class));

        $first = $this->container->get(RequestId::class);
        self::assertSame($first, $this->container->get(RequestId::class));

        $this->container->forgetScoped();
        self::assertNotSame($first, $this->container->get(RequestId::class));
    }

    public function testBindsInterfacesAndFollowsChains(): void
    {
        $this->container->singleton(Greeter::class, PoliteGreeter::class);
        self::assertSame($this->container->get(Greeter::class), $this->container->get(PoliteGreeter::class));

        $this->container->singleton(PoliteGreeter::class, LoudGreeter::class);
        self::assertInstanceOf(LoudGreeter::class, $this->container->get(Greeter::class));
    }

    public function testCircularBindingFails(): void
    {
        $this->container->singleton(PoliteGreeter::class, LoudGreeter::class);
        $this->container->singleton(LoudGreeter::class, PoliteGreeter::class);

        $this->expectException(ContainerException::class);
        $this->container->get(PoliteGreeter::class);
    }

    public function testFactoryReceivesTheContainer(): void
    {
        $this->container->singleton('clock', fn(Container $c): object => $c->get(Clock::class));

        self::assertInstanceOf(Clock::class, $this->container->get('clock'));
    }

    public function testFactoryMustReturnAnObject(): void
    {
        $this->container->singleton('broken', fn(): string => 'no');

        $this->expectExceptionMessage('must return an object');
        $this->container->get('broken');
    }

    public function testCircularDependencyIsReportedWithItsChain(): void
    {
        $this->expectExceptionMessage('CycleA -> ' . Fixtures\CycleB::class . ' -> ' . CycleA::class);
        $this->container->get(CycleA::class);
    }

    public function testSingletonCannotCaptureScopedService(): void
    {
        $this->container->scoped(RequestId::class);
        $this->container->singleton(UsesRequestId::class);
        $this->container->get(RequestId::class);

        $this->expectExceptionMessage('cannot depend on scoped');
        $this->container->get(UsesRequestId::class);
    }

    public function testDefaultsAreUsedWhenNothingCanBeResolved(): void
    {
        self::assertNull($this->container->get(OptionalDependency::class)->greeter);
    }

    public function testScalarWithoutDefaultFails(): void
    {
        $this->expectExceptionMessage('Cannot resolve parameter $name');
        $this->container->get(NeedsScalar::class);
    }

    public function testMissingAndAbstractServicesFail(): void
    {
        self::assertFalse($this->container->has(Greeter::class));

        $this->expectException(NotFoundException::class);
        $this->container->get(Greeter::class);
    }

    public function testDiscoveryRegistersServicesBindingsAndProviders(): void
    {
        ServiceDiscovery::register($this->container, [
            Fixtures\EnglishProvider::class,
            PoliteGreeter::class,
            Fixtures\TaggedService::class,
        ]);

        self::assertInstanceOf(LoudGreeter::class, $this->container->get(Greeter::class));
        self::assertSame(
            $this->container->get(Fixtures\Tagged::class),
            $this->container->get(Fixtures\TaggedService::class),
        );
    }
}

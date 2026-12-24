<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Container;

use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\Exception\ServiceResolutionException;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Tests\Fixtures\Container\ConsumerService;
use Everfrost\Silverweave\Tests\Fixtures\Container\DependencyInterface;
use Everfrost\Silverweave\Tests\Fixtures\Container\DependencyService;
use Everfrost\Silverweave\Tests\Fixtures\Container\NestedService;
use Everfrost\Silverweave\Tests\Fixtures\Container\RequiredScalarService;
use PHPUnit\Framework\TestCase;
use stdClass;

final class AutowiringTest extends TestCase
{
    private function createRegistry(): ServiceRegistry
    {
        return (new ServiceRegistry())
            ->register(
                ServiceDefinition::forClass(DependencyInterface::class, DependencyService::class)
            )
            ->register(
                ServiceDefinition::forClass(ConsumerService::class, ConsumerService::class)
            );
    }

    public function testItInjectsInterfaceDependencies(): void
    {
        $container = new Container($this->createRegistry());

        $service = $container->get(ConsumerService::class);

        self::assertInstanceOf(ConsumerService::class, $service);
        self::assertInstanceOf(DependencyService::class, $service->dependency);
        self::assertSame('dependency', $service->dependency->name());
    }

    public function testItUsesDefaultScalarValues(): void
    {
        $container = new Container($this->createRegistry());

        $service = $container->get(ConsumerService::class);

        self::assertInstanceOf(ConsumerService::class, $service);
        self::assertSame('default', $service->label);
    }


    public function testItPreservesDefaultNullValues(): void
    {
        $container = new Container($this->createRegistry());

        $service = $container->get(ConsumerService::class);

        self::assertInstanceOf(ConsumerService::class, $service);
        self::assertNull($service->context);
    }


    public function testItPrefersRegisteredDependenciesOverDefaults(): void
    {
        $context = new stdClass();

        $registry = $this->createRegistry()->register(
            ServiceDefinition::forInstance(stdClass::class, $context)
        );

        $container = new Container($registry);

        $service = $container->get(ConsumerService::class);

        self::assertInstanceOf(ConsumerService::class, $service);
        self::assertSame($context, $service->context);
    }


    public function testItResolvesNestedDependencies(): void
    {
        $registry = $this->createRegistry()->register(
            ServiceDefinition::forClass(NestedService::class, NestedService::class)
        );

        $container = new Container($registry);

        $service = $container->get(NestedService::class);

        self::assertInstanceOf(NestedService::class, $service);
        self::assertInstanceOf(DependencyService::class, $service->consumer->dependency);
    }

    public function testItReusesSharedInjectedDependencies(): void
    {
        $container = new Container($this->createRegistry());

        $service = $container->get(ConsumerService::class);

        self::assertInstanceOf(ConsumerService::class, $service);
        self::assertSame($container->get(DependencyInterface::class), $service->dependency);
    }


    public function testItRejectsMissingDependencies(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forClass(ConsumerService::class, ConsumerService::class)
        );

        $container = new Container($registry);

        $this->expectException(ServiceResolutionException::class);
        $this->expectExceptionMessageIsOrContains('is not registered');

        $container->get(ConsumerService::class);
    }


    public function testItRejectsRequiredScalarParameters(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forClass(RequiredScalarService::class, RequiredScalarService::class)
        );

        $container = new Container($registry);

        $this->expectException(ServiceResolutionException::class);
        $this->expectExceptionMessageIsOrContains('Cannot autowire parameter');

        $container->get(RequiredScalarService::class);
    }


    public function testItRejectsIncompatibleDependencies(): void
    {
        $registry = (new ServiceRegistry())
            ->register(
                ServiceDefinition::forInstance(DependencyInterface::class, new stdClass())
            )
            ->register(
                ServiceDefinition::forClass(ConsumerService::class, ConsumerService::class)
            );

        $container = new Container($registry);

        $this->expectException(ServiceResolutionException::class);
        $this->expectExceptionMessageIsOrContains('is incompatible with parameter');

        $container->get(ConsumerService::class);
    }
}

<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Container;

use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\Exception\ServiceResolutionException;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceLifetime;
use Everfrost\Silverweave\Container\ServiceRegistry;
use LogicException;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ServiceLifetimeTest extends TestCase
{
    public function testItSharesClassInstancesByDefault(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forClass('service', stdClass::class)
        );

        $container = new Container($registry);

        $first = $container->get('service');
        $second = $container->get('service');

        self::assertSame($first, $second);
    }


    public function testItCreatesTransientClassInstances(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forClass('service', stdClass::class, ServiceLifetime::Transient)
        );

        $container = new Container($registry);

        $first = $container->get('service');
        $second = $container->get('service');

        self::assertNotSame($first, $second);
    }

    public function testItSharesFactoryInstances(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forFactory('service', static fn (): object => new stdClass())
        );

        $container = new Container($registry);

        self::assertSame($container->get('service'), $container->get('service'));
    }

    public function testItResolvesTransientFactoriesOnEveryCall(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forFactory(
                'service',
                static fn (): object => new stdClass(),
                ServiceLifetime::Transient
            )
        );

        $container = new Container($registry);

        self::assertNotSame($container->get('service'), $container->get('service'));
    }

    public function testItPreservesRegisteredInstances(): void
    {
        $instance = new stdClass();

        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forInstance('service', $instance)
        );

        $container = new Container($registry);

        self::assertSame($instance, $container->get('service'));
    }

    public function testItIsolatesSharedInstancesBetweenContainers(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forClass('service', stdClass::class)
        );

        $first = new Container($registry);
        $second = new Container($registry);

        self::assertNotSame($first->get('service'), $second->get('service'));
    }

    public function testItIsolatesSharedFactoriesBetweenContainers(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forFactory(
                'service',
                static fn (): object => new stdClass()
            )
        );

        $first = new Container($registry);
        $second = new Container($registry);

        self::assertNotSame($first->get('service'), $second->get('service'));
    }

    public function testItCachesServicesByIdentifier(): void
    {
        $registry = (new ServiceRegistry())
            ->register(ServiceDefinition::forClass('first', stdClass::class))
            ->register(ServiceDefinition::forClass('second', stdClass::class));

        $container = new Container($registry);

        self::assertNotSame($container->get('first'), $container->get('second'));
    }

    public function testItDoesNotResolveServicesWhenCheckingAvailability(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forFactory(
                'service',
                static function (): object {
                    throw new LogicException('Factory must not be executed.');
                }
            )
        );

        $container = new Container($registry);

        self::assertTrue($container->has('service'));
    }

    public function testItDoesNotCacheFailedResolutions(): void
    {
        $factory = new class () {
            public int $calls = 0;

            public function create(): object
            {
                ++$this->calls;

                if ($this->calls === 1) {
                    throw new LogicException(
                        'First resolution failed.'
                    );
                }

                return new stdClass();
            }
        };

        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forFactory(
                'service',
                static fn (): object => $factory->create()
            )
        );

        $container = new Container($registry);

        try {
            $container->get('service');

            self::fail('Expected the first resolution to fail.');
        } catch (ServiceResolutionException $exception) {
            self::assertInstanceOf(LogicException::class, $exception->getPrevious());
        }

        $instance = $container->get('service');

        self::assertInstanceOf(stdClass::class, $instance);
        self::assertSame($instance, $container->get('service'));
        self::assertSame(2, $factory->calls);
    }

    public function testItPreservesExplicitInstancesAcrossContainers(): void
    {
        $instance = new stdClass();

        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forInstance('service', $instance)
        );

        $first = new Container($registry);
        $second = new Container($registry);

        self::assertSame($instance, $first->get('service'));
        self::assertSame($instance, $second->get('service'));
    }
}

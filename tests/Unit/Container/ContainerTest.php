<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Container;

use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\ContainerInterface;
use Everfrost\Silverweave\Container\Exception\ServiceNotFoundException;
use Everfrost\Silverweave\Container\Exception\ServiceResolutionException;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use FilterIterator;
use LogicException;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;

final class ContainerTest extends TestCase
{
    public function testItDetectsRegisteredServices(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forClass('service', stdClass::class)
        );

        $container = new Container($registry);

        self::assertTrue($container->has('service'));
        self::assertFalse($container->has('missing'));
    }


    public function testItResolvesInstanceServices(): void
    {
        $instance = new stdClass();

        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forInstance('service', $instance)
        );

        $container = new Container($registry);

        self::assertSame($instance, $container->get('service'));
    }


    public function testItResolvesClassServices(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forClass('service', stdClass::class)
        );

        $container = new Container($registry);

        self::assertInstanceOf(stdClass::class, $container->get('service'));
    }

    public function testItResolvesFactoryServices(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forFactory('service', static fn (): object => new stdClass())
        );

        $container = new Container($registry);

        self::assertInstanceOf(stdClass::class, $container->get('service'));
    }

    public function testItProvidesContainerToFactories(): void
    {
        $dependency = new stdClass();

        $registry = (new ServiceRegistry())
            ->register(ServiceDefinition::forInstance('dependency', $dependency))
            ->register(
                ServiceDefinition::forFactory(
                    'service',
                    static fn (ContainerInterface $container): object => $container->get('dependency')
                )
            );

        $container = new Container($registry);

        self::assertSame($dependency, $container->get('service'));
    }

    public function testItRejectsMissingServices(): void
    {
        $container = new Container();

        $this->expectException(ServiceNotFoundException::class);

        $container->get('missing');
    }


    public function testItRejectsMissingClasses(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forClass('service', 'MissingServiceClass')
        );

        $container = new Container($registry);

        $this->expectException(ServiceResolutionException::class);

        $container->get('service');
    }

    public function testItRejectsNonInstantiableClasses(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forClass('service', FilterIterator::class)
        );

        $container = new Container($registry);

        $this->expectException(ServiceResolutionException::class);

        $container->get('service');
    }


    public function testItRejectsUnresolvedConstructorArguments(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forClass('service', ReflectionClass::class)
        );

        $container = new Container($registry);

        $this->expectException(ServiceResolutionException::class);
        $this->expectExceptionMessageIsOrContains('requires constructor arguments');

        $container->get('service');
    }


    public function testItRejectsInvalidFactoryResults(): void
    {
        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forFactory(
                'service',
                static fn (): string => 'invalid'
            )
        );

        $container = new Container($registry);

        $this->expectException(ServiceResolutionException::class);

        $container->get('service');
    }

    public function testItWrapsFactoryExceptions(): void
    {
        $failure = new LogicException('Factory failure.');

        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forFactory(
                'service',
                static function () use ($failure): object {
                    throw $failure;
                }
            )
        );

        $container = new Container($registry);

        try {
            $container->get('service');
        } catch (ServiceResolutionException $exception) {
            self::assertSame($failure, $exception->getPrevious());

            return;
        }

        self::fail('Expected service resolution to fail.');
    }

    public function testItIsolatesRegisteredDefinitions(): void
    {
        $registry = new ServiceRegistry();

        $container = new Container($registry);

        $registry->register(ServiceDefinition::forClass('service', stdClass::class));

        self::assertFalse($container->has('service'));
        self::assertTrue($registry->has('service'));
    }
}

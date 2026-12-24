<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Container;

use Everfrost\Silverweave\Container\Exception\InvalidServiceDefinitionException;
use Everfrost\Silverweave\Container\Exception\ServiceNotFoundException;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use LogicException;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ServiceRegistryTest extends TestCase
{
    public function testItStartsEmpty(): void
    {
        $registry = new ServiceRegistry();

        self::assertSame([], $registry->all());
        self::assertFalse($registry->has('service'));
    }


    public function testItRegistersDefinitions(): void
    {
        $registry = new ServiceRegistry();

        $definition = ServiceDefinition::forClass('service', stdClass::class);

        $registry->register($definition);

        self::assertTrue($registry->has('service'));
        self::assertSame($definition, $registry->get('service'));
    }


    public function testItSupportsFluentRegistration(): void
    {
        $registry = new ServiceRegistry();

        self::assertSame(
            $registry,
            $registry->register(ServiceDefinition::forClass('service', stdClass::class))
        );
    }


    public function testItRejectsDuplicateDefinitions(): void
    {
        $registry = new ServiceRegistry();

        $registry->register(
            ServiceDefinition::forClass('service', stdClass::class)
        );

        $this->expectException(InvalidServiceDefinitionException::class);

        $registry->register(ServiceDefinition::forInstance('service', new stdClass()));
    }


    public function testItRejectsMissingDefinitions(): void
    {
        $registry = new ServiceRegistry();

        $this->expectException(ServiceNotFoundException::class);

        $registry->get('missing');
    }


    public function testItReturnsAllDefinitions(): void
    {
        $first = ServiceDefinition::forClass('first', stdClass::class);
        $second = ServiceDefinition::forInstance('second', new stdClass());

        $registry = (new ServiceRegistry())
            ->register($first)
            ->register($second);

        self::assertSame([$first, $second], $registry->all());
    }


    public function testItDoesNotExecuteFactoriesDuringRegistration(): void
    {
        $factory = static function (): object {
            throw new LogicException('Factory must not be executed during registration.');
        };

        $registry = (new ServiceRegistry())->register(
            ServiceDefinition::forFactory('service', $factory)
        );

        self::assertSame($factory, $registry->get('service')->factory());
    }


    public function testItSupportsNumericIdentifiers(): void
    {
        $first = ServiceDefinition::forInstance('42', new stdClass());
        $second = ServiceDefinition::forInstance('042', new stdClass());

        $registry = (new ServiceRegistry())
            ->register($first)
            ->register($second);

        self::assertSame($first, $registry->get('42'));
        self::assertSame($second, $registry->get('042'));
    }
}

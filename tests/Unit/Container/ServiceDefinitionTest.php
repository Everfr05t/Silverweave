<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Container;

use Everfrost\Silverweave\Container\Exception\InvalidServiceDefinitionException;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceLifetime;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ServiceDefinitionTest extends TestCase
{
    public function testItDefinesClassServices(): void
    {
        $definition = ServiceDefinition::forClass('service', stdClass::class);

        self::assertSame('service', $definition->id());
        self::assertSame(stdClass::class, $definition->className());
        self::assertSame(ServiceLifetime::Shared, $definition->lifetime());
        self::assertNull($definition->factory());
        self::assertNull($definition->instance());
    }

    public function testItSupportsTransientClassServices(): void
    {
        $definition = ServiceDefinition::forClass('service', stdClass::class, ServiceLifetime::Transient);

        self::assertSame(ServiceLifetime::Transient, $definition->lifetime());
    }

    public function testItDefinesFactoryServices(): void
    {
        $factory = static fn (): object => new stdClass();

        $definition = ServiceDefinition::forFactory('service', $factory, ServiceLifetime::Transient);

        self::assertSame('service', $definition->id());
        self::assertSame($factory, $definition->factory());
        self::assertSame(ServiceLifetime::Transient, $definition->lifetime());
        self::assertNull($definition->className());
        self::assertNull($definition->instance());
    }

    public function testItDefinesInstanceServices(): void
    {
        $instance = new stdClass();

        $definition = ServiceDefinition::forInstance('service', $instance);

        self::assertSame('service', $definition->id());
        self::assertSame($instance, $definition->instance());
        self::assertSame(ServiceLifetime::Shared, $definition->lifetime());
        self::assertNull($definition->className());
        self::assertNull($definition->factory());
    }

    public function testItRejectsEmptyIdentifiers(): void
    {
        $this->expectException(InvalidServiceDefinitionException::class);

        ServiceDefinition::forClass('', stdClass::class);
    }

    public function testItRejectsEmptyClassNames(): void
    {
        $this->expectException(InvalidServiceDefinitionException::class);


        ServiceDefinition::forClass('service', '');
    }
}

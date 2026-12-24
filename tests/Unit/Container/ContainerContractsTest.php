<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Container;

use Everfrost\Silverweave\Container\Exception\CircularDependencyException;
use Everfrost\Silverweave\Container\Exception\ContainerException;
use Everfrost\Silverweave\Container\Exception\InvalidServiceDefinitionException;
use Everfrost\Silverweave\Container\Exception\ServiceNotFoundException;
use Everfrost\Silverweave\Container\Exception\ServiceResolutionException;
use Everfrost\Silverweave\Container\ServiceLifetime;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

final class ContainerContractsTest extends TestCase
{
    public function testItSupportsSharedLifetime(): void
    {
        self::assertSame('shared', ServiceLifetime::Shared->value);
    }

    public function testItSupportsTransientLifetime(): void
    {
        self::assertSame('transient', ServiceLifetime::Transient->value);
    }

    public function testContainerExceptionImplementsPsr11(): void
    {
        self::assertInstanceOf(ContainerExceptionInterface::class, new ContainerException());
    }

    public function testNotFoundExceptionImplementsPsr11(): void
    {
        self::assertInstanceOf(NotFoundExceptionInterface::class, new ServiceNotFoundException());
    }

    public function testCircularDependencyIsResolutionFailure(): void
    {
        self::assertInstanceOf(ServiceResolutionException::class, new CircularDependencyException());
    }

    public function testInvalidDefinitionIsContainerFailure(): void
    {
        self::assertInstanceOf(ContainerException::class, new InvalidServiceDefinitionException());
    }
}

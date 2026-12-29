<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Integration\Database;

use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceLifetime;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Database\ConnectionFactory;
use Everfrost\Silverweave\Database\ConnectionFactoryInterface;
use Everfrost\Silverweave\Database\ConnectionManagerInterface;
use Everfrost\Silverweave\Database\TransactionManagerInterface;
use Everfrost\Silverweave\Integration\Database\DatabaseConfigResolver;
use Everfrost\Silverweave\Integration\Database\DatabaseServiceProvider;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseServiceProviderTest extends TestCase
{
    public function testItRegistersStandardServices(): void
    {
        $registry = new ServiceRegistry();

        (new DatabaseServiceProvider())->register($registry);

        $services = [
            DatabaseConfigResolver::class,
            ConnectionFactoryInterface::class,
            ConnectionManagerInterface::class,
            TransactionManagerInterface::class,
            PDO::class,
        ];

        self::assertCount(5, $registry->all());

        foreach ($services as $service) {
            self::assertTrue($registry->has($service));
            self::assertSame(ServiceLifetime::Shared, $registry->get($service)->lifetime());
        }
    }


    public function testItIsIdempotent(): void
    {
        $registry = new ServiceRegistry();

        $provider = new DatabaseServiceProvider();

        $provider->register($registry);

        $definitions = $registry->all();

        $provider->register($registry);

        self::assertSame($definitions, $registry->all());
    }


    public function testItPreservesExistingDefinitions(): void
    {
        $registry = new ServiceRegistry();

        $definition = ServiceDefinition::forClass(
            ConnectionFactoryInterface::class,
            ConnectionFactory::class,
            ServiceLifetime::Transient
        );

        $registry->register($definition);

        (new DatabaseServiceProvider())->register($registry);

        self::assertSame($definition, $registry->get(ConnectionFactoryInterface::class));
        self::assertCount(5, $registry->all());
    }
}

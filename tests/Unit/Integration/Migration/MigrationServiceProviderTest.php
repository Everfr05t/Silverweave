<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Integration\Migration;

use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Database\ConnectionManagerInterface;
use Everfrost\Silverweave\Database\TransactionManagerInterface;
use Everfrost\Silverweave\Integration\Migration\ConfiguredMigrationRunner;
use Everfrost\Silverweave\Integration\Migration\MigrationConfigResolver;
use Everfrost\Silverweave\Integration\Migration\MigrationServiceProvider;
use Everfrost\Silverweave\Migration\MigrationConfig;
use Everfrost\Silverweave\Migration\MigrationLoaderInterface;
use Everfrost\Silverweave\Migration\MigrationPlanner;
use Everfrost\Silverweave\Migration\MigrationRepositoryFactoryInterface;
use Everfrost\Silverweave\Migration\MigrationRunner;
use PHPUnit\Framework\TestCase;

final class MigrationServiceProviderTest extends TestCase
{
    public function testItRegistersMigrationServices(): void
    {
        $registry = new ServiceRegistry();

        (new MigrationServiceProvider())->register($registry);

        self::assertTrue($registry->has(MigrationConfigResolver::class));
        self::assertTrue($registry->has(MigrationConfig::class));
        self::assertTrue($registry->has(MigrationLoaderInterface::class));
        self::assertTrue($registry->has(MigrationPlanner::class));
        self::assertTrue($registry->has(MigrationRepositoryFactoryInterface::class));
        self::assertTrue($registry->has(MigrationRunner::class));
        self::assertTrue($registry->has(ConfiguredMigrationRunner::class));
    }

    public function testItSupportsRepeatedRegistration(): void
    {
        $registry = new ServiceRegistry();

        $provider = new MigrationServiceProvider();
        $provider->register($registry);
        $provider->register($registry);

        self::assertCount(7, $registry->all());
    }

    public function testItPreservesExplicitDefinitions(): void
    {
        $registry = new ServiceRegistry();

        $loader = $this->createStub(MigrationLoaderInterface::class);

        $registry->register(
            ServiceDefinition::forInstance(MigrationLoaderInterface::class, $loader)
        );

        (new MigrationServiceProvider())->register($registry);

        self::assertSame($loader, $registry->get(MigrationLoaderInterface::class)->instance());
    }

    public function testItDoesNotRegisterDatabaseServices(): void
    {
        $registry = new ServiceRegistry();

        (new MigrationServiceProvider())->register($registry);

        self::assertFalse($registry->has(ConnectionManagerInterface::class));
        self::assertFalse($registry->has(TransactionManagerInterface::class));
    }
}

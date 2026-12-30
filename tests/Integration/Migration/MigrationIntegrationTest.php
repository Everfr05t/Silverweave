<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Migration;

use Everfrost\Silverweave\Config\Config;
use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Database\ConnectionManagerInterface;
use Everfrost\Silverweave\Database\Exception\ConnectionNotFoundException;
use Everfrost\Silverweave\Integration\Database\DatabaseServiceProvider;
use Everfrost\Silverweave\Integration\Migration\ConfiguredMigrationRunner;
use Everfrost\Silverweave\Integration\Migration\MigrationServiceProvider;
use Everfrost\Silverweave\Migration\MigrationCatalog;
use Everfrost\Silverweave\Migration\MigrationLoaderInterface;
use Everfrost\Silverweave\Migration\PdoMigrationRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class MigrationIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        if (!extension_loaded('pdo') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('The PDO SQLite driver is not available.');
        }
    }

    public function testItRunsMigrationsOnTheDefaultConnection(): void
    {
        $container = $this->createContainer([
            'directory' => $this->fixtureDirectory(),
        ]);

        $runner = $container->get(ConfiguredMigrationRunner::class);

        self::assertInstanceOf(ConfiguredMigrationRunner::class, $runner);
        self::assertSame(2, $runner->run());

        $manager = $container->get(ConnectionManagerInterface::class);

        self::assertInstanceOf(ConnectionManagerInterface::class, $manager);

        $repository = new PdoMigrationRepository($manager->get());

        self::assertSame(['202612290001', '202612290002'], $repository->appliedVersions());
    }

    public function testItUsesTheConfiguredConnection(): void
    {
        $container = $this->createContainer([
            'directory' => $this->fixtureDirectory(),
            'connection' => 'secondary',
        ]);

        $runner = $container->get(ConfiguredMigrationRunner::class);

        self::assertInstanceOf(ConfiguredMigrationRunner::class, $runner);
        self::assertSame(2, $runner->run());

        $manager = $container->get(ConnectionManagerInterface::class);

        self::assertInstanceOf(ConnectionManagerInterface::class, $manager);
        self::assertFalse($manager->isResolved('primary'));
        self::assertTrue($manager->isResolved('secondary'));

        $repository = new PdoMigrationRepository(
            $manager->get('secondary')
        );

        self::assertSame(['202612290001', '202612290002'], $repository->appliedVersions());
    }

    public function testItDefersLoadingAndConnectionResolution(): void
    {
        $loader = $this->createMock(MigrationLoaderInterface::class);
        $loader->expects($this->never())->method('load');

        $container = $this->createContainer(
            [
                'directory' => $this->fixtureDirectory(),
            ],
            $loader
        );

        $runner = $container->get(ConfiguredMigrationRunner::class);

        self::assertInstanceOf(ConfiguredMigrationRunner::class, $runner);

        $manager = $container->get(ConnectionManagerInterface::class);

        self::assertInstanceOf(ConnectionManagerInterface::class, $manager);
        self::assertFalse($manager->isResolved());
    }

    public function testItUsesACustomMigrationLoader(): void
    {
        $directory = $this->fixtureDirectory();

        $loader = $this->createMock(MigrationLoaderInterface::class);
        $loader->expects($this->once())->method('load')
            ->with($directory)
            ->willReturn(new MigrationCatalog());

        $container = $this->createContainer(
            [
                'directory' => $directory,
            ],
            $loader
        );

        $runner = $container->get(ConfiguredMigrationRunner::class);

        self::assertInstanceOf(ConfiguredMigrationRunner::class, $runner);
        self::assertSame(0, $runner->run());
    }

    public function testItRejectsUnknownConnections(): void
    {
        $container = $this->createContainer([
            'directory' => $this->fixtureDirectory(),
            'connection' => 'missing',
        ]);

        $runner = $container->get(ConfiguredMigrationRunner::class);

        self::assertInstanceOf(ConfiguredMigrationRunner::class, $runner);

        $this->expectException(ConnectionNotFoundException::class);

        $runner->run();
    }

    private function fixtureDirectory(): string
    {
        return dirname(__DIR__, 2) . '/Fixtures/Migration/Valid';
    }

    /**
     * @param array<string, mixed> $migration
     */
    private function createContainer(array $migration, ?MigrationLoaderInterface $loader = null): Container
    {
        $config = new Config([
            'database' => [
                'default' => 'primary',
                'connections' => [
                    'primary' => [
                        'dsn' => 'sqlite::memory:',
                    ],
                    'secondary' => [
                        'dsn' => 'sqlite::memory:',
                    ],
                ],
            ],
            'migration' => $migration,
        ]);

        $registry = new ServiceRegistry();
        $registry->register(
            ServiceDefinition::forInstance(ConfigInterface::class, $config)
        );

        if ($loader !== null) {
            $registry->register(
                ServiceDefinition::forInstance(MigrationLoaderInterface::class, $loader)
            );
        }

        (new DatabaseServiceProvider())->register($registry);
        (new MigrationServiceProvider())->register($registry);

        return new Container($registry);
    }
}

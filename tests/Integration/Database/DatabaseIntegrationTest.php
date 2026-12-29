<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Database;

use Everfrost\Silverweave\Config\Config;
use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Config\Exception\ConfigKeyNotFoundException;
use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\Exception\ServiceResolutionException;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Database\ConnectionManagerInterface;
use Everfrost\Silverweave\Database\Exception\InvalidDatabaseConfigException;
use Everfrost\Silverweave\Integration\Database\DatabaseServiceProvider;
use Everfrost\Silverweave\Tests\Fixtures\Database\DatabaseConsumer;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        if (!extension_loaded('pdo') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('The PDO SQLite driver is not available.');
        }
    }

    public function testItAssemblesDatabaseServices(): void
    {
        $container = $this->createContainer([
            'connections' => [
                'default' => [
                    'dsn' => 'sqlite::memory:',
                ],
            ],
        ]);

        $manager = $container->get(ConnectionManagerInterface::class);

        self::assertInstanceOf(ConnectionManagerInterface::class, $manager);
        self::assertSame('default', $manager->defaultName());
        self::assertFalse($manager->isResolved());

        $consumer = $container->get(DatabaseConsumer::class);

        self::assertInstanceOf(DatabaseConsumer::class, $consumer);
        self::assertSame($manager->get(), $consumer->connection);
        self::assertSame($consumer->connection, $container->get(PDO::class));
    }


    public function testItSupportsIndependentNamedConnections(): void
    {
        $container = $this->createContainer([
            'default' => 'primary',
            'connections' => [
                'primary' => [
                    'dsn' => 'sqlite::memory:',
                ],
                'secondary' => [
                    'dsn' => 'sqlite::memory:',
                ],
            ],
        ]);

        $manager = $container->get(ConnectionManagerInterface::class);

        self::assertInstanceOf(ConnectionManagerInterface::class, $manager);
        self::assertSame('primary', $manager->defaultName());

        $primary = $manager->get();

        self::assertFalse($manager->isResolved('secondary'));

        $primary->exec(
            'CREATE TABLE projects (
                id INTEGER PRIMARY KEY
            )'
        );

        $secondary = $manager->get('secondary');

        $statement = $secondary->query(
            "SELECT COUNT(*)
            FROM sqlite_master
            WHERE type = 'table'
            AND name = 'projects'"
        );

        self::assertNotFalse($statement);
        self::assertSame(0, $statement->fetchColumn());
    }

    public function testItExecutesTransactionsThroughContainer(): void
    {
        $container = $this->createContainer([
            'connections' => [
                'default' => [
                    'dsn' => 'sqlite::memory:',
                ],
            ],
        ]);

        $consumer = $container->get(DatabaseConsumer::class);

        self::assertInstanceOf(DatabaseConsumer::class, $consumer);

        $consumer->connection->exec(
            'CREATE TABLE projects (
                id INTEGER PRIMARY KEY,
                name VARCHAR(255) NOT NULL
            )'
        );

        $result = $consumer->transactions->run(
            $consumer->connection,
            static function (PDO $connection): int|false {
                return $connection->exec(
                    "INSERT INTO projects (name)
                    VALUES ('Silverweave')"
                );
            }
        );

        self::assertSame(1, $result);

        $statement = $consumer->connection->query('SELECT name FROM projects');

        self::assertNotFalse($statement);
        self::assertSame('Silverweave', $statement->fetchColumn());
    }

    public function testItRejectsMissingDatabaseConfiguration(): void
    {
        $container = $this->createContainer([]);

        try {
            $container->get(ConnectionManagerInterface::class);

            self::fail('Expected database configuration to fail.');
        } catch (ServiceResolutionException $exception) {
            self::assertInstanceOf(ConfigKeyNotFoundException::class, $exception->getPrevious());
        }
    }

    public function testItRejectsMissingDefaultConnection(): void
    {
        $container = $this->createContainer([
            'default' => 'missing',
            'connections' => [
                'primary' => [
                    'dsn' => 'sqlite::memory:',
                ],
            ],
        ]);

        try {
            $container->get(ConnectionManagerInterface::class);

            self::fail('Expected connection resolution to fail.');
        } catch (ServiceResolutionException $exception) {
            self::assertInstanceOf(InvalidDatabaseConfigException::class, $exception->getPrevious());
        }
    }

    /**
     * @param array<string, mixed> $database
     */
    private function createContainer(array $database): Container
    {
        $config = new Config(['database' => $database]);

        $registry = new ServiceRegistry();
        $registry->register(
            ServiceDefinition::forInstance(ConfigInterface::class, $config)
        );
        $registry->register(
            ServiceDefinition::forClass(DatabaseConsumer::class, DatabaseConsumer::class)
        );

        (new DatabaseServiceProvider())->register($registry);

        return new Container($registry);
    }
}

<?php


declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Database;

use Everfrost\Silverweave\Database\ConnectionFactory;
use Everfrost\Silverweave\Database\DatabaseConfig;
use Everfrost\Silverweave\Database\Exception\DatabaseConnectionException;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

final class ConnectionFactoryIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        if (!extension_loaded('pdo') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('The PDO SQLite driver is not available.');
        }
    }


    public function testItCreatesConfiguredConnection(): void
    {
        $connection = $this->createConnection();

        self::assertSame('sqlite', $connection->getAttribute(PDO::ATTR_DRIVER_NAME));
        self::assertSame(PDO::ERRMODE_EXCEPTION, $connection->getAttribute(PDO::ATTR_ERRMODE));
        self::assertSame(PDO::FETCH_ASSOC, $connection->getAttribute(PDO::ATTR_DEFAULT_FETCH_MODE));
    }


    public function testItFetchesAssociativeRows(): void
    {
        $connection = $this->createConnection();

        $statement = $connection->query("SELECT 1 AS id, 'Silverweave' AS name");

        self::assertNotFalse($statement);
        self::assertSame(
            [
                'id' => 1,
                'name' => 'Silverweave',
            ],
            $statement->fetch()
        );
    }


    public function testItEnablesSqliteForeignKeys(): void
    {
        $connection = $this->createConnection();

        $connection->exec(
            'CREATE TABLE parents (
                id INTEGER PRIMARY KEY
            )'
        );

        $connection->exec(
            'CREATE TABLE children (
                id INTEGER PRIMARY KEY,
                parent_id INTEGER NOT NULL,
                FOREIGN KEY (parent_id) REFERENCES parents(id)
            )'
        );

        $this->expectException(PDOException::class);

        $connection->exec('INSERT INTO children (id, parent_id) VALUES (1, 999)');
    }


    public function testItCreatesIndependentConnections(): void
    {
        $factory = new ConnectionFactory();
        $config = new DatabaseConfig('sqlite::memory:');

        $first = $factory->create($config);
        $second = $factory->create($config);

        $first->exec(
            'CREATE TABLE projects (
                id INTEGER PRIMARY KEY
            )'
        );

        $statement = $second->query(
            "SELECT COUNT(*)
            FROM sqlite_master
            WHERE type = 'table'
            AND name = 'projects'"
        );

        self::assertNotFalse($statement);
        self::assertSame(0, $statement->fetchColumn());
    }


    public function testItWrapsConnectionFailures(): void
    {
        $config = new DatabaseConfig(
            'sqlite:'
            . sys_get_temp_dir()
            . '/silverweave-missing-'
            . bin2hex(random_bytes(8))
            . '/database.sqlite'
        );

        try {
            (new ConnectionFactory())->create($config);

            self::fail('Expected database connection to fail.');
        } catch (DatabaseConnectionException $exception) {
            self::assertInstanceOf(PDOException::class, $exception->getPrevious());
        }
    }


    private function createConnection(): PDO
    {
        return (new ConnectionFactory())->create(new DatabaseConfig('sqlite::memory:'));
    }
}

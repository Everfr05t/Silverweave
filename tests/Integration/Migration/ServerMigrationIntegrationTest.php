<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Migration;

use Everfrost\Silverweave\Database\ConnectionFactory;
use Everfrost\Silverweave\Database\DatabaseConfig;
use Everfrost\Silverweave\Database\DatabaseDriver;
use Everfrost\Silverweave\Migration\Exception\MigrationExecutionException;
use Everfrost\Silverweave\Migration\MigrationCatalog;
use Everfrost\Silverweave\Migration\MigrationInterface;
use Everfrost\Silverweave\Migration\MigrationLoader;
use Everfrost\Silverweave\Migration\MigrationRunner;
use Everfrost\Silverweave\Migration\PdoMigrationRepository;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ServerMigrationIntegrationTest extends TestCase
{
    #[DataProvider('serverDrivers')]
    public function testItExecutesMigrationsOnConfiguredServer(string $prefix, DatabaseDriver $driver): void
    {
        $dsn = $this->environment($prefix . '_DSN');

        if ($dsn === null || $dsn === '') {
            self::markTestSkipped('Migration test server is not configured.');
        }

        $config = new DatabaseConfig(
            $dsn,
            $this->environment($prefix . '_USER'),
            $this->environment($prefix . '_PASSWORD')
        );

        self::assertSame($driver, $config->driver());

        $connection = (new ConnectionFactory())->create($config);

        $namespace = 'silverweave_migration_' . bin2hex(random_bytes(8));

        $mysql = $driver === DatabaseDriver::MySql;

        $identifier = $mysql
            ? '`' . $namespace . '`'
            : '"' . $namespace . '"';

        $connection->exec(
            ($mysql ? 'CREATE DATABASE ' : 'CREATE SCHEMA ') . $identifier
        );

        try {
            $connection->exec(
                ($mysql ? 'USE ' : 'SET search_path TO ') . $identifier
            );

            $this->assertMigrationLifecycle($connection, $driver);
        } finally {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            $connection->exec(
                ($mysql ? 'DROP DATABASE ' : 'DROP SCHEMA ')
                . $identifier
                . ($mysql ? '' : ' CASCADE')
            );
        }
    }

    /**
     * @return iterable<string, array{string, DatabaseDriver}>
     */
    public static function serverDrivers(): iterable
    {
        yield 'MySQL' => ['SILVERWEAVE_TEST_MIGRATION_MYSQL', DatabaseDriver::MySql];
        yield 'MariaDB' => ['SILVERWEAVE_TEST_MIGRATION_MARIADB', DatabaseDriver::MySql];
        yield 'PostgreSQL' => ['SILVERWEAVE_TEST_MIGRATION_PGSQL', DatabaseDriver::PostgreSql];
    }

    private function assertMigrationLifecycle(PDO $connection, DatabaseDriver $driver): void
    {
        $catalog = (new MigrationLoader())->load(
            dirname(__DIR__, 2) . '/Fixtures/Migration/Valid'
        );

        $runner = new MigrationRunner();

        $firstExecution = $runner->run($connection, $catalog);
        $secondExecution = $runner->run($connection, $catalog);

        self::assertSame(2, $firstExecution);
        self::assertSame(0, $secondExecution);

        $connection->exec(
            "INSERT INTO projects (id, name, description)
            VALUES (1, 'Silverweave', 'Framework')"
        );

        $statement = $connection->query('SELECT description FROM projects WHERE id = 1');

        self::assertNotFalse($statement);
        self::assertSame('Framework', $statement->fetchColumn());

        $failure = new class () implements MigrationInterface {
            public function version(): string
            {
                return '202612290003';
            }

            public function up(PDO $connection): void
            {
                $connection->exec(
                    'CREATE TABLE migration_failure_probe (
                        id INTEGER PRIMARY KEY
                    )'
                );

                throw new RuntimeException('Migration failed.');
            }
        };

        $extendedCatalog = new MigrationCatalog(
            $catalog->get('202612290001')->migration(),
            $catalog->get('202612290002')->migration(),
            $failure
        );

        try {
            $runner->run($connection, $extendedCatalog);

            self::fail('Expected migration execution to fail.');
        } catch (MigrationExecutionException $exception) {
            self::assertInstanceOf(RuntimeException::class, $exception->getPrevious());
        }

        $repository = new PdoMigrationRepository($connection);

        self::assertSame(['202612290001', '202612290002'], $repository->appliedVersions());
        self::assertFalse($connection->inTransaction());

        $schema = $driver === DatabaseDriver::MySql ? 'DATABASE()' : 'current_schema()';

        $statement = $connection->query(
            "SELECT COUNT(*)
            FROM information_schema.tables
            WHERE table_name = 'migration_failure_probe'
            AND table_schema = " . $schema
        );

        self::assertNotFalse($statement);
        self::assertContains(
            $statement->fetchColumn(),
            $driver === DatabaseDriver::MySql ? [1, '1'] : [0, '0']
        );
    }

    private function environment(string $name): ?string
    {
        $value = getenv($name);

        return $value === false ? null : $value;
    }
}

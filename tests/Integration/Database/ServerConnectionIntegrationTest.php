<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Database;

use Everfrost\Silverweave\Database\ConnectionFactory;
use Everfrost\Silverweave\Database\DatabaseConfig;
use Everfrost\Silverweave\Database\DatabaseDriver;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ServerConnectionIntegrationTest extends TestCase
{
    #[DataProvider('serverDrivers')]
    public function testItConnectsToConfiguredServer(string $prefix, DatabaseDriver $driver): void
    {
        $dsn = $this->environment($prefix . '_DSN');
        if ($dsn === null || $dsn === '') {
            self::markTestSkipped('Database test server is not configured.');
        }

        $config = new DatabaseConfig(
            $dsn,
            $this->environment($prefix . '_USER'),
            $this->environment($prefix . '_PASSWORD')
        );

        self::assertSame($driver, $config->driver());

        $connection = (new ConnectionFactory())->create($config);

        self::assertSame($driver->value, $connection->getAttribute(PDO::ATTR_DRIVER_NAME));

        $statement = $connection->query('SELECT 1 AS value');

        self::assertNotFalse($statement);
        self::assertContains($statement->fetchColumn(), [1, '1']);
    }

    /**
     * @return iterable<string, array{string, DatabaseDriver}>
     */
    public static function serverDrivers(): iterable
    {
        yield 'MySQL' => ['SILVERWEAVE_TEST_MYSQL', DatabaseDriver::MySql];
        yield 'MariaDB' => ['SILVERWEAVE_TEST_MARIADB', DatabaseDriver::MySql];
        yield 'PostgreSQL' => ['SILVERWEAVE_TEST_PGSQL', DatabaseDriver::PostgreSql];
    }

    private function environment(string $name): ?string
    {
        $value = getenv($name);

        return $value === false ? null : $value;
    }
}

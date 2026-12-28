<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Database;

use Everfrost\Silverweave\Database\ConnectionFactory;
use Everfrost\Silverweave\Database\DatabaseConfig;
use Everfrost\Silverweave\Database\DatabaseDriver;
use Everfrost\Silverweave\Database\Exception\DatabaseDriverUnavailableException;
use PDO;
use PHPUnit\Framework\TestCase;

final class ConnectionFactoryTest extends TestCase
{
    public function testItRejectsUnavailableDrivers(): void
    {
        $factory = new ConnectionFactory();

        if (!extension_loaded('pdo')) {
            $this->expectException(DatabaseDriverUnavailableException::class);

            $factory->create(new DatabaseConfig('sqlite::memory:'));

            return;
        }

        $availableDrivers = PDO::getAvailableDrivers();

        foreach (DatabaseDriver::cases() as $driver) {
            if (in_array($driver->value, $availableDrivers, true)) {
                continue;
            }

            $dsn = match ($driver) {
                DatabaseDriver::MySql => 'mysql:host=localhost',
                DatabaseDriver::PostgreSql => 'pgsql:host=localhost',
                DatabaseDriver::Sqlite => 'sqlite::memory:',
            };

            $this->expectException(DatabaseDriverUnavailableException::class);

            $factory->create(new DatabaseConfig($dsn));

            return;
        }

        self::markTestSkipped('All supported PDO drivers are available.');
    }
}

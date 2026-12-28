<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Database;

use Everfrost\Silverweave\Database\Exception\DatabaseConnectionException;
use Everfrost\Silverweave\Database\Exception\DatabaseDriverUnavailableException;
use PDO;
use PDOException;

final class ConnectionFactory implements ConnectionFactoryInterface
{
    public function create(DatabaseConfig $config): PDO
    {
        $driver = $config->driver();

        $this->ensureDriverAvailable($driver);

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_PERSISTENT => false
        ];

        if ($driver === DatabaseDriver::MySql || $driver === DatabaseDriver::PostgreSql) {
            $options[PDO::ATTR_EMULATE_PREPARES] = false;
        }

        try {
            $connection = new PDO(
                $config->dsn(),
                $config->username(),
                $config->password(),
                $options
            );

            if ($driver === DatabaseDriver::Sqlite) {
                $this->configureSqlite($connection);
            }

            return $connection;
        } catch (PDOException $exception) {
            throw new DatabaseConnectionException(
                sprintf('Unable to establish database connection using driver "%s".', $driver->value),
                previous: $exception
            );
        }
    }

    private function ensureDriverAvailable(DatabaseDriver $driver): void
    {
        if (!extension_loaded('pdo')) {
            throw new DatabaseDriverUnavailableException('The PDO extension is not available.');
        }
        if (!in_array($driver->value, PDO::getAvailableDrivers(), true)) {
            throw new DatabaseDriverUnavailableException(sprintf('PDO driver "%s" is not available.', $driver->value));
        }
    }

    private function configureSqlite(PDO $connection): void
    {
        $connection->exec('PRAGMA foreign_keys = ON');

        $statement = $connection->query('PRAGMA foreign_keys');
        if ($statement === false || !in_array($statement->fetchColumn(), [1, '1'], true)) {
            throw new DatabaseConnectionException('Unable to enable SQLite foreign key enforcement');
        }
    }
}

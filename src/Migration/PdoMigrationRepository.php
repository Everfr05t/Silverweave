<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

use Everfrost\Silverweave\Migration\Exception\MigrationStorageException;
use PDO;
use PDOException;

final readonly class PdoMigrationRepository implements MigrationRepositoryInterface
{
    public function __construct(private PDO $connection)
    {
    }

    public function initialize(): void
    {
        try {
            if ($this->connection->inTransaction()) {
                throw new MigrationStorageException('Migration storage cannot be initialized inside an active transaction.');
            }

            $result = $this->connection->exec(
                'CREATE TABLE IF NOT EXISTS schema_migrations (
                    version VARCHAR(191) NOT NULL PRIMARY KEY,
                    executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                )'
            );
            if ($result === false) {
                throw new MigrationStorageException('Unable to initialize migration storage.');
            }
        } catch (PDOException $exception) {
            throw new MigrationStorageException('Unable to initialize migration storage.', previous: $exception);
        }
    }

    /**
     * @return list<string>
     */
    public function appliedVersions(): array
    {
        try {
            $statement = $this->connection->query('SELECT version FROM schema_migrations');
            if ($statement === false) {
                throw new MigrationStorageException('Unable to read applied migrations.');
            }

            $versions = [];
            while (($version = $statement->fetchColumn()) !== false) {
                if (!is_string($version) || !MigrationVersion::isValid($version)) {
                    throw new MigrationStorageException('Migration history contains an invalid version.');
                }

                $versions[] = $version;
            }

            sort($versions, SORT_STRING);

            return $versions;
        } catch (PDOException $exception) {
            throw new MigrationStorageException('Unable to read applied migrations.', previous: $exception);
        }
    }

    public function record(string $version): void
    {
        MigrationVersion::validate($version);

        try {
            $statement = $this->connection->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
            if ($statement === false || !$statement->execute(['version' => $version])) {
                throw new MigrationStorageException(sprintf('Unable to record migration "%s".', $version));
            }
        } catch (PDOException $exception) {
            throw new MigrationStorageException(sprintf('Unable to record migration "%s".', $version), previous: $exception);
        }
    }
}

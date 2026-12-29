<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Migration;

use Everfrost\Silverweave\Database\ConnectionFactory;
use Everfrost\Silverweave\Database\DatabaseConfig;
use Everfrost\Silverweave\Migration\Exception\InvalidMigrationException;
use Everfrost\Silverweave\Migration\Exception\MigrationStorageException;
use Everfrost\Silverweave\Migration\PdoMigrationRepository;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

final class PdoMigrationRepositoryTest extends TestCase
{
    protected function setUp(): void
    {
        if (!extension_loaded('pdo') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('The PDO SQLite driver is not available.');
        }
    }

    public function testItInitializesEmptyMigrationStorage(): void
    {
        $repository = new PdoMigrationRepository($this->createConnection());
        $repository->initialize();

        self::assertSame([], $repository->appliedVersions());
    }

    public function testItRecordsAppliedMigrations(): void
    {
        $repository = new PdoMigrationRepository($this->createConnection());
        $repository->initialize();
        $repository->record('202612290001');

        self::assertSame(['202612290001'], $repository->appliedVersions());
    }

    public function testItReturnsVersionsInAscendingOrder(): void
    {
        $repository = new PdoMigrationRepository($this->createConnection());
        $repository->initialize();
        $repository->record('202612290003');
        $repository->record('202612290001');
        $repository->record('202612290002');

        self::assertSame(
            [
                '202612290001',
                '202612290002',
                '202612290003',
            ],
            $repository->appliedVersions()
        );
    }

    public function testItPreservesLeadingZeros(): void
    {
        $repository = new PdoMigrationRepository($this->createConnection());
        $repository->initialize();
        $repository->record('0001');
        $repository->record('1');

        self::assertSame(['0001', '1'], $repository->appliedVersions());
    }

    public function testItPreservesHistoryDuringInitialization(): void
    {
        $repository = new PdoMigrationRepository($this->createConnection());
        $repository->initialize();
        $repository->record('202612290001');
        $repository->initialize();

        self::assertSame(['202612290001'], $repository->appliedVersions());
    }

    public function testItSupportsExistingMigrationStorage(): void
    {
        $connection = $this->createConnection();
        $connection->exec(
            'CREATE TABLE schema_migrations (
                version VARCHAR(191) PRIMARY KEY,
                executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $connection->exec(
            "INSERT INTO schema_migrations (version)
            VALUES ('202610190001')"
        );

        $repository = new PdoMigrationRepository($connection);
        $repository->initialize();

        self::assertSame(['202610190001'], $repository->appliedVersions());
    }

    public function testItRejectsDuplicateVersions(): void
    {
        $repository = new PdoMigrationRepository($this->createConnection());

        $repository->initialize();
        $repository->record('202612290001');

        try {
            $repository->record('202612290001');

            self::fail('Expected duplicate migration to fail.');
        } catch (MigrationStorageException $exception) {
            self::assertInstanceOf(PDOException::class, $exception->getPrevious());
        }
    }

    public function testItRejectsInvalidVersions(): void
    {
        $repository = new PdoMigrationRepository($this->createConnection());
        $repository->initialize();

        $this->expectException(InvalidMigrationException::class);

        $repository->record('invalid');
    }

    public function testItRejectsInvalidStoredVersions(): void
    {
        $connection = $this->createConnection();

        $repository = new PdoMigrationRepository($connection);
        $repository->initialize();

        $connection->exec(
            "INSERT INTO schema_migrations (version)
            VALUES ('invalid')"
        );

        $this->expectException(MigrationStorageException::class);

        $repository->appliedVersions();
    }

    public function testItRejectsUninitializedStorage(): void
    {
        $repository = new PdoMigrationRepository($this->createConnection());

        $this->expectException(MigrationStorageException::class);

        $repository->appliedVersions();
    }


    public function testItRejectsInitializationInsideTransaction(): void
    {
        $connection = $this->createConnection();

        $repository = new PdoMigrationRepository($connection);

        $connection->beginTransaction();

        try {
            $repository->initialize();

            self::fail('Expected initialization to fail.');
        } catch (MigrationStorageException $exception) {
            self::assertSame('Migration storage cannot be initialized inside an active transaction.', $exception->getMessage());

            self::assertTrue($connection->inTransaction());
        } finally {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
        }
    }


    public function testItSupportsTransactionalRecording(): void
    {
        $connection = $this->createConnection();

        $repository = new PdoMigrationRepository($connection);
        $repository->initialize();

        $connection->beginTransaction();

        $repository->record('202612290001');

        $connection->rollBack();

        self::assertSame([], $repository->appliedVersions());
    }


    private function createConnection(): PDO
    {
        return (new ConnectionFactory())->create(new DatabaseConfig('sqlite::memory:'));
    }
}

<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Migration;

use Everfrost\Silverweave\Database\ConnectionFactory;
use Everfrost\Silverweave\Database\DatabaseConfig;
use Everfrost\Silverweave\Migration\Exception\MigrationExecutionException;
use Everfrost\Silverweave\Migration\Exception\MigrationStorageException;
use Everfrost\Silverweave\Migration\MigrationCatalog;
use Everfrost\Silverweave\Migration\MigrationInterface;
use Everfrost\Silverweave\Migration\MigrationLoader;
use Everfrost\Silverweave\Migration\MigrationRepositoryFactoryInterface;
use Everfrost\Silverweave\Migration\MigrationRepositoryInterface;
use Everfrost\Silverweave\Migration\MigrationRunner;
use Everfrost\Silverweave\Migration\NonTransactionalMigrationInterface;
use Everfrost\Silverweave\Migration\PdoMigrationRepository;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MigrationRunnerIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        if (!extension_loaded('pdo') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('The PDO SQLite driver is not available.');
        }
    }

    public function testItExecutesAndRecordsMigrations(): void
    {
        $connection = $this->createConnection();

        $runner = new MigrationRunner();

        $catalog = $this->loadCatalog();

        self::assertSame(2, $runner->run($connection, $catalog));

        $repository = new PdoMigrationRepository($connection);

        self::assertSame(['202612290001', '202612290002'], $repository->appliedVersions());

        $connection->exec(
            "INSERT INTO projects (id, name, description)
            VALUES (1, 'Silverweave', 'Framework')"
        );

        $statement = $connection->query('SELECT description FROM projects WHERE id = 1');

        self::assertNotFalse($statement);
        self::assertSame('Framework', $statement->fetchColumn());
    }

    public function testItDoesNotExecuteAppliedMigrationsAgain(): void
    {
        $connection = $this->createConnection();

        $runner = new MigrationRunner();

        $catalog = $this->loadCatalog();

        $firstExecution = $runner->run($connection, $catalog);
        $secondExecution = $runner->run($connection, $catalog);

        self::assertSame(2, $firstExecution);
        self::assertSame(0, $secondExecution);
    }

    public function testItRollsBackFailedMigrations(): void
    {
        $connection = $this->createConnection();

        $migration = new class () implements MigrationInterface {
            public function version(): string
            {
                return '001';
            }

            public function up(PDO $connection): void
            {
                $connection->exec(
                    'CREATE TABLE failed_projects (
                        id INTEGER PRIMARY KEY
                    )'
                );

                throw new RuntimeException('Migration failed.');
            }
        };

        try {
            (new MigrationRunner())->run($connection, new MigrationCatalog($migration));

            self::fail('Expected migration execution to fail.');
        } catch (MigrationExecutionException $exception) {
            self::assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious()
            );
        }

        self::assertFalse($this->tableExists($connection, 'failed_projects'));
        self::assertFalse($connection->inTransaction());
        self::assertSame(
            [],
            (new PdoMigrationRepository($connection))->appliedVersions()
        );
    }

    public function testItRollsBackWhenRecordingFails(): void
    {
        $connection = $this->createConnection();

        $catalog = $this->loadCatalog();

        $repository = $this->createMock(MigrationRepositoryInterface::class);
        $repository->method('appliedVersions')->willReturn([]);
        $repository->expects($this->once())->method('record')
            ->with('202612290001')
            ->willThrowException(new MigrationStorageException('Storage failure.'));

        $factory = $this->createStub(MigrationRepositoryFactoryInterface::class);
        $factory->method('create')->willReturn($repository);

        $runner = new MigrationRunner($factory);

        try {
            $runner->run($connection, $catalog);

            self::fail('Expected migration recording to fail.');
        } catch (MigrationExecutionException $exception) {
            self::assertInstanceOf(
                MigrationStorageException::class,
                $exception->getPrevious()
            );
        }

        self::assertFalse($this->tableExists($connection, 'projects'));
    }

    public function testItReportsNonTransactionalFailures(): void
    {
        $connection = $this->createConnection();

        $migration = new class () implements NonTransactionalMigrationInterface {
            public function version(): string
            {
                return '001';
            }

            public function up(PDO $connection): void
            {
                $connection->exec(
                    'CREATE TABLE partial_projects (
                        id INTEGER PRIMARY KEY
                    )'
                );

                throw new RuntimeException('Migration failed.');
            }
        };

        try {
            (new MigrationRunner())->run(
                $connection,
                new MigrationCatalog($migration)
            );

            self::fail('Expected migration execution to fail.');
        } catch (MigrationExecutionException $exception) {
            self::assertSame(
                'Migration "001" failed in non-transactional mode. Database changes may already be persisted.',
                $exception->getMessage()
            );
        }

        self::assertTrue($this->tableExists($connection, 'partial_projects'));
        self::assertSame(
            [],
            (new PdoMigrationRepository($connection))->appliedVersions()
        );
    }

    public function testItRejectsExistingTransactions(): void
    {
        $connection = $this->createConnection();
        $connection->beginTransaction();

        try {
            (new MigrationRunner())->run($connection, new MigrationCatalog());

            self::fail('Expected migration execution to fail.');
        } catch (MigrationExecutionException $exception) {
            self::assertSame(
                'Migrations cannot run inside an active transaction.',
                $exception->getMessage()
            );

            self::assertTrue($connection->inTransaction());
        } finally {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
        }
    }

    private function loadCatalog(): MigrationCatalog
    {
        return (new MigrationLoader())->load(dirname(__DIR__, 2) . '/Fixtures/Migration/Valid');
    }

    private function createConnection(): PDO
    {
        return (new ConnectionFactory())->create(new DatabaseConfig('sqlite::memory:'));
    }

    private function tableExists(PDO $connection, string $table): bool
    {
        $statement = $connection->prepare(
            "SELECT 1 FROM sqlite_master
            WHERE type = 'table' AND name = :name"
        );

        self::assertNotFalse($statement);

        $statement->execute(['name' => $table]);

        return in_array($statement->fetchColumn(), [1, '1'], true);
    }
}

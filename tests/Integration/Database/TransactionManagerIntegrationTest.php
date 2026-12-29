<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Database;

use Everfrost\Silverweave\Database\ConnectionFactory;
use Everfrost\Silverweave\Database\DatabaseConfig;
use Everfrost\Silverweave\Database\Exception\TransactionException;
use Everfrost\Silverweave\Database\Exception\TransactionRollbackException;
use Everfrost\Silverweave\Database\TransactionManager;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TransactionManagerIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        if (!extension_loaded('pdo') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('The PDO SQLite driver is not available.');
        }
    }

    public function testItCommitsSuccessfulOperations(): void
    {
        $connection = $this->createConnection();

        $manager = new TransactionManager();

        $result = $manager->run(
            $connection,
            static function (PDO $pdo): string {
                $pdo->exec(
                    "INSERT INTO projects (name)
                    VALUES ('Silverweave')"
                );

                return 'created';
            }
        );

        self::assertSame('created', $result);
        self::assertFalse($connection->inTransaction());

        $statement = $connection->query('SELECT name FROM projects');

        self::assertNotFalse($statement);
        self::assertSame('Silverweave', $statement->fetchColumn());
    }

    public function testItRollsBackFailedOperations(): void
    {
        $connection = $this->createConnection();

        $manager = new TransactionManager();

        $failure = new RuntimeException('Operation failed.');

        $caught = null;

        try {
            $manager->run(
                $connection,
                static function (PDO $pdo) use ($failure): void {
                    $pdo->exec(
                        "INSERT INTO projects (name)
                        VALUES ('Silverweave')"
                    );

                    throw $failure;
                }
            );
        } catch (RuntimeException $exception) {
            $caught = $exception;
        }

        self::assertSame($failure, $caught);
        self::assertFalse($connection->inTransaction());

        $statement = $connection->query('SELECT COUNT(*) FROM projects');

        self::assertNotFalse($statement);
        self::assertSame(0, $statement->fetchColumn());
    }

    public function testItPreservesExistingTransactions(): void
    {
        $connection = $this->createConnection();
        $connection->beginTransaction();

        try {
            (new TransactionManager())->run(
                $connection,
                static fn (PDO $pdo): int => 1
            );

            self::fail('Expected nested transaction to fail.');
        } catch (TransactionException $exception) {
            self::assertSame('A database transaction is already active.', $exception->getMessage());
            self::assertTrue($connection->inTransaction());
        } finally {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
        }
    }

    public function testItDetectsPrematureCommit(): void
    {
        $connection = $this->createConnection();

        $this->expectException(TransactionRollbackException::class);

        (new TransactionManager())->run(
            $connection,
            static function (PDO $pdo): void {
                $pdo->commit();
            }
        );
    }

    private function createConnection(): PDO
    {
        $connection = (new ConnectionFactory())->create(new DatabaseConfig('sqlite::memory:'));
        $connection->exec(
            'CREATE TABLE projects (
                id INTEGER PRIMARY KEY,
                name VARCHAR(255) NOT NULL
            )'
        );

        return $connection;
    }
}

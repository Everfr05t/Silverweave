<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Database;

use Everfrost\Silverweave\Database\Exception\TransactionException;
use Everfrost\Silverweave\Database\Exception\TransactionRollbackException;
use Everfrost\Silverweave\Database\TransactionManager;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TransactionManagerTest extends TestCase
{
    protected function setUp(): void
    {
        if (!extension_loaded('pdo')) {
            self::markTestSkipped('The PDO extension is not available.');
        }
    }

    public function testItRejectsFailureToBegin(): void
    {
        $connection = $this->createMock(PDO::class);
        $connection->expects(self::once())->method('inTransaction')
            ->willReturn(false);
        $connection->expects(self::once())->method('beginTransaction')
            ->willReturn(false);
        $connection->expects(self::never())->method('commit');
        $connection->expects(self::never())->method('rollBack');

        $this->expectException(TransactionException::class);
        $this->expectExceptionMessageIs('Unable to start the database transaction.');

        (new TransactionManager())->run(
            $connection,
            static fn (PDO $pdo): int => 1
        );
    }

    public function testItRollsBackWhenCommitFails(): void
    {
        $connection = $this->createMock(PDO::class);
        $connection->expects(self::exactly(3))->method('inTransaction')
            ->willReturnOnConsecutiveCalls(false, true, true);
        $connection->expects(self::once())->method('beginTransaction')
            ->willReturn(true);
        $connection->expects(self::once())->method('commit')
            ->willReturn(false);
        $connection->expects(self::once())->method('rollBack')
            ->willReturn(true);

        $this->expectException(TransactionException::class);

        $this->expectExceptionMessageIs('Unable to commit the database transaction.');

        (new TransactionManager())->run(
            $connection,
            static fn (PDO $pdo): int => 1
        );
    }

    public function testItPreservesBothFailuresWhenRollbackFails(): void
    {
        $failure = new RuntimeException('Operation failed.');

        $rollbackFailure = new PDOException('Rollback failed.');

        $connection = $this->createMock(PDO::class);
        $connection->expects(self::exactly(2))->method('inTransaction')
            ->willReturnOnConsecutiveCalls(false, true);
        $connection->expects(self::once())->method('beginTransaction')
            ->willReturn(true);
        $connection->expects(self::never())->method('commit');
        $connection->expects(self::once())->method('rollBack')
            ->willThrowException($rollbackFailure);

        $failures = [];

        try {
            (new TransactionManager())->run(
                $connection,
                static function (PDO $pdo) use ($failure): never {
                    throw $failure;
                }
            );
        } catch (TransactionRollbackException $exception) {
            $failures = [
                $exception->getPrevious(),
                $exception->rollbackFailure()
            ];
        }

        self::assertSame([$failure, $rollbackFailure], $failures);
    }
}

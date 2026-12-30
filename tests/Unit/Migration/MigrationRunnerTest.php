<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Migration;

use Everfrost\Silverweave\Database\TransactionManagerInterface;
use Everfrost\Silverweave\Migration\MigrationCatalog;
use Everfrost\Silverweave\Migration\MigrationInterface;
use Everfrost\Silverweave\Migration\MigrationRepositoryFactoryInterface;
use Everfrost\Silverweave\Migration\MigrationRepositoryInterface;
use Everfrost\Silverweave\Migration\MigrationRunner;
use PDO;
use PHPUnit\Framework\TestCase;

final class MigrationRunnerTest extends TestCase
{
    public function testItRunsMySqlMigrationsWithoutTransactions(): void
    {
        $connection = $this->createStub(PDO::class);
        $connection->method('inTransaction')->willReturn(false);
        $connection->method('getAttribute')
            ->willReturnMap([
                [PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION],
                [PDO::ATTR_DRIVER_NAME, 'mysql'],
            ]);

        $migration = $this->createMock(MigrationInterface::class);
        $migration->method('version')
            ->willReturn('001');
        $migration->expects($this->once())->method('up')
            ->with($connection);

        $repository = $this->createMock(MigrationRepositoryInterface::class);
        $repository->expects($this->once())->method('initialize');
        $repository->method('appliedVersions')
            ->willReturn([]);
        $repository->expects($this->once())->method('record')
            ->with('001');

        $factory = $this->createMock(MigrationRepositoryFactoryInterface::class);
        $factory->expects($this->once())->method('create')
            ->with($connection)
            ->willReturn($repository);

        $transactions = $this->createMock(TransactionManagerInterface::class);
        $transactions->expects($this->never())->method('run');

        $runner = new MigrationRunner($factory, $transactions);

        self::assertSame(
            1,
            $runner->run($connection, new MigrationCatalog($migration))
        );
    }
}

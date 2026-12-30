<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

use Everfrost\Silverweave\Database\DatabaseDriver;
use Everfrost\Silverweave\Database\Exception\TransactionException;
use Everfrost\Silverweave\Database\Exception\TransactionRollbackException;
use Everfrost\Silverweave\Database\TransactionManager;
use Everfrost\Silverweave\Database\TransactionManagerInterface;
use Everfrost\Silverweave\Migration\Exception\MigrationExecutionException;
use PDO;
use Throwable;

final readonly class MigrationRunner
{
    public function __construct(
        private MigrationRepositoryFactoryInterface $repositories = new PdoMigrationRepositoryFactory(),
        private TransactionManagerInterface $transactions = new TransactionManager(),
        private MigrationPlanner $planner = new MigrationPlanner()
    ) {
    }

    public function run(PDO $connection, MigrationCatalog $catalog): int
    {
        if ($connection->inTransaction()) {
            throw new MigrationExecutionException('Migrations cannot run inside an active transaction.');
        }

        if ($connection->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION) {
            throw new MigrationExecutionException('Migrations connections must use PDO exception mode.');
        }

        $supportsTransactions = $this->supportsTransactions($connection);

        $repository = $this->repositories->create($connection);
        $repository->initialize();

        $plan = $this->planner->plan($catalog, $repository->appliedVersions());

        $executed = 0;

        foreach ($plan->pending() as $definition) {
            $transactional = $supportsTransactions && !($definition->migration() instanceof NonTransactionalMigrationInterface);

            $this->execute($connection, $repository, $definition, $transactional);

            ++$executed;
        }

        return $executed;
    }

    private function supportsTransactions(PDO $connection): bool
    {
        return match ($connection->getAttribute(PDO::ATTR_DRIVER_NAME)) {
            DatabaseDriver::MySql->value => false,
            DatabaseDriver::PostgreSql->value,
            DatabaseDriver::Sqlite->value => true,
            default => throw new MigrationExecutionException('The database driver is not supported by the migration runner.')
        };
    }

    private function execute(
        PDO $connection,
        MigrationRepositoryInterface $repository,
        MigrationDefinition $definition,
        bool $transactional
    ): void {
        try {
            if ($transactional) {
                $this->transactions->run(
                    $connection,
                    static function (PDO $pdo) use ($repository, $definition): void {
                        $definition->migration()->up($pdo);

                        if (!$pdo->inTransaction()) {
                            throw new MigrationExecutionException('The migration ended its transaction prematurely.');
                        }

                        $repository->record($definition->version());
                    }
                );

                return;
            }

            $this->executeNonTransactional($connection, $repository, $definition);
        } catch (Throwable $exception) {
            $message = $transactional
                ? sprintf('Migration "%s" failed in transactional mode.', $definition->version())
                : sprintf('Migration "%s" failed in non-transactional mode. Database changes may already be persisted.', $definition->version());

            throw new MigrationExecutionException($message, previous: $exception);
        }
    }

    private function executeNonTransactional(
        PDO $connection,
        MigrationRepositoryInterface $repository,
        MigrationDefinition $definition
    ): void {
        try {
            $definition->migration()->up($connection);

            if ($connection->inTransaction()) {
                throw new MigrationExecutionException('A non-transactional migration left an active transaction.');
            }

            $repository->record($definition->version());
        } catch (Throwable $failure) {
            try {
                if ($connection->inTransaction() && !$connection->rollBack()) {
                    throw new TransactionException('Unable to roll back the unexpected migration transaction.');
                }
            } catch (Throwable $rollbackfailure) {
                throw new TransactionRollbackException($failure, $rollbackfailure);
            }

            throw $failure;
        }
    }
}

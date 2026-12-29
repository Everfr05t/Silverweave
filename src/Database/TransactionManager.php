<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Database;

use Closure;
use Everfrost\Silverweave\Database\Exception\TransactionException;
use Everfrost\Silverweave\Database\Exception\TransactionRollbackException;
use PDO;
use PDOException;
use Throwable;

final class TransactionManager implements TransactionManagerInterface
{
    /**
     * @template TResult
     *
     * @param Closure(PDO): TResult $operation
     *
     * @return TResult
     */
    public function run(PDO $connection, Closure $operation): mixed
    {
        $this->begin($connection);

        try {
            $result = $operation($connection);

            $this->commit($connection);

            return $result;
        } catch (Throwable $exception) {
            $this->rollbackAfterFailure($connection, $exception);

            throw $exception;
        }
    }

    private function begin(PDO $connection): void
    {
        try {
            if ($connection->inTransaction()) {
                throw new TransactionException('A database transaction is already active.');
            }
            if (!$connection->beginTransaction()) {
                throw new TransactionException('Unable to start the database transaction.');
            }
        } catch (PDOException $exception) {
            throw new TransactionException('Unable to start the database transaction.', previous: $exception);
        }
    }

    private function commit(PDO $connection): void
    {
        try {
            if (!$connection->inTransaction()) {
                throw new TransactionException('The database transaction ended before commit.');
            }
            if (!$connection->commit()) {
                throw new TransactionException('Unable to commit the database transaction.');
            }
        } catch (PDOException $exception) {
            throw new TransactionException('Unable to commit the database transaction.', previous: $exception);
        }
    }

    private function rollbackAfterFailure(PDO $connection, Throwable $failure): void
    {
        try {
            if (!$connection->inTransaction()) {
                throw new TransactionException('The database transaction is no longer active.');
            }
            if (!$connection->rollBack()) {
                throw new TransactionException('Unable to roll back the database transaction.');
            }
        } catch (Throwable $rollbackFailure) {
            throw new TransactionRollbackException($failure, $rollbackFailure);
        }
    }
}

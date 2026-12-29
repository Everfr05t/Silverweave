<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Database\Exception;

use Throwable;

final class TransactionRollbackException extends TransactionException
{
    public function __construct(Throwable $failure, private readonly Throwable $rollbackFailure)
    {
        parent::__construct('Unable to confirm rollback of the database transaction.', previous: $failure);
    }

    public function rollbackFailure(): Throwable
    {
        return $this->rollbackFailure;
    }
}

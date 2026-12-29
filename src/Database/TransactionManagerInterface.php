<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Database;

use Closure;
use PDO;

interface TransactionManagerInterface
{
    /**
     * @template TResult
     *
     * @param Closure(PDO): TResult $operation
     *
     * @return TResult
     */
    public function run(PDO $connection, Closure $operation): mixed;
}

<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Fixtures\Database;

use Everfrost\Silverweave\Database\TransactionManagerInterface;
use PDO;

final readonly class DatabaseConsumer
{
    public function __construct(public PDO $connection, public TransactionManagerInterface $transactions)
    {
    }
}

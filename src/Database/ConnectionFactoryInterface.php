<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Database;

use PDO;

interface ConnectionFactoryInterface
{
    public function create(DatabaseConfig $config): PDO;
}

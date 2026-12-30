<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

use PDO;

interface MigrationRepositoryFactoryInterface
{
    public function create(PDO $connection): MigrationRepositoryInterface;
}

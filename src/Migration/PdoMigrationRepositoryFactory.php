<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

use PDO;

final class PdoMigrationRepositoryFactory implements MigrationRepositoryFactoryInterface
{
    public function create(PDO $connection): MigrationRepositoryInterface
    {
        return new PdoMigrationRepository($connection);
    }
}

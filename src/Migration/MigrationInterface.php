<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

use PDO;

interface MigrationInterface
{
    public function version(): string;
    public function up(PDO $connection): void;
}

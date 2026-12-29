<?php

declare(strict_types=1);

use Everfrost\Silverweave\Migration\MigrationInterface;

return new class () implements MigrationInterface {
    public function version(): string
    {
        return '202612290002';
    }

    public function up(PDO $connection): void
    {
        $connection->exec(
            'ALTER TABLE projects
            ADD COLUMN description TEXT
        '
        );
    }
};

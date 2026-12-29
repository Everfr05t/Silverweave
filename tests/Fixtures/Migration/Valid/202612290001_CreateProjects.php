<?php

declare(strict_types=1);

use Everfrost\Silverweave\Migration\MigrationInterface;

return new class () implements MigrationInterface {
    public function version(): string
    {
        return '202612290001';
    }

    public function up(PDO $connection): void
    {
        $connection->exec(
            'CREATE TABLE projects (
                id INTEGER PRIMARY KEY,
                name VARCHAR(255) NOT NULL
            )
        '
        );
    }
};

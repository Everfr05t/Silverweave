<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

use Everfrost\Silverweave\Migration\Exception\InvalidMigrationException;

final readonly class MigrationDefinition
{
    private string $version;

    public function __construct(private MigrationInterface $migration)
    {
        $version = $migration->version();
        if (preg_match('/\A[0-9]{1,191}\z/', $version) !== 1) {
            throw new InvalidMigrationException('Migration version must contain between 1 and 191 digits.');
        }

        $this->version = $version;
    }

    public function version(): string
    {
        return $this->version;
    }

    public function migration(): MigrationInterface
    {
        return $this->migration;
    }
}

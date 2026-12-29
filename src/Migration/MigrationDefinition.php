<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

final readonly class MigrationDefinition
{
    private string $version;

    public function __construct(private MigrationInterface $migration)
    {
        $version = $migration->version();

        MigrationVersion::validate($version);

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

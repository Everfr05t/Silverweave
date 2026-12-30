<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

use Everfrost\Silverweave\Migration\Exception\InvalidMigrationConfigException;

final readonly class MigrationConfig
{
    public function __construct(private string $directory, private ?string $connection = null)
    {
        if ($directory === '' || trim($directory) !== $directory || str_contains($directory, "\0")) {
            throw new InvalidMigrationConfigException('Invalid migration directory path.');
        }
        if ($connection !== null && preg_match('/\A[A-Za-z_][A-Za-z0-9_-]*\z/', $connection) !== 1) {
            throw new InvalidMigrationConfigException('Invalid migration connection name.');
        }
    }

    public function directory(): string
    {
        return $this->directory;
    }

    public function connection(): ?string
    {
        return $this->connection;
    }
}

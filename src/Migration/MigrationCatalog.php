<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

use Everfrost\Silverweave\Migration\Exception\DuplicateMigrationVersionException;
use Everfrost\Silverweave\Migration\Exception\MigrationNotFoundException;

final readonly class MigrationCatalog
{
    /**
     * @var array<string, MigrationDefinition>
     */
    private array $definitions;

    public function __construct(MigrationInterface ...$migrations)
    {
        $definitions = [];

        foreach ($migrations as $migration) {
            $definition = new MigrationDefinition($migration);

            $key = ':' . $definition->version();

            if (isset($definitions[$key])) {
                throw new DuplicateMigrationVersionException(sprintf('Duplicate migration version "%s".', $definition->version()));
            }

            $definitions[$key] = $definition;
        }

        ksort($definitions, SORT_STRING);

        $this->definitions = $definitions;
    }

    public function has(string $version): bool
    {
        return isset($this->definitions[':' . $version]);
    }

    public function get(string $version): MigrationDefinition
    {
        return $this->definitions[':' . $version]
            ?? throw new MigrationNotFoundException(sprintf('Migration version "%s" was not found.', $version));
    }

    /**
     * @return list<MigrationDefinition>
     */
    public function all(): array
    {
        return array_values($this->definitions);
    }

    /**
     * @return list<string>
     */
    public function versions(): array
    {
        return array_map(
            static fn (MigrationDefinition $definition): string => $definition->version(),
            $this->all()
        );
    }

    public function isEmpty(): bool
    {
        return $this->definitions === [];
    }
}

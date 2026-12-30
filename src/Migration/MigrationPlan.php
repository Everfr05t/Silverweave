<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

final readonly class MigrationPlan
{
    /**
     * @param list<MigrationDefinition> $pending
     */
    public function __construct(private array $pending)
    {
    }

    /**
     * @return list<MigrationDefinition>
     */
    public function pending(): array
    {
        return $this->pending;
    }

    /**
     * @return list<string>
     */
    public function versions(): array
    {
        return array_map(static fn (MigrationDefinition $definition): string => $definition->version(), $this->pending);
    }

    public function count(): int
    {
        return count($this->pending);
    }

    public function isEmpty(): bool
    {
        return $this->pending === [];
    }
}

<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

interface MigrationRepositoryInterface
{
    public function initialize(): void;

    /**
     * @return list<string>
     */
    public function appliedVersions(): array;
    public function record(string $version): void;
}

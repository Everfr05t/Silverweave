<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Database;

use PDO;

interface ConnectionManagerInterface
{
    public function get(?string $name = null): PDO;
    public function has(string $name): bool;

    public function defaultName(): string;

    /**
     * @return list<string>
     */
    public function names(): array;

    public function isResolved(?string $name = null): bool;
}

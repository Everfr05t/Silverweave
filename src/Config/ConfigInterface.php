<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config;

interface ConfigInterface
{
    public function has(string $key): bool;

    public function get(string $key, mixed $default = null): mixed;

    /**
     * @return array<string, mixed>
     */
    public function all(): array;
}

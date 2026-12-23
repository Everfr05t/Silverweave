<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config\Environment;

interface EnvironmentInterface
{
    public function has(string $name): bool;

    public function get(string $name, ?string $default = null): ?string;
    public function getString(string $name, ?string $default = null): string;
    public function getInt(string $name, ?int $default = null): int;
    public function getFloat(string $name, ?float $default = null): float;
    public function getBool(string $name, ?bool $default = null): bool;
}

<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config;

interface ConfigInterface
{
    public function has(string $key): bool;

    public function get(string $key, mixed $default = null): mixed;
    public function getString(string $key, ?string $default = null): string;
    public function getInt(string $key, ?int $default = null): int;
    public function getFloat(string $key, ?float $default = null): float;
    public function getBool(string $key, ?bool $default = null): bool;

    /**
     * @param array<array-key, mixed>|null $default
     * @return array<array-key, mixed>
     */
    public function getArray(string $key, ?array $default = null): array;

    /**
     * @return array<string, mixed>
     */
    public function all(): array;
}

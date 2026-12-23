<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config;

use Everfrost\Silverweave\Config\Exception\ConfigKeyNotFoundException;
use Everfrost\Silverweave\Config\Exception\InvalidConfigKeyException;
use Everfrost\Silverweave\Config\Exception\InvalidConfigTypeException;

final readonly class Config implements ConfigInterface
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(private array $values = [])
    {
        ConfigValues::validate($values);
    }

    public function has(string $key): bool
    {
        $segments = $this->parseKey($key);
        $current = $this->values;

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return false;
            }

            $current = $current[$segment];
        }

        return true;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $segments = $this->parseKey($key);
        $current = $this->values;

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }

            $current = $current[$segment];
        }

        return $current;

    }

    public function getString(string $key, ?string $default = null): string
    {
        $value = $this->resolveValue($key, $default);

        if (!is_string($value)) {
            throw $this->invalidType($key, 'string', $value);
        }

        return $value;
    }

    public function getInt(string $key, ?int $default = null): int
    {
        $value = $this->resolveValue($key, $default);

        if (!is_int($value)) {
            throw $this->invalidType($key, 'int', $value);
        }

        return $value;
    }

    public function getFloat(string $key, ?float $default = null): float
    {
        $value = $this->resolveValue($key, $default);

        if (!is_float($value)) {
            throw $this->invalidType($key, 'float', $value);
        }

        return $value;
    }

    public function getBool(string $key, ?bool $default = null): bool
    {
        $value = $this->resolveValue($key, $default);

        if (!is_bool($value)) {
            throw $this->invalidType($key, 'bool', $value);
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed>|null $default
     * @return array<array-key, mixed>
     */
    public function getArray(string $key, ?array $default = null): array
    {
        $value = $this->resolveValue($key, $default);

        if (!is_array($value)) {
            throw $this->invalidType($key, 'array', $value);
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->values;
    }

    /**
     * @return list<string>
     */
    private function parseKey(string $key): array
    {
        $segments = explode(".", $key);

        foreach ($segments as $segment) {
            if ($segment === '' || trim($segment) !== $segment) {
                throw new InvalidConfigKeyException(sprintf('Invalid configuration key "%s".', $key));
            }
        }

        return $segments;
    }

    private function resolveValue(string $key, mixed $default): mixed
    {
        if ($this->has($key)) {
            return $this->get($key);
        }

        if ($default !== null) {
            return $default;
        }

        throw new ConfigKeyNotFoundException(sprintf('Configuration key "%s" was not found.', $key));
    }

    private function invalidType(string $key, string $expected, mixed $value): InvalidConfigTypeException
    {
        return new InvalidConfigTypeException(sprintf('Configuration key "%s" must be of type %s, %s given', $key, $expected, get_debug_type($value)));
    }
}

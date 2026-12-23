<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config;

use Everfrost\Silverweave\Config\Exception\InvalidConfigKeyException;

final readonly class Config implements ConfigInterface
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(private array $values = [])
    {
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
}

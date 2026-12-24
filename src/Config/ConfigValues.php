<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config;

use Everfrost\Silverweave\Config\Exception\InvalidConfigKeyException;
use Everfrost\Silverweave\Config\Exception\InvalidConfigValueException;
use ReflectionReference;

/**
 * @internal
 */
final class ConfigValues
{
    /**
     * @param array<array-key, mixed> $values
     */
    public static function validate(array $values): void
    {
        self::validateArray($values, true);
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function validateArray(array $values, bool $root): void
    {
        foreach ($values as $key => $value) {
            if ($root && !is_string($key)) {
                throw new InvalidConfigKeyException('Root configuration keys must be strings.');
            }

            if (is_string($key) && ($key === '' || trim($key) !== $key || str_contains($key, '.'))) {
                throw new InvalidConfigKeyException('Invalid configuration key segment.');
            }

            if (ReflectionReference::fromArrayElement($values, $key) !== null) {
                throw new InvalidConfigValueException('Configuration values cannot contain references.');
            }

            if (is_array($value)) {
                self::validateArray($value, false);
                continue;
            }

            if ($value !== null && !is_scalar($value)) {
                throw new InvalidConfigValueException(sprintf('Unsupported configuration value type "%s".', get_debug_type($value)));
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config\Environment;

use Everfrost\Silverweave\Config\Exception\EnvironmentVariableNotFoundException;
use Everfrost\Silverweave\Config\Exception\InvalidEnvironmentValueException;
use InvalidArgumentException;

final readonly class Environment implements EnvironmentInterface
{
    /**
     * @var array<string, string> $variables
     */
    private array $variables;

    /**
     * @param array<string, string> $variables
     */
    public function __construct(array $variables = [])
    {
        $snapshot = [];

        foreach ($variables as $name => $value) {
            $snapshot[$name] = $value;
        }

        $this->variables = $snapshot;
    }

    /**
     * @param array<array-key, mixed> $values
     */
    public static function fromArray(array $values): self
    {
        $variables = [];

        foreach ($values as $name => $value) {
            if (is_string($name) && is_string($value)) {
                $variables[$name] = $value;
            }
        }

        return new self($variables);
    }

    public static function fromGlobals(): self
    {
        return self::fromArray(array_replace(getenv(), $_ENV));
    }

    public function has(string $name): bool
    {
        $this->validateName($name);

        return array_key_exists($name, $this->variables);
    }

    public function get(string $name, ?string $default = null): ?string
    {
        $this->validateName($name);

        return $this->variables[$name] ?? $default;
    }

    public function getString(string $name, ?string $default = null): string
    {
        return $this->get($name) ?? $default ?? throw $this->missingVariable($name);
    }

    public function getInt(string $name, ?int $default = null): int
    {
        $value = $this->get($name);
        if ($value === null) {
            return $default ?? throw $this->missingVariable($name);
        }

        $result = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($result)) {
            throw $this->invalidValue($name, 'int');
        }

        return $result;
    }

    public function getFloat(string $name, ?float $default = null): float
    {
        $value = $this->get($name);
        if ($value === null) {
            return $default ?? throw $this->missingVariable($name);
        }

        $result = filter_var($value, FILTER_VALIDATE_FLOAT);
        if (!is_float($result)) {
            throw $this->invalidValue($name, 'float');
        }

        return $result;
    }

    public function getBool(string $name, ?bool $default = null): bool
    {
        $value = $this->get($name);
        if ($value === null) {
            return $default ?? throw $this->missingVariable($name);
        }

        return match (strtolower($value)) {
            'true', '1', 'yes', 'on' => true,
            'false', '0', 'no', 'off' => false,
            default => throw $this->invalidValue($name, 'bool'),
        };
    }

    private function validateName(string $name): void
    {
        if (preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $name) !== 1) {
            throw new InvalidArgumentException('Invalid environment variable name.');
        }
    }

    private function missingVariable(string $name): EnvironmentVariableNotFoundException
    {
        return new EnvironmentVariableNotFoundException(sprintf('Environment variable "%s" was not found.', $name));
    }

    private function invalidValue(string $name, string $expected): InvalidEnvironmentValueException
    {
        return new InvalidEnvironmentValueException(sprintf('Environment variable "%s" must represent a valid %s.', $name, $expected));
    }
}

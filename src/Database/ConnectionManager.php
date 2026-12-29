<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Database;

use Everfrost\Silverweave\Database\Exception\ConnectionNotFoundException;
use Everfrost\Silverweave\Database\Exception\InvalidDatabaseConfigException;
use PDO;

final class ConnectionManager implements ConnectionManagerInterface
{
    /**
     * @var array<string, DatabaseConfig>
     */
    private readonly array $configurations;

    /**
     * @var array<string, PDO>
     */
    private array $connections = [];

    /**
     * @param array<array-key, mixed> $configurations
     */
    public function __construct(
        array $configurations,
        private readonly string $defaultName = 'default',
        private readonly ConnectionFactoryInterface $factory = new ConnectionFactory()
    ) {
        $validated = [];

        foreach ($configurations as $name => $configuration) {
            if (!is_string($name) || preg_match('/\A[A-Za-z_][A-Za-z0-9_-]*\z/', $name) !== 1) {
                throw new InvalidDatabaseConfigException('Invalid database connection name.');
            }
            if (!$configuration instanceof DatabaseConfig) {
                throw new InvalidDatabaseConfigException(sprintf('Database connection "%s" must define a valid configuration.', $name));
            }

            $validated[$name] = $configuration;
        }

        if (!isset($validated[$this->defaultName])) {
            throw new InvalidDatabaseConfigException('The default database connection must be configured.');
        }

        $this->configurations = $validated;
    }

    public function get(?string $name = null): PDO
    {
        $name ??= $this->defaultName;

        $configuration = $this->configurations[$name]
            ?? throw new ConnectionNotFoundException(sprintf('Database connection "%s" is not configured.', $name));

        return $this->connections[$name] ??= $this->factory->create($configuration);
    }

    public function has(string $name): bool
    {
        return isset($this->configurations[$name]);
    }

    public function defaultName(): string
    {
        return $this->defaultName;
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->configurations);
    }

    public function isResolved(?string $name = null): bool
    {
        return isset($this->connections[$name ?? $this->defaultName]);
    }
}

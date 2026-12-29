<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Integration\Database;

use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Database\DatabaseConfig;
use Everfrost\Silverweave\Database\Exception\InvalidDatabaseConfigException;
use SensitiveParameter;

final class DatabaseConfigResolver
{
    /**
     * @return array<string, DatabaseConfig>
     */
    public function resolve(#[SensitiveParameter] ConfigInterface $config): array
    {
        $connections = $config->getArray('database.connections');

        $configurations = [];

        foreach ($connections as $name => $values) {
            if (!is_string($name) || preg_match('/\A[A-Za-z_][A-Za-z0-9_-]*\z/', $name) !== 1) {
                throw new InvalidDatabaseConfigException('Invalid database connection name.');
            }
            if (!is_array($values)) {
                throw new InvalidDatabaseConfigException(sprintf('Database connection "%s" must define an array.', $name));
            }

            $configurations[$name] = $this->resolveConnection($name, $values);
        }

        return $configurations;
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private function resolveConnection(string $name, #[SensitiveParameter] array $values): DatabaseConfig
    {
        $dsn = $this->readString($values, 'dsn', $name);
        $username = $this->readString($values, 'username', $name);
        $password = $this->readString($values, 'password', $name);
        $passwordFile = $this->readString($values, 'password_file', $name);

        if ($dsn === null) {
            throw new InvalidDatabaseConfigException(sprintf('Database connection "%s" must define a DSN.', $name));
        }
        if ($password !== null && $passwordFile !== null) {
            throw new InvalidDatabaseConfigException(sprintf('Database connection "%s" cannot define both password and password_file', $name));
        }
        if ($passwordFile !== null) {
            $password = $this->readPasswordFile($passwordFile);
        }

        return new DatabaseConfig($dsn, $username, $password);
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private function readString(#[SensitiveParameter] array $values, string $field, string $name): ?string
    {
        $value = $values[$field] ?? null;
        if ($value !== null && !is_string($value)) {
            throw new InvalidDatabaseConfigException(sprintf('Field "%s" of database connection "%s" must be a string or null.', $field, $name));
        }

        return $value;
    }

    private function readPasswordFile(#[SensitiveParameter] string $path): string
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidDatabaseConfigException('Database password file is not readable.');
        }

        $contents = @file_get_contents($path);
        if ($contents === false) {
            throw new InvalidDatabaseConfigException('Unable to read database password file.');
        }

        $password = rtrim($contents, "\r\n");
        if ($password === '') {
            throw new InvalidDatabaseConfigException('Database password file is empty.');
        }

        return $password;
    }
}

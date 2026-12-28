<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Database;

use Everfrost\Silverweave\Database\Exception\InvalidDatabaseConfigException;
use Everfrost\Silverweave\Database\Exception\UnsupportedDatabaseDriverException;
use SensitiveParameter;

final readonly class DatabaseConfig
{
    private DatabaseDriver $driver;

    public function __construct(
        #[SensitiveParameter]
        private string $dsn,
        #[SensitiveParameter]
        private ?string $username = null,
        #[SensitiveParameter]
        private ?string $password = null
    ) {
        $this->driver = self::resolveDriver($dsn);
    }

    public function driver(): DatabaseDriver
    {
        return $this->driver;
    }

    public function dsn(): string
    {
        return $this->dsn;
    }

    public function username(): ?string
    {
        return $this->username;
    }

    public function password(): ?string
    {
        return $this->password;
    }

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return [
            'driver' => $this->driver->value,
            'dsn' => '[redacted]',
            'username' => '[redacted]',
            'password' => '[redacted]'
        ];
    }

    private static function resolveDriver(#[SensitiveParameter] string $dsn): DatabaseDriver
    {
        if ($dsn === '' || trim($dsn) !== $dsn || preg_match('/[\x00-\x1F\x7F]/', $dsn) === 1) {
            throw new InvalidDatabaseConfigException('Invalid database DSN.');
        }

        $separator = strpos($dsn, ':');
        if ($separator === false || $separator === 0 || $separator === strlen($dsn) - 1) {
            throw new InvalidDatabaseConfigException('Database DSN must contain a driver and connection parameters.');
        }

        $driverName = substr($dsn, 0, $separator);

        return DatabaseDriver::tryFrom($driverName)
            ?? throw new UnsupportedDatabaseDriverException('Unsupported database driver.');
    }
}

<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Database;

use Everfrost\Silverweave\Database\DatabaseConfig;
use Everfrost\Silverweave\Database\DatabaseDriver;
use Everfrost\Silverweave\Database\Exception\InvalidDatabaseConfigException;
use Everfrost\Silverweave\Database\Exception\UnsupportedDatabaseDriverException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DatabaseConfigTest extends TestCase
{
    #[DataProvider('supportedDsns')]
    public function testItIdentifiesSupportedDrivers(string $dsn, DatabaseDriver $driver): void
    {
        $config = new DatabaseConfig($dsn);

        self::assertSame($driver, $config->driver());
        self::assertSame($dsn, $config->dsn());
    }


    /**
     * @return iterable<string, array{string, DatabaseDriver}>
     */
    public static function supportedDsns(): iterable
    {
        yield 'MySQL' => ['mysql:host=localhost;dbname=application;charset=utf8mb4', DatabaseDriver::MySql];
        yield 'MariaDB' => ['mysql:host=localhost;port=3306;dbname=application', DatabaseDriver::MySql];
        yield 'PostgreSQL' => ['pgsql:host=localhost;port=5432;dbname=application', DatabaseDriver::PostgreSql];
        yield 'SQLite in memory' => ['sqlite::memory:', DatabaseDriver::Sqlite];
        yield 'SQLite file' => ['sqlite:/var/data/application.sqlite', DatabaseDriver::Sqlite];
        yield 'SQLite Windows file' => ['sqlite:C:/Projects/application.sqlite', DatabaseDriver::Sqlite];
    }


    public function testItPreservesCredentials(): void
    {
        $config = new DatabaseConfig(
            'pgsql:host=localhost;dbname=application',
            'application',
            'example password'
        );

        self::assertSame('application', $config->username());
        self::assertSame('example password', $config->password());
    }


    public function testItAllowsMissingCredentials(): void
    {
        $config = new DatabaseConfig('sqlite::memory:');

        self::assertNull($config->username());
        self::assertNull($config->password());
    }


    public function testItPreservesEmptyCredentials(): void
    {
        $config = new DatabaseConfig(
            'mysql:host=localhost;dbname=application',
            '',
            ''
        );

        self::assertSame('', $config->username());
        self::assertSame('', $config->password());
    }


    public function testItRedactsSensitiveDebugInformation(): void
    {
        $config = new DatabaseConfig(
            'pgsql:host=localhost;dbname=application',
            'application',
            'secret'
        );

        self::assertSame(
            [
                'driver' => 'pgsql',
                'dsn' => '[redacted]',
                'username' => '[redacted]',
                'password' => '[redacted]',
            ],
            $config->__debugInfo()
        );
    }


    #[DataProvider('invalidDsns')]
    public function testItRejectsInvalidDsns(string $dsn): void
    {
        $this->expectException(InvalidDatabaseConfigException::class);

        new DatabaseConfig($dsn);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidDsns(): iterable
    {
        yield 'empty DSN' => [''];
        yield 'whitespace' => ['   '];
        yield 'missing separator' => ['mysql'];
        yield 'missing driver' => [':localhost'];
        yield 'missing parameters' => ['mysql:'];
        yield 'leading space' => [' mysql:host=localhost'];
        yield 'trailing space' => ['mysql:host=localhost '];
        yield 'null byte' => ["mysql:host=local\0host"];
        yield 'new line' => ["mysql:host=local\nhost"];
    }

    #[DataProvider('unsupportedDsns')]
    public function testItRejectsUnsupportedDrivers(string $dsn): void
    {
        $this->expectException(UnsupportedDatabaseDriverException::class);

        new DatabaseConfig($dsn);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unsupportedDsns(): iterable
    {
        yield 'Oracle' => ['oci:dbname=application'];
        yield 'ODBC' => ['odbc:application'];
        yield 'SQL Server' => ['sqlsrv:server=localhost'];
        yield 'unknown driver' => ['unknown:application'];
    }
}

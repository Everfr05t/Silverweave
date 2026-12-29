<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Integration\Database;

use Everfrost\Silverweave\Config\Config;
use Everfrost\Silverweave\Database\DatabaseDriver;
use Everfrost\Silverweave\Database\Exception\InvalidDatabaseConfigException;
use Everfrost\Silverweave\Integration\Database\DatabaseConfigResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DatabaseConfigResolverTest extends TestCase
{
    public function testItResolvesDatabaseConfigurations(): void
    {
        $config = new Config([
            'database' => [
                'connections' => [
                    'primary' => [
                        'dsn' => 'pgsql:host=localhost;dbname=application',
                        'username' => 'application',
                        'password' => 'secret',
                    ],
                    'local' => [
                        'dsn' => 'sqlite::memory:',
                    ],
                ],
            ],
        ]);

        $connections = (new DatabaseConfigResolver())->resolve($config);

        self::assertCount(2, $connections);
        self::assertSame(DatabaseDriver::PostgreSql, $connections['primary']->driver());
        self::assertSame('application', $connections['primary']->username());
        self::assertSame('secret', $connections['primary']->password());
        self::assertSame(DatabaseDriver::Sqlite, $connections['local']->driver());
        self::assertNull($connections['local']->password());
    }


    public function testItReadsPasswordFiles(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'silverweave-secret-');
        if ($path === false) {
            throw new RuntimeException('Unable to create temporary password file.');
        }

        try {
            if (file_put_contents($path, "secret password\r\n") === false) {
                throw new RuntimeException('Unable to write temporary password file.');
            }

            $config = new Config([
                'database' => [
                    'connections' => [
                        'default' => [
                            'dsn' => 'mysql:host=localhost',
                            'password_file' => $path,
                        ],
                    ],
                ],
            ]);

            $connections = (new DatabaseConfigResolver())->resolve($config);

            self::assertSame('secret password', $connections['default']->password());
        } finally {
            unlink($path);
        }
    }

    public function testItRejectsUnreadablePasswordFiles(): void
    {
        $config = new Config([
            'database' => [
                'connections' => [
                    'default' => [
                        'dsn' => 'mysql:host=localhost',
                        'password_file' => sys_get_temp_dir()
                            . '/silverweave-missing-'
                            . bin2hex(random_bytes(8)),
                    ],
                ],
            ],
        ]);

        $this->expectException(InvalidDatabaseConfigException::class);

        (new DatabaseConfigResolver())->resolve($config);
    }


    /**
     * @param array<array-key, mixed> $connection
     */
    #[DataProvider('invalidConfigurations')]
    public function testItRejectsInvalidConfigurations(array $connection): void
    {
        $config = new Config([
            'database' => [
                'connections' => $connection,
            ],
        ]);

        $this->expectException(InvalidDatabaseConfigException::class);

        (new DatabaseConfigResolver())->resolve($config);
    }

    /**
     * @return iterable<string, array{
     *     array<array-key, mixed>
     * }>
     */
    public static function invalidConfigurations(): iterable
    {
        yield 'invalid connection name' => [
            [
                'invalid name' => [
                    'dsn' => 'sqlite::memory:',
                ],
            ],
        ];
        yield 'numeric connection name' => [
            [
                10 => [
                    'dsn' => 'sqlite::memory:',
                ],
            ],
        ];
        yield 'invalid connection structure' => [
            [
                'default' => 'sqlite::memory:',
            ],
        ];
        yield 'missing DSN' => [
            [
                'default' => [],
            ],
        ];
        yield 'invalid DSN type' => [
            [
                'default' => [
                    'dsn' => 123,
                ],
            ],
        ];
        yield 'invalid username type' => [
            [
                'default' => [
                    'dsn' => 'sqlite::memory:',
                    'username' => 123,
                ],
            ],
        ];
        yield 'invalid password type' => [
            [
                'default' => [
                    'dsn' => 'sqlite::memory:',
                    'password' => false,
                ],
            ],
        ];
        yield 'conflicting password sources' => [
            [
                'default' => [
                    'dsn' => 'mysql:host=localhost',
                    'password' => 'secret',
                    'password_file' => '/run/secrets/password',
                ],
            ],
        ];
    }
}

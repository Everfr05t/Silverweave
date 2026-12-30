<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Integration\Migration;

use Everfrost\Silverweave\Config\Config;
use Everfrost\Silverweave\Config\Exception\ConfigKeyNotFoundException;
use Everfrost\Silverweave\Config\Exception\InvalidConfigTypeException;
use Everfrost\Silverweave\Integration\Migration\MigrationConfigResolver;
use Everfrost\Silverweave\Migration\Exception\InvalidMigrationConfigException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MigrationConfigResolverTest extends TestCase
{
    public function testItResolvesMigrationConfiguration(): void
    {
        $config = new Config([
            'migration' => [
                'directory' => '/application/migrations',
                'connection' => 'primary',
            ],
        ]);

        $resolved = (new MigrationConfigResolver())->resolve($config);

        self::assertSame('/application/migrations', $resolved->directory());
        self::assertSame('primary', $resolved->connection());
    }

    public function testItUsesTheDefaultConnectionWhenOmitted(): void
    {
        $config = new Config([
            'migration' => [
                'directory' => '/application/migrations',
            ],
        ]);

        $resolved = (new MigrationConfigResolver())->resolve($config);

        self::assertNull($resolved->connection());
    }

    public function testItSupportsExplicitNullConnection(): void
    {
        $config = new Config([
            'migration' => [
                'directory' => '/application/migrations',
                'connection' => null,
            ],
        ]);

        $resolved = (new MigrationConfigResolver())->resolve($config);

        self::assertNull($resolved->connection());
    }

    public function testItRejectsMissingMigrationDirectory(): void
    {
        $this->expectException(ConfigKeyNotFoundException::class);

        (new MigrationConfigResolver())->resolve(new Config());
    }

    public function testItRejectsInvalidDirectoryType(): void
    {
        $config = new Config([
            'migration' => [
                'directory' => 123,
            ],
        ]);

        $this->expectException(InvalidConfigTypeException::class);

        (new MigrationConfigResolver())->resolve($config);
    }


    /**
     * @param array<string, mixed> $migration
     */
    #[DataProvider('invalidConfigurations')]
    public function testItRejectsInvalidConfigurations(array $migration): void
    {
        $config = new Config([
            'migration' => $migration,
        ]);

        $this->expectException(InvalidMigrationConfigException::class);

        (new MigrationConfigResolver())->resolve($config);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidConfigurations(): iterable
    {
        yield 'empty directory' => [
            ['directory' => '']
        ];
        yield 'whitespace directory' => [
            ['directory' => ' ']
        ];
        yield 'null byte directory' => [
            ['directory' => "migrations\0invalid"]
        ];
        yield 'empty connection name' => [
            [
                'directory' => 'migrations',
                'connection' => '',
            ],
        ];
        yield 'invalid connection name' => [
            [
                'directory' => 'migrations',
                'connection' => 'invalid name',
            ],
        ];
        yield 'invalid connection type' => [
            [
                'directory' => 'migrations',
                'connection' => 123,
            ],
        ];
    }
}

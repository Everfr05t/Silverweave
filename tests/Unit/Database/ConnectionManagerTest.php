<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Database;

use Everfrost\Silverweave\Database\ConnectionFactoryInterface;
use Everfrost\Silverweave\Database\ConnectionManager;
use Everfrost\Silverweave\Database\DatabaseConfig;
use Everfrost\Silverweave\Database\Exception\ConnectionNotFoundException;
use Everfrost\Silverweave\Database\Exception\DatabaseConnectionException;
use Everfrost\Silverweave\Database\Exception\InvalidDatabaseConfigException;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConnectionManagerTest extends TestCase
{
    public function testItDoesNotConnectUntilRequested(): void
    {
        $factory = $this->createMock(ConnectionFactoryInterface::class);
        $factory->expects(self::never())->method('create');

        $manager = new ConnectionManager(
            [
                'default' => new DatabaseConfig('sqlite::memory:'),
            ],
            factory: $factory
        );

        self::assertTrue($manager->has('default'));
        self::assertFalse($manager->has('missing'));
        self::assertFalse($manager->isResolved());
        self::assertSame(['default'], $manager->names());
        self::assertSame('default', $manager->defaultName());
    }

    public function testItSharesDefaultConnection(): void
    {
        $config = new DatabaseConfig('sqlite::memory:');

        $connection = $this->createStub(PDO::class);

        $factory = $this->createMock(ConnectionFactoryInterface::class);
        $factory->expects(self::once())->method('create')
            ->with(self::identicalTo($config))
            ->willReturn($connection);

        $manager = new ConnectionManager(
            ['default' => $config],
            factory: $factory
        );

        self::assertFalse($manager->isResolved());
        self::assertSame($connection, $manager->get());
        self::assertSame($connection, $manager->get('default'));
        self::assertTrue($manager->isResolved());
    }

    public function testItResolvesNamedConnectionsIndependently(): void
    {
        $defaultConfig = new DatabaseConfig('sqlite::memory:');

        $analyticsConfig = new DatabaseConfig('pgsql:host=localhost;dbname=analytics');

        $defaultConnection = $this->createStub(PDO::class);
        $analyticsConnection = $this->createStub(PDO::class);

        $factory = $this->createMock(ConnectionFactoryInterface::class);
        $factory->expects(self::exactly(2))->method('create')
            ->willReturnMap([
                [$defaultConfig, $defaultConnection],
                [$analyticsConfig, $analyticsConnection],
            ]);

        $manager = new ConnectionManager(
            [
                'default' => $defaultConfig,
                'analytics' => $analyticsConfig,
            ],
            factory: $factory
        );

        self::assertSame($defaultConnection, $manager->get());
        self::assertFalse($manager->isResolved('analytics'));
        self::assertSame($analyticsConnection, $manager->get('analytics'));

        $manager->get('analytics');

        self::assertTrue($manager->isResolved('analytics'));
    }

    public function testItSupportsCustomDefaultConnection(): void
    {
        $config = new DatabaseConfig('sqlite::memory:');

        $connection = $this->createStub(PDO::class);

        $factory = $this->createMock(ConnectionFactoryInterface::class);
        $factory->expects(self::once())->method('create')
            ->with(self::identicalTo($config))
            ->willReturn($connection);

        $manager = new ConnectionManager(
            ['primary' => $config],
            defaultName: 'primary',
            factory: $factory
        );

        self::assertSame('primary', $manager->defaultName());
        self::assertSame($connection, $manager->get());
    }

    public function testItRejectsUnknownConnections(): void
    {
        $manager = new ConnectionManager(['default' => new DatabaseConfig('sqlite::memory:')]);

        $this->expectException(ConnectionNotFoundException::class);

        $manager->get('missing');
    }


    public function testItDoesNotCacheFailedConnections(): void
    {
        $connection = $this->createStub(PDO::class);

        $attempts = 0;

        $factory = $this->createMock(ConnectionFactoryInterface::class);
        $factory->expects(self::exactly(2))->method('create')
            ->willReturnCallback(
                static function (DatabaseConfig $config) use (&$attempts, $connection): PDO {
                    ++$attempts;

                    if ($attempts === 1) {
                        throw new DatabaseConnectionException('Connection failed.');
                    }

                    return $connection;
                }
            );

        $manager = new ConnectionManager(
            [
                'default' => new DatabaseConfig('sqlite::memory:'),
            ],
            factory: $factory
        );

        try {
            $manager->get();

            self::fail('Expected connection creation to fail.');
        } catch (DatabaseConnectionException) {
            self::assertFalse($manager->isResolved());
        }

        self::assertSame($connection, $manager->get());
        self::assertTrue($manager->isResolved());
    }

    /**
     * @param array<array-key, mixed> $configurations
     */
    #[DataProvider('invalidConfigurations')]
    public function testItRejectsInvalidConfigurations(array $configurations, string $defaultName): void
    {
        $this->expectException(InvalidDatabaseConfigException::class);

        new ConnectionManager(
            $configurations,
            defaultName: $defaultName
        );
    }

    /**
     * @return iterable<string, array{
     *     array<array-key, mixed>,
     *     string
     * }>
     */
    public static function invalidConfigurations(): iterable
    {
        $config = new DatabaseConfig('sqlite::memory:');

        yield 'empty configurations' => [[], 'default'];
        yield 'missing default connection' => [['primary' => $config], 'default'];
        yield 'numeric name' => [[42 => $config], 'default'];
        yield 'empty name' => [['' => $config], 'default'];
        yield 'name with spaces' => [['invalid connection' => $config], 'default'];
        yield 'invalid configuration type' => [['default' => 'sqlite::memory:'], 'default'];
    }
}

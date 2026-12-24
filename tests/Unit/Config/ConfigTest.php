<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Config;

use Everfrost\Silverweave\Config\Config;
use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Config\Exception\InvalidConfigKeyException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function testItImplementsConfigInterface(): void
    {
        self::assertInstanceOf(ConfigInterface::class, new Config());
    }


    public function testItRetrievesRootValues(): void
    {
        $config = new Config(['name' => 'Silverweave']);

        self::assertSame('Silverweave', $config->get('name'));
    }


    public function testItRetrievesNestedValues(): void
    {
        $config = new Config([
            'app' => [
                'database' => ['port' => 5432]
            ]
        ]);

        self::assertSame(5432, $config->get('app.database.port'));
    }


    public function testItRetrievesConfigurationSections(): void
    {
        $config = new Config([
            'app' => [
                'name' => 'Silverweave',
                'debug' => false
            ]
        ]);

        self::assertSame(
            [
                'name' => 'Silverweave',
                'debug' => false
            ],
            $config->get('app')
        );
    }


    public function testItDetectsExistingKeys(): void
    {
        $config = new Config([
            'app' => ['debug' => false]
        ]);

        self::assertTrue($config->has('app'));
        self::assertTrue($config->has('app.debug'));
        self::assertFalse($config->has('app.missing'));
    }


    public function testItReturnsDefaultValues(): void
    {
        $config = new Config();

        self::assertNull($config->get('missing'));
        self::assertSame('default', $config->get('missing', 'default'));
    }


    public function testItPreservesExplicitNullValues(): void
    {
        $config = new Config([
            'app' => ['description' => null]
        ]);

        self::assertTrue($config->has('app.description'));
        self::assertNull($config->get('app.description', 'default'));
    }

    public function testItPreservesFalsyValues(): void
    {
        $config = new Config([
            'false' => false,
            'zero' => 0,
            'empty' => '',
            'array' => []
        ]);

        self::assertFalse($config->get('false', true));
        self::assertSame(0, $config->get('zero', 1));
        self::assertSame('', $config->get('empty', 'default'));
        self::assertSame([], $config->get('array', ['default']));
    }


    public function testItDoesNotTraverseScalarValues(): void
    {
        $config = new Config(['app' => 'Silverweave']);

        self::assertFalse($config->has('app.name'));
        self::assertSame('default', $config->get('app.name', 'default'));
    }


    public function testItReturnsAllValues(): void
    {
        $values = ['app' => ['name' => 'Silverweave']];

        $config = new Config($values);

        self::assertSame($values, $config->all());
    }


    public function testItPreservesArrayIsolation(): void
    {
        $values = ['app' => ['name' => 'Silverweave']];

        $config = new Config($values);

        $values['app']['name'] = 'Modified';

        $exported = $config->all();
        self::assertIsArray($exported['app']);
        $exported['app']['name'] = 'Modified again';

        self::assertSame('Silverweave', $config->get('app.name'));
        self::assertSame('Modified again', $exported['app']['name']);
    }


    #[DataProvider('invalidKeys')]
    public function testItRejectsInvalidGetKeys(string $key): void
    {
        $this->expectException(InvalidConfigKeyException::class);

        (new Config())->get($key);
    }


    #[DataProvider('invalidKeys')]
    public function testItRejectsInvalidHasKeys(string $key): void
    {
        $this->expectException(InvalidConfigKeyException::class);

        (new Config())->has($key);
    }


    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidKeys(): iterable
    {
        yield 'empty' => [''];
        yield 'leading dot' => ['.app'];
        yield 'trailing dot' => ['app.'];
        yield 'consecutive dots' => ['app..name'];
        yield 'leading whitespace' => [' app'];
        yield 'trailing whitespace' => ['app '];
        yield 'nested whitespace' => ['app. name'];
    }
}

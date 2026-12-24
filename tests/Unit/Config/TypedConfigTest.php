<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Config;

use Everfrost\Silverweave\Config\Config;
use Everfrost\Silverweave\Config\Exception\ConfigKeyNotFoundException;
use Everfrost\Silverweave\Config\Exception\InvalidConfigKeyException;
use Everfrost\Silverweave\Config\Exception\InvalidConfigTypeException;
use PHPUnit\Framework\TestCase;

final class TypedConfigTest extends TestCase
{
    public function testItRetrievesTypedValues(): void
    {
        $config = new Config([
            'name' => 'Silverweave',
            'port' => 5432,
            'timeout' => 1.5,
            'debug' => false,
            'drivers' => ['pgsql', 'mysql']
        ]);

        self::assertSame('Silverweave', $config->getString('name'));
        self::assertSame(5432, $config->getInt('port'));
        self::assertSame(1.5, $config->getFloat('timeout'));
        self::assertFalse($config->getBool('debug'));
        self::assertSame(['pgsql', 'mysql'], $config->getArray('drivers'));
    }


    public function testItReturnsTypedDefaults(): void
    {
        $config = new Config();

        self::assertSame('default', $config->getString('name', 'default'));
        self::assertSame(5432, $config->getInt('port', 5432));
        self::assertSame(1.5, $config->getFloat('timeout', 1.5));
        self::assertFalse($config->getBool('debug', false));
        self::assertSame([], $config->getArray('drivers', []));
    }

    public function testItPreservesFalsyDefaults(): void
    {
        $config = new Config();

        self::assertSame('', $config->getString('name', ''));
        self::assertSame(0, $config->getInt('port', 0));
        self::assertSame(0.0, $config->getFloat('timeout', 0.0));
    }

    public function testItRejectsMissingRequiredValues(): void
    {
        $this->expectException(ConfigKeyNotFoundException::class);

        (new Config())->getString('missing');
    }

    public function testItRejectsInvalidStringValues(): void
    {
        $config = new Config(['name' => 123]);

        $this->expectException(InvalidConfigTypeException::class);

        $config->getString('name');
    }


    public function testItRejectsNumericStrings(): void
    {
        $config = new Config(['port' => '5432']);

        $this->expectException(InvalidConfigTypeException::class);

        $config->getInt('port');
    }


    public function testItRejectsIntegersAsFloats(): void
    {
        $config = new Config(['timeout' => 1]);

        $this->expectException(InvalidConfigTypeException::class);

        $config->getFloat('timeout');
    }


    public function testItRejectsBooleanStrings(): void
    {
        $config = new Config(['debug' => 'false']);

        $this->expectException(InvalidConfigTypeException::class);

        $config->getBool('debug');
    }


    public function testItRejectsInvalidArrayValues(): void
    {
        $config = new Config(['drivers' => 'pgsql']);

        $this->expectException(InvalidConfigTypeException::class);

        $config->getArray('drivers');
    }


    public function testItDoesNotReplaceExplicitNull(): void
    {
        $config = new Config(['name' => null]);

        $this->expectException(InvalidConfigTypeException::class);

        $config->getString('name', 'default');
    }


    public function testItDoesNotReplaceInvalidValues(): void
    {
        $config = new Config(['port' => 'invalid']);

        $this->expectException(InvalidConfigTypeException::class);

        $config->getInt('port', 5432);
    }


    public function testItRejectsInvalidKeys(): void
    {
        $this->expectException(InvalidConfigKeyException::class);

        (new Config())->getString('app..name');
    }
}

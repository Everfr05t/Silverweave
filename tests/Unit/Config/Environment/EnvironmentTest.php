<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Config\Environment;

use Everfrost\Silverweave\Config\Environment\Environment;
use Everfrost\Silverweave\Config\Exception\EnvironmentVariableNotFoundException;
use Everfrost\Silverweave\Config\Exception\InvalidEnvironmentValueException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EnvironmentTest extends TestCase
{
    public function testItRetrievesVariables(): void
    {
        $environment = new Environment(['APP_NAME' => 'Silverweave']);
        self::assertTrue($environment->has('APP_NAME'));
        self::assertFalse($environment->has('MISSING'));
        self::assertSame('Silverweave', $environment->get('APP_NAME'));
        self::assertSame('Silverweave', $environment->getString('APP_NAME'));
    }


    public function testItReturnsDefaultValues(): void
    {
        $environment = new Environment();

        self::assertNull($environment->get('MISSING'));
        self::assertSame('default', $environment->getString('MISSING', 'default'));
        self::assertSame(0, $environment->getInt('MISSING', 0));
        self::assertSame(0.0, $environment->getFloat('MISSING', 0.0));
        self::assertFalse($environment->getBool('MISSING', false));
    }


    public function testItPreservesEmptyStrings(): void
    {
        $environment = new Environment(['APP_NAME' => '']);

        self::assertTrue($environment->has('APP_NAME'));
        self::assertSame('', $environment->getString('APP_NAME', 'default'));
    }


    public function testItConvertsIntegerValues(): void
    {
        $environment = new Environment([
            'DB_PORT' => '5432',
            'ZERO' => '0',
            'NEGATIVE' => '-10',
        ]);

        self::assertSame(5432, $environment->getInt('DB_PORT'));
        self::assertSame(0, $environment->getInt('ZERO'));
        self::assertSame(-10, $environment->getInt('NEGATIVE'));
    }


    public function testItConvertsFloatValues(): void
    {
        $environment = new Environment([
            'TIMEOUT' => '1.5',
            'ZERO' => '0',
        ]);

        self::assertSame(1.5, $environment->getFloat('TIMEOUT'));
        self::assertSame(0.0, $environment->getFloat('ZERO'));
    }


    #[DataProvider('booleanValues')]
    public function testItConvertsBooleanValues(string $value, bool $expected): void
    {
        $environment = new Environment(['APP_DEBUG' => $value,]);

        self::assertSame($expected, $environment->getBool('APP_DEBUG'));
    }

    public function testItRejectsMissingRequiredVariables(): void
    {
        $this->expectException(EnvironmentVariableNotFoundException::class);

        (new Environment())->getString('MISSING');
    }

    public function testItRejectsInvalidIntegers(): void
    {
        $environment = new Environment(['DB_PORT' => '5432.5']);

        $this->expectException(InvalidEnvironmentValueException::class);

        $environment->getInt('DB_PORT', 5432);
    }


    public function testItRejectsIntegerOverflow(): void
    {
        $environment = new Environment(['NUMBER' => str_repeat('9', 100)]);

        $this->expectException(InvalidEnvironmentValueException::class);

        $environment->getInt('NUMBER');
    }


    public function testItRejectsInvalidFloats(): void
    {
        $environment = new Environment(['TIMEOUT' => 'invalid']);

        $this->expectException(InvalidEnvironmentValueException::class);

        $environment->getFloat('TIMEOUT');
    }

    #[DataProvider('invalidBooleanValues')]
    public function testItRejectsInvalidBooleans(string $value): void
    {
        $environment = new Environment(['APP_DEBUG' => $value,]);

        $this->expectException(InvalidEnvironmentValueException::class);

        $environment->getBool('APP_DEBUG', false);
    }

    public function testItRejectsInvalidVariableNames(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Environment())->get('APP.NAME');
    }

    public function testItFiltersNonStringValues(): void
    {
        $environment = Environment::fromArray([
            'APP_NAME' => 'Silverweave',
            'INVALID' => ['value'],
            'NUMBER' => 42,
            'NULL_VALUE' => null,
        ]);

        self::assertTrue($environment->has('APP_NAME'));
        self::assertFalse($environment->has('INVALID'));
        self::assertFalse($environment->has('NUMBER'));
        self::assertFalse($environment->has('NULL_VALUE'));
    }

    public function testItCapturesGlobalEnvironment(): void
    {
        $original = $_ENV;

        try {
            $_ENV['SILVERWEAVE_TEST_VALUE'] = 'initial';

            $environment = Environment::fromGlobals();

            $_ENV['SILVERWEAVE_TEST_VALUE'] = 'modified';

            self::assertSame('initial', $environment->getString('SILVERWEAVE_TEST_VALUE'));
        } finally {
            $_ENV = $original;
        }
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function booleanValues(): iterable
    {
        yield 'true' => ['true', true];
        yield 'false' => ['false', false];
        yield 'one' => ['1', true];
        yield 'zero' => ['0', false];
        yield 'yes' => ['yes', true];
        yield 'no' => ['no', false];
        yield 'on' => ['on', true];
        yield 'off' => ['off', false];
        yield 'uppercase' => ['TRUE', true];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidBooleanValues(): iterable
    {
        yield 'empty' => [''];
        yield 'invalid' => ['invalid'];
        yield 'two' => ['2'];
        yield 'whitespace' => [' true '];
    }
}

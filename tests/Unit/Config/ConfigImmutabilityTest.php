<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Config;

use Everfrost\Silverweave\Config\Config;
use Everfrost\Silverweave\Config\ConfigBuilder;
use Everfrost\Silverweave\Config\ConfigMerger;
use Everfrost\Silverweave\Config\Environment\Environment;
use Everfrost\Silverweave\Config\Exception\InvalidConfigKeyException;
use Everfrost\Silverweave\Config\Exception\InvalidConfigValueException;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ConfigImmutabilityTest extends TestCase
{
    public function testItRejectsNestedObjects(): void
    {
        $this->expectException(InvalidConfigValueException::class);

        new Config(['app' => ['object' => new stdClass()]]);
    }

    public function testItRejectsResources(): void
    {
        $resource = fopen('php://memory', 'r+');

        self::assertIsResource($resource);

        try {
            $this->expectException(InvalidConfigValueException::class);

            new Config(['resource' => $resource]);
        } finally {
            fclose($resource);
        }
    }

    public function testItRejectsNestedReferences(): void
    {
        $name = 'Silverweave';

        $this->expectException(InvalidConfigValueException::class);

        new Config(['app' => ['name' => &$name]]);
    }

    public function testItRejectsInvalidStoredKeys(): void
    {
        $this->expectException(InvalidConfigKeyException::class);

        new Config(['app' => ['invalid.key' => true]]);
    }

    public function testItAcceptsNestedLists(): void
    {
        $config = new Config(['drivers' => ['pgsql', 'mysql']]);

        self::assertSame(['pgsql', 'mysql'], $config->getArray('drivers'));
        self::assertSame('pgsql', $config->getString('drivers.0'));
    }

    public function testItIsolatesExportedArrays(): void
    {
        $config = new Config(['app' => ['debug' => false]]);

        $exported = $config->getArray('app');
        $exported['debug'] = true;

        self::assertFalse($config->getBool('app.debug'));
        self::assertTrue($exported['debug']);
    }

    public function testBuilderRejectsInvalidSources(): void
    {
        $this->expectException(InvalidConfigValueException::class);

        (new ConfigBuilder())->add(['object' => new stdClass()]);
    }

    public function testMergerRejectsInvalidSources(): void
    {
        $this->expectException(InvalidConfigValueException::class);

        (new ConfigMerger())->merge(['object' => new stdClass()], ['object' => null]);
    }

    public function testEnvironmentIsolatesReferences(): void
    {
        $value = 'development';

        $environment = new Environment(['APP_ENV' => &$value]);

        $value = 'production';

        self::assertSame('development', $environment->getString('APP_ENV'));
        self::assertSame('production', $value);
    }
}

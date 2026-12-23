<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Config;

use Everfrost\Silverweave\Config\ConfigBuilder;
use Everfrost\Silverweave\Config\Environment\Environment;
use Everfrost\Silverweave\Config\Environment\RuntimeEnvironment;
use Everfrost\Silverweave\Config\Environment\RuntimeEnvironmentResolver;
use Everfrost\Silverweave\Config\Exception\InvalidConfigValueException;
use PHPUnit\Framework\TestCase;

final class ConfigIntegrationTest extends TestCase
{
    private function fixturePath(): string
    {
        return dirname(__DIR__, 2) . '/Fixtures/Config';
    }

    public function testItAssemblesApplicationConfiguration(): void
    {
        $environment = Environment::fromArray([
            'APP_ENV' => 'production',
            'DB_PORT' => '6432',
        ]);

        $runtime = (new RuntimeEnvironmentResolver())->resolve($environment);

        $config = (new ConfigBuilder())
            ->loadDirectory($this->fixturePath() . '/defaults')
            ->loadFile($this->fixturePath() . '/overrides.php')
            ->add([
                'app' => [
                    'environment' => $runtime->value,
                    'debug' => $runtime->isDebug(),
                ],
                'database' => [
                    'port' => $environment->getInt('DB_PORT'),
                ],
            ])
            ->build();

        self::assertSame(RuntimeEnvironment::Production, $runtime);
        self::assertSame('Silverweave', $config->getString('app.name'));
        self::assertSame('production', $config->getString('app.environment'));
        self::assertFalse($config->getBool('app.debug'));
        self::assertSame('UTC', $config->getString('app.timezone'));
        self::assertSame(['fr'], $config->getArray('app.languages'));
        self::assertTrue($config->has('app.description'));
        self::assertNull($config->get('app.description'));
        self::assertSame('database.internal', $config->getString('database.host'));
        self::assertSame(6432, $config->getInt('database.port'));
        self::assertSame('pgsql', $config->getString('database.driver'));
    }

    public function testItPreservesPreviousConfigurationSnapshots(): void
    {
        $builder = (new ConfigBuilder())
            ->loadDirectory($this->fixturePath() . '/defaults');

        $original = $builder->build();
        $modified = $builder->loadFile($this->fixturePath() . '/overrides.php')
            ->build();

        self::assertSame('localhost', $original->getString('database.host'));
        self::assertSame('database.internal', $modified->getString('database.host'));
        self::assertSame(['en', 'fr'], $original->getArray('app.languages'));
        self::assertSame(['fr'], $modified->getArray('app.languages'));
    }

    public function testItRejectsInvalidLoadedConfiguration(): void
    {
        $this->expectException(InvalidConfigValueException::class);

        (new ConfigBuilder())->loadFile($this->fixturePath() . '/invalid.php')
            ->build();
    }
}

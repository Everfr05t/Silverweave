<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Config;

use Everfrost\Silverweave\Config\Config;
use Everfrost\Silverweave\Config\ConfigBuilder;
use Everfrost\Silverweave\Config\Loader\ConfigLoaderInterface;
use PHPUnit\Framework\TestCase;

final class ConfigBuilderTest extends TestCase
{
    public function testItBuildsEmptyConfiguration(): void
    {
        $config = (new ConfigBuilder())->build();

        self::assertSame([], $config->all());
    }


    public function testItBuildsConfigurationFromSources(): void
    {
        $config = (new ConfigBuilder())->add([
                'app' => [
                    'name' => 'Silverweave',
                    'debug' => false,
                ],
            ])
            ->add(['app' => ['debug' => true]])
            ->build();

        self::assertSame('Silverweave', $config->getString('app.name'));
        self::assertTrue($config->getBool('app.debug'));
    }


    public function testItAcceptsExistingConfiguration(): void
    {
        $source = new Config(['name' => 'Silverweave']);

        $config = (new ConfigBuilder())->addConfig($source)->build();

        self::assertSame('Silverweave', $config->getString('name'));
    }

    public function testItLoadsCustomSources(): void
    {
        $loader = $this->createMock(ConfigLoaderInterface::class);

        $loader->expects(self::once())->method('load')->with('configuration')
            ->willReturn(['name' => 'Silverweave']);

        $config = (new ConfigBuilder())->load('configuration', $loader)->build();

        self::assertSame('Silverweave', $config->getString('name'));
    }

    public function testItPreservesPreviousConfigurations(): void
    {
        $builder = new ConfigBuilder();

        $first = $builder->add(['debug' => false])->build();
        $second = $builder->add(['debug' => true])->build();

        self::assertFalse($first->getBool('debug'));
        self::assertTrue($second->getBool('debug'));
        self::assertNotSame($first, $second);
    }


    public function testItSupportsFluentRegistration(): void
    {
        $builder = new ConfigBuilder();

        self::assertSame($builder, $builder->add(['debug' => false]));
    }
}

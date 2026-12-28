<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Integration\Assets;

use Everfrost\Silverweave\Assets\AssetResolverInterface;
use Everfrost\Silverweave\Assets\AssetUrlGenerator;
use Everfrost\Silverweave\Assets\Exception\ManifestLoadingException;
use Everfrost\Silverweave\Assets\Vite\ViteAssetResolver;
use Everfrost\Silverweave\Config\ConfigBuilder;
use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Config\Exception\ConfigKeyNotFoundException;
use Everfrost\Silverweave\Container\Container;
use Everfrost\Silverweave\Container\Exception\ServiceResolutionException;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Integration\Assets\AssetServiceProvider;
use Everfrost\Silverweave\Tests\Fixtures\Assets\AssetConsumer;
use PHPUnit\Framework\TestCase;

final class AssetsIntegrationTest extends TestCase
{
    public function testItAssemblesApplicationAssets(): void
    {
        $container = $this->createContainer([
            'driver' => 'vite',
            'manifest_path' => $this->manifestPath(),
            'public_base_url' => 'https://cdn.example.com/build',
        ]);

        $resolver = $container->get(AssetResolverInterface::class);

        self::assertInstanceOf(AssetResolverInterface::class, $resolver);

        $collection = $resolver->resolve('src/main.ts');

        self::assertSame(
            ['https://cdn.example.com/build/assets/main-a123.js'],
            $collection->scripts()
        );
        self::assertSame(
            [
                'https://cdn.example.com/build/assets/main-b456.css',
                'https://cdn.example.com/build/assets/shared-e456.css',
            ],
            $collection->stylesheets()
        );
        self::assertSame(
            [
                'https://cdn.example.com/build/assets/nested-f789.js',
                'https://cdn.example.com/build/assets/shared-d123.js',
            ],
            $collection->modulePreloads()
        );
        self::assertSame(
            ['https://cdn.example.com/build/assets/logo-c789.webp'],
            $collection->assets()
        );
    }

    public function testItUsesDefaultConfiguration(): void
    {
        $container = $this->createContainer([
            'manifest_path' => $this->manifestPath(),
        ]);

        $resolver = $container->get(AssetResolverInterface::class);

        self::assertInstanceOf(AssetResolverInterface::class, $resolver);
        self::assertSame('/build/assets/main-a123.js', $resolver->url('src/main.ts'));
    }

    public function testItSharesResolverAcrossServiceIdentifiers(): void
    {
        $container = $this->createContainer([
            'manifest_path' => $this->manifestPath(),
        ]);

        $resolver = $container->get(AssetResolverInterface::class);

        self::assertSame($resolver, $container->get(AssetResolverInterface::class));
        self::assertSame($resolver, $container->get(ViteAssetResolver::class));
    }

    public function testItInjectsResolverIntoApplicationServices(): void
    {
        $container = $this->createContainer([
            'manifest_path' => $this->manifestPath(),
        ]);

        $consumer = $container->get(AssetConsumer::class);

        self::assertInstanceOf(AssetConsumer::class, $consumer);
        self::assertSame($container->get(AssetResolverInterface::class), $consumer->assets);
        self::assertSame('/build/assets/logo-c789.webp', $consumer->assets->url('src/images/logo.webp'));
    }

    public function testItRejectsUnsupportedDrivers(): void
    {
        $container = $this->createContainer([
            'driver' => 'webpack',
            'manifest_path' => $this->manifestPath(),
        ]);

        $this->expectException(ServiceResolutionException::class);
        $this->expectExceptionMessageIs('Unsupported asset driver "webpack".');

        $container->get(AssetResolverInterface::class);
    }

    public function testItRejectsMissingManifestConfiguration(): void
    {
        $container = $this->createContainer([]);

        try {
            $container->get(AssetResolverInterface::class);

            self::fail('Expected service resolution to fail.');
        } catch (ServiceResolutionException $exception) {
            self::assertInstanceOf(ConfigKeyNotFoundException::class, $exception->getPrevious());
        }
    }

    public function testItLoadsManifestOnlyWhenRequested(): void
    {
        $container = $this->createContainer([
            'manifest_path' => sys_get_temp_dir()
                . '/silverweave-missing-'
                . bin2hex(random_bytes(8))
                . '.json',
        ]);

        self::assertTrue($container->has(AssetResolverInterface::class));

        $generator = $container->get(AssetUrlGenerator::class);

        self::assertInstanceOf(AssetUrlGenerator::class, $generator);

        try {
            $container->get(AssetResolverInterface::class);

            self::fail('Expected manifest loading to fail.');
        } catch (ServiceResolutionException $exception) {
            self::assertInstanceOf(ManifestLoadingException::class, $exception->getPrevious());
        }
    }

    public function testItSupportsCustomResolvers(): void
    {
        $registry = new ServiceRegistry();

        $resolver = $this->createStub(AssetResolverInterface::class);

        $registry->register(
            ServiceDefinition::forInstance(AssetResolverInterface::class, $resolver)
        );

        (new AssetServiceProvider())->register($registry);

        $container = new Container($registry);

        self::assertSame($resolver, $container->get(AssetResolverInterface::class));
    }


    private function manifestPath(): string
    {
        return dirname(__DIR__, 2) . '/Fixtures/Assets/Vite/manifest.json';
    }

    /**
     * @param array<string, mixed> $assets
     */
    private function createContainer(array $assets): Container
    {
        $config = (new ConfigBuilder())
            ->add(['assets' => $assets])
            ->build();

        $registry = new ServiceRegistry();
        $registry->register(
            ServiceDefinition::forInstance(ConfigInterface::class, $config)
        );
        $registry->register(
            ServiceDefinition::forClass(AssetConsumer::class, AssetConsumer::class)
        );

        (new AssetServiceProvider())->register($registry);

        return new Container($registry);
    }
}

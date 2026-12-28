<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Unit\Integration\Assets;

use Everfrost\Silverweave\Assets\AssetResolverInterface;
use Everfrost\Silverweave\Assets\AssetUrlGenerator;
use Everfrost\Silverweave\Assets\Vite\ViteAssetResolver;
use Everfrost\Silverweave\Assets\Vite\ViteManifest;
use Everfrost\Silverweave\Assets\Vite\ViteManifestLoader;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceLifetime;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Integration\Assets\AssetServiceProvider;
use PHPUnit\Framework\TestCase;

final class AssetServiceProviderTest extends TestCase
{
    public function testItRegistersStandardServices(): void
    {
        $registry = new ServiceRegistry();

        (new AssetServiceProvider())->register($registry);

        $services = [
            ViteManifestLoader::class,
            ViteManifest::class,
            AssetUrlGenerator::class,
            ViteAssetResolver::class,
            AssetResolverInterface::class,
        ];

        self::assertCount(5, $registry->all());

        foreach ($services as $service) {
            self::assertTrue($registry->has($service));
            self::assertSame(ServiceLifetime::Shared, $registry->get($service)->lifetime());
        }
    }

    public function testItIsIdempotent(): void
    {
        $registry = new ServiceRegistry();

        $provider = new AssetServiceProvider();
        $provider->register($registry);

        $definitions = $registry->all();

        $provider->register($registry);

        self::assertSame($definitions, $registry->all());
    }

    public function testItPreservesExistingResolverDefinition(): void
    {
        $registry = new ServiceRegistry();

        $definition = ServiceDefinition::forClass(
            AssetResolverInterface::class,
            ViteAssetResolver::class,
            ServiceLifetime::Transient
        );

        $registry->register($definition);

        (new AssetServiceProvider())->register($registry);

        self::assertSame($definition, $registry->get(AssetResolverInterface::class));
        self::assertCount(5, $registry->all());
    }

    public function testItPreservesExistingUrlGenerator(): void
    {
        $registry = new ServiceRegistry();

        $definition = ServiceDefinition::forInstance(AssetUrlGenerator::class, new AssetUrlGenerator('/custom'));

        $registry->register($definition);

        (new AssetServiceProvider())->register($registry);

        self::assertSame($definition, $registry->get(AssetUrlGenerator::class));
        self::assertCount(5, $registry->all());
    }
}

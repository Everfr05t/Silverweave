<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Integration\Assets;

use Everfrost\Silverweave\Assets\AssetResolverInterface;
use Everfrost\Silverweave\Assets\AssetUrlGenerator;
use Everfrost\Silverweave\Assets\Vite\ViteAssetResolver;
use Everfrost\Silverweave\Assets\Vite\ViteManifest;
use Everfrost\Silverweave\Assets\Vite\ViteManifestLoader;
use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Container\ContainerInterface;
use Everfrost\Silverweave\Container\Exception\ServiceResolutionException;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use T;

final class AssetServiceProvider
{
    public function register(ServiceRegistry $registry): void
    {
        $definitions = [
            ServiceDefinition::forClass(ViteManifestLoader::class, ViteManifestLoader::class),
            ServiceDefinition::forFactory(ViteManifest::class, self::createManifest(...)),
            ServiceDefinition::forFactory(AssetUrlGenerator::class, self::createUrlGenerator(...)),
            ServiceDefinition::forClass(ViteAssetResolver::class, ViteAssetResolver::class),
            ServiceDefinition::forFactory(AssetResolverInterface::class, self::createResolver(...)),
        ];

        foreach ($definitions as $definition) {
            if (!$registry->has($definition->id())) {
                $registry->register($definition);
            }
        }
    }

    private static function createManifest(ContainerInterface $container): ViteManifest
    {
        $config = self::getService($container, ConfigInterface::class);
        $loader = self::getService($container, ViteManifestLoader::class);

        return $loader->load($config->getString('assets.manifest_path'));
    }

    private static function createUrlGenerator(ContainerInterface $container): AssetUrlGenerator
    {
        $config = self::getService($container, ConfigInterface::class);

        return new AssetUrlGenerator($config->getString('assets.public_base_url', '/build'));
    }

    private static function createResolver(ContainerInterface $container): AssetResolverInterface
    {
        $config = self::getService($container, ConfigInterface::class);
        $driver = $config->getString('assets.driver', 'vite');

        return match ($driver) {
            'vite' => self::getService($container, ViteAssetResolver::class),
            default => throw new ServiceResolutionException(sprintf('Unsupported asset driver "%s".', $driver))
        };
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private static function getService(ContainerInterface $container, string $id): object
    {
        $service = $container->get($id);
        if (!$service instanceof $id) {
            throw new ServiceResolutionException(sprintf('Service "%s" must be an instance of "%s".', $id, $id));
        }

        return $service;
    }
}

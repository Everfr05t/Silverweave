<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Integration\Migration;

use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Container\ContainerInterface;
use Everfrost\Silverweave\Container\Exception\ServiceResolutionException;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Database\ConnectionManagerInterface;
use Everfrost\Silverweave\Database\TransactionManagerInterface;
use Everfrost\Silverweave\Migration\MigrationConfig;
use Everfrost\Silverweave\Migration\MigrationLoader;
use Everfrost\Silverweave\Migration\MigrationLoaderInterface;
use Everfrost\Silverweave\Migration\MigrationPlanner;
use Everfrost\Silverweave\Migration\MigrationRepositoryFactoryInterface;
use Everfrost\Silverweave\Migration\MigrationRunner;
use Everfrost\Silverweave\Migration\PdoMigrationRepositoryFactory;

final class MigrationServiceProvider
{
    public function register(ServiceRegistry $registry): void
    {
        $definitions = [
            ServiceDefinition::forClass(MigrationConfigResolver::class, MigrationConfigResolver::class),
            ServiceDefinition::forFactory(MigrationConfig::class, self::createConfig(...)),
            ServiceDefinition::forClass(MigrationLoaderInterface::class, MigrationLoader::class),
            ServiceDefinition::forClass(MigrationPlanner::class, MigrationPlanner::class),
            ServiceDefinition::forClass(MigrationRepositoryFactoryInterface::class, PdoMigrationRepositoryFactory::class),
            ServiceDefinition::forFactory(MigrationRunner::class, self::createRunner(...)),
            ServiceDefinition::forFactory(ConfiguredMigrationRunner::class, self::createConfiguredRunner(...))
        ];

        foreach ($definitions as $definition) {
            if (!$registry->has($definition->id())) {
                $registry->register($definition);
            }
        }
    }

    private static function createConfig(ContainerInterface $container): MigrationConfig
    {
        $config = self::getService($container, ConfigInterface::class);

        $resolver = self::getService($container, MigrationConfigResolver::class);

        return $resolver->resolve($config);
    }

    private static function createRunner(ContainerInterface $container): MigrationRunner
    {
        return new MigrationRunner(
            self::getService($container, MigrationRepositoryFactoryInterface::class),
            self::getService($container, TransactionManagerInterface::class),
            self::getService($container, MigrationPlanner::class)
        );
    }

    private static function createConfiguredRunner(ContainerInterface $container): ConfiguredMigrationRunner
    {
        return new ConfiguredMigrationRunner(
            self::getService($container, MigrationConfig::class),
            self::getService($container, ConnectionManagerInterface::class),
            self::getService($container, MigrationLoaderInterface::class),
            self::getService($container, MigrationRunner::class)
        );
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
            throw new ServiceResolutionException(sprintf('Service "%s" must be an instance of "%s"', $id, $id));
        }

        return $service;
    }
}

<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Integration\Database;

use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Container\ContainerInterface;
use Everfrost\Silverweave\Container\Exception\ServiceResolutionException;
use Everfrost\Silverweave\Container\ServiceDefinition;
use Everfrost\Silverweave\Container\ServiceRegistry;
use Everfrost\Silverweave\Database\ConnectionFactory;
use Everfrost\Silverweave\Database\ConnectionFactoryInterface;
use Everfrost\Silverweave\Database\ConnectionManager;
use Everfrost\Silverweave\Database\ConnectionManagerInterface;
use Everfrost\Silverweave\Database\TransactionManager;
use Everfrost\Silverweave\Database\TransactionManagerInterface;
use PDO;

final class DatabaseServiceProvider
{
    public function register(ServiceRegistry $registry): void
    {
        $definitions = [
            ServiceDefinition::forClass(DatabaseConfigResolver::class, DatabaseConfigResolver::class),
            ServiceDefinition::forClass(ConnectionFactoryInterface::class, ConnectionFactory::class),
            ServiceDefinition::forFactory(ConnectionManagerInterface::class, self::createConnectionManager(...)),
            ServiceDefinition::forClass(TransactionManagerInterface::class, TransactionManager::class),
            ServiceDefinition::forFactory(PDO::class, self::createDefaultConnection(...)),
        ];

        foreach ($definitions as $definition) {
            if (!$registry->has($definition->id())) {
                $registry->register($definition);
            }
        }
    }

    private static function createConnectionManager(ContainerInterface $container): ConnectionManagerInterface
    {
        $config = self::getService($container, ConfigInterface::class);

        $resolver = self::getService($container, DatabaseConfigResolver::class);

        $factory = self::getService($container, ConnectionFactoryInterface::class);

        return new ConnectionManager($resolver->resolve($config), defaultName: $config->getString('database.default', 'default'), factory: $factory);
    }

    private static function createDefaultConnection(ContainerInterface $container): PDO
    {
        $manager = self::getService($container, ConnectionManagerInterface::class);

        return $manager->get();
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

<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Integration\Migration;

use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Migration\Exception\InvalidMigrationConfigException;
use Everfrost\Silverweave\Migration\MigrationConfig;

final class MigrationConfigResolver
{
    public function resolve(ConfigInterface $config): MigrationConfig
    {
        $directory = $config->getString('migration.directory');

        $connection = $config->get('migration.connection');

        if ($connection !== null && !is_string($connection)) {
            throw new InvalidMigrationConfigException('Migration connection must be a string or null');
        }

        return new MigrationConfig($directory, $connection);
    }
}

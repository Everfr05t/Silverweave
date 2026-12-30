<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Integration\Migration;

use Everfrost\Silverweave\Database\ConnectionManagerInterface;
use Everfrost\Silverweave\Migration\MigrationConfig;
use Everfrost\Silverweave\Migration\MigrationLoaderInterface;
use Everfrost\Silverweave\Migration\MigrationRunner;

final readonly class ConfiguredMigrationRunner
{
    public function __construct(
        private MigrationConfig $config,
        private ConnectionManagerInterface $connections,
        private MigrationLoaderInterface $loader,
        private MigrationRunner $runner
    ) {
    }

    public function run(): int
    {
        $catalog = $this->loader->load($this->config->directory());

        $connection = $this->connections->get($this->config->connection());

        return $this->runner->run($connection, $catalog);
    }
}

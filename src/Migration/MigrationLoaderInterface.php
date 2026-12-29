<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

interface MigrationLoaderInterface
{
    public function load(string $directory): MigrationCatalog;
}

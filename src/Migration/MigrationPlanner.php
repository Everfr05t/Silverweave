<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

use Everfrost\Silverweave\Migration\Exception\MigrationHistoryException;

final class MigrationPlanner
{
    /**
     * @param list<string> $appliedVersions
     */
    public function plan(MigrationCatalog $catalog, array $appliedVersions): MigrationPlan
    {
        $applied = [];

        foreach ($appliedVersions as $version) {
            if (!MigrationVersion::isValid($version)) {
                throw new MigrationHistoryException('Migration history contains an invalid version.');
            }

            $key = ':' . $version;

            if (isset($applied[$key])) {
                throw new MigrationHistoryException(sprintf('Migration history contain duplicate version "%s".', $version));
            }

            if (!$catalog->has($version)) {
                throw new MigrationHistoryException(sprintf('Applied migration "%s" is missing from the catalog.', $version));
            }

            $applied[$key] = true;
        }

        $pending = [];

        foreach ($catalog->all() as $definition) {
            $version = $definition->version();

            if (isset($applied[':' . $version])) {
                if ($pending !== []) {
                    throw new MigrationHistoryException(sprintf('Applied migration "%s" follows an unapplied migration.', $version));
                }

                continue;
            }

            $pending[] = $definition;
        }

        return new MigrationPlan($pending);
    }
}

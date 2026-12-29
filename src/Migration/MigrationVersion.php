<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Migration;

use Everfrost\Silverweave\Migration\Exception\InvalidMigrationException;

final class MigrationVersion
{
    private function __construct()
    {
    }

    public static function isValid(string $version): bool
    {
        return preg_match('/\A[0-9]{1,191}\z/', $version) === 1;
    }

    public static function validate(string $version): void
    {
        if (!self::isValid($version)) {
            throw new InvalidMigrationException('Migration version must contain between 1 and 191 digits.');
        }
    }
}

<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config\Environment;

enum RuntimeEnvironment: string
{
    case Development = "development";
    case Testing = "testing";
    case Production = "production";

    public function isDevelopment(): bool
    {
        return $this === self::Development;
    }

    public function isTesting(): bool
    {
        return $this === self::Testing;
    }

    public function isProduction(): bool
    {
        return $this === self::Production;
    }

    public function isDebug(): bool
    {
        return $this !== self::Production;
    }
}

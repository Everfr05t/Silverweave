<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Config\Environment;

use Everfrost\Silverweave\Config\Exception\InvalidRuntimeEnvironmentException;

final class RuntimeEnvironmentResolver
{
    public function resolve(EnvironmentInterface $environment): RuntimeEnvironment
    {
        $value = $environment->get('APP_ENV');
        if ($value === null || $value === '') {
            throw new InvalidRuntimeEnvironmentException('APP_ENV must be defined.');
        }

        return RuntimeEnvironment::tryFrom($value) ?? throw new InvalidRuntimeEnvironmentException('Unsupported runtime environment.');
    }
}

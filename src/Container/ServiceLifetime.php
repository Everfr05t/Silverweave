<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Container;

enum ServiceLifetime: string
{
    case Shared = 'shared';
    case Transient = 'transient';
}

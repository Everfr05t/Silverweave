<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Container;

use Psr\Container\ContainerInterface as PsrContainerInterface;

interface ContainerInterface extends PsrContainerInterface
{
    public function get(string $id): object;

    public function has(string $id): bool;
}

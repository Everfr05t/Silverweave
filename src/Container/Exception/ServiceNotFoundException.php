<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Container\Exception;

use Psr\Container\NotFoundExceptionInterface;

final class ServiceNotFoundException extends ContainerException implements NotFoundExceptionInterface
{
}

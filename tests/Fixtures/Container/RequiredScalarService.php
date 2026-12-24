<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Fixtures\Container;

final readonly class RequiredScalarService
{
    public function __construct(public string $name)
    {
    }
}

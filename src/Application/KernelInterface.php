<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Application;

use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;

interface KernelInterface
{
    public function handle(Request $request): Response;
}

<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Error;

use Everfrost\Silverweave\Http\Response;

interface ErrorRendererInterface
{
    public function render(ErrorDetails $error): Response;
}

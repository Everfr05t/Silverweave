<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Error;

use Everfrost\Silverweave\Http\Response;
use Throwable;

interface ExceptionHandlerInterface
{
    public function handle(Throwable $exception): Response;
}

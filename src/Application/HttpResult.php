<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Application;

use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;

final readonly class HttpResult
{
    public function __construct(private ?Request $request, private Response $response)
    {
    }

    public function request(): ?Request
    {
        return $this->request;
    }

    public function response(): Response
    {
        return $this->response;
    }
}

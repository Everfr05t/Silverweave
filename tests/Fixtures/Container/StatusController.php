<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Tests\Fixtures\Container;

use Everfrost\Silverweave\Config\ConfigInterface;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\Response;

final readonly class StatusController
{
    public function __construct(private ConfigInterface $config)
    {
    }

    public function handle(Request $request): Response
    {
        return Response::json([
            'name' => $this->config->getString('app.name'),
            'environment' => $this->config->getString('app.environment'),
            'path' => $request->path()
        ]);
    }
}

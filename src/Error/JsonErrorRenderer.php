<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Error;

use Everfrost\Silverweave\Http\Response;

final class JsonErrorRenderer implements ErrorRendererInterface
{
    public function render(ErrorDetails $error): Response
    {
        $data = ['error' => $error->message()] + $error->debugDetails();

        $response = Response::json($data, $error->status());

        foreach ($error->headers() as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }
}

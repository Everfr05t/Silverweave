<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Error;

use Everfrost\Silverweave\Http\Response;
use Throwable;

final readonly class ExceptionHandler implements ExceptionHandlerInterface
{
    public function __construct(
        private ExceptionMapper $mapper = new ExceptionMapper(),
        private ErrorRendererInterface $renderer = new JsonErrorRenderer()
    ) {
    }

    public function handle(Throwable $exception): Response
    {
        try {
            return $this->renderer->render(
                $this->mapper->map($exception)
            );
        } catch (Throwable) {
            return Response::json(['error' => 'Internal Server Error'], 500);
        }
    }
}

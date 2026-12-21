<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Application;

use Closure;
use Everfrost\Silverweave\Error\ExceptionHandlerInterface;
use Everfrost\Silverweave\Http\Request;
use Everfrost\Silverweave\Http\RequestFactory;
use Everfrost\Silverweave\Http\ResponseEmitter;
use Throwable;

final readonly class HttpApplication
{
    public function __construct(
        private KernelInterface $kernel,
        private ExceptionHandlerInterface $exceptionHandler,
        private RequestFactory $requestFactory = new RequestFactory(),
        private ResponseEmitter $responseEmitter = new ResponseEmitter()
    ) {
    }

    /**
     * @param Closure(): Request $requestFactory
     */
    public function process(Closure $requestFactory): HttpResult
    {
        $request = null;

        try {
            $request = $requestFactory();
            $response = $this->kernel->handle($request);
        } catch (Throwable $exception) {
            $response = $this->exceptionHandler->handle($exception);
        }

        return new HttpResult($request, $response);
    }

    public function handleFromGlobals(): HttpResult
    {
        return $this->process($this->requestFactory->fromGlobals(...));
    }

    public function run(): void
    {
        $result = $this->handleFromGlobals();

        $this->responseEmitter->emit($result->response(), $result->request());
    }
}

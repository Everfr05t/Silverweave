<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Error;

use Everfrost\Silverweave\Http\Exception\InvalidHttpMethodException;
use Everfrost\Silverweave\Http\Exception\InvalidJsonBodyException;
use Everfrost\Silverweave\Http\Exception\RequestBodyTooLargeException;
use Everfrost\Silverweave\Routing\Exception\MethodNotAllowedException;
use Everfrost\Silverweave\Routing\Exception\RouteNotFoundException;
use Throwable;

final readonly class ExceptionMapper
{
    public function __construct(private bool $debug = false)
    {
    }

    public function map(Throwable $exception): ErrorDetails
    {
        return match(true) {
            $exception instanceof InvalidJsonBodyException =>
                new ErrorDetails(400, 'Invalid JSON request body'),
            $exception instanceof RouteNotFoundException =>
                new ErrorDetails(404, 'Not Found'),
            $exception instanceof MethodNotAllowedException =>
                new ErrorDetails(405, 'Method Not Allowed', headers: ['Allow' => $exception->allowHeader()]),
            $exception instanceof RequestBodyTooLargeException =>
                new ErrorDetails(413, 'Request body too large'),
            $exception instanceof InvalidHttpMethodException =>
                new ErrorDetails(400, 'Invalid HTTP request method'),
            default => $this->internalServerError($exception)
        };
    }

    private function internalServerError(Throwable $exception): ErrorDetails
    {
        return new ErrorDetails(
            500,
            'Internal Server Error',
            debugDetails: $this->debug ? [
                'exception' => $exception::class,
                'message' => $exception->getMessage()
            ] : []
        );
    }
}

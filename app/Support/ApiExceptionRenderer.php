<?php

namespace App\Support;

use App\Enums\ErrorCode;
use App\Http\Responses\V1\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Turns any exception thrown while answering an API request into an {@see ApiResponse} error.
 * It receives the exception after Laravel has prepared it (a missing model is already a 404, a denied policy a 403).
 * Messages are always translated: the framework's English texts and stack traces never reach the client.
 */
final class ApiExceptionRenderer
{
    public function __invoke(Throwable $exception): ApiResponse
    {
        return match (true) {
            $exception instanceof ValidationException => $this->validation($exception),
            $exception instanceof AuthenticationException => ApiResponse::error(ErrorCode::Unauthenticated),
            $exception instanceof HttpExceptionInterface => $this->http($exception),
            default => ApiResponse::error(ErrorCode::ServerError),
        };
    }

    /**
     * The first error is the message, followed by "(and N more errors)"; every error is in `errors`.
     */
    private function validation(ValidationException $exception): ApiResponse
    {
        $messages = $exception->validator->errors()->all();
        $message = array_shift($messages);
        $count = count($messages);

        if (is_string($message) && $count) {
            $message .= ' '.trans_choice('validation.more_errors', $count, ['count' => $count]);
        }

        return ApiResponse::error(
            ErrorCode::ValidationFailed,
            is_string($message) ? $message : null,
            $exception->status,
            $exception->errors(),
        );
    }

    private function http(HttpExceptionInterface $exception): ApiResponse
    {
        $status = $exception->getStatusCode();

        return ApiResponse::error(
            ErrorCode::fromStatus($status),
            $this->isOwnClientErrorMessage($exception, $status) ? $exception->getMessage() : null,
            $status,
            headers: $exception->getHeaders(),
        );
    }

    /**
     * `abort(409, __('recipe::errors.not_published'))` keeps its message. Framework exceptions (missing route,
     * wrong method, throttling, maintenance) are subclasses or 5xx and get the translated default instead.
     */
    private function isOwnClientErrorMessage(HttpExceptionInterface $exception, int $status): bool
    {
        return $exception::class === HttpException::class
            && $status < 500
            && $exception->getMessage() !== '';
    }
}

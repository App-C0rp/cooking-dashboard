<?php

namespace App\Http\Responses\V1;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;

class GeneralResponse implements Responsable
{
    const SUCCESS_MESSAGE = 'operation_done';

    const ERROR_MESSAGE = 'error_happened';

    public function __construct(protected mixed $data = null, protected $message = null, protected int $statusCode = Response::HTTP_OK) {}

    public static function make(mixed $data = null, ?string $message = null, int $statusCode = Response::HTTP_OK): self
    {
        return new self($data, $message, $statusCode);
    }

    public static function successMessage(?string $message = null, int $statusCode = Response::HTTP_OK): self
    {
        return new self(message: $message ?? self::SUCCESS_MESSAGE, statusCode: $statusCode);
    }

    public static function errorMessage(?string $message = null, int $statusCode = Response::HTTP_BAD_REQUEST): self
    {
        return new self(message: $message ?? self::ERROR_MESSAGE, statusCode: $statusCode);
    }

    public function toResponse($request): JsonResponse
    {
        $basicResponseData = ['message' => $this->message, 'data' => $this->data];

        $response = response()->json(array_filter($basicResponseData));

        if ($this->data instanceof JsonResource) {
            $response = $this->data->additional(array_filter(Arr::only($basicResponseData, 'message')))->response();
        }

        return $response->setStatusCode($this->statusCode);
    }

    public function withErrorCode(int $code = Response::HTTP_BAD_REQUEST): self
    {
        $this->statusCode = $code;

        return $this;
    }

    public function withStatusCode(int $code = Response::HTTP_OK): self
    {
        $this->statusCode = $code;

        return $this;
    }

    public function withMessage(?string $message = null): self
    {
        $this->message = $message ?? __(self::SUCCESS_MESSAGE);

        return $this;
    }
}

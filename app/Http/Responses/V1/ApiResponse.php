<?php

namespace App\Http\Responses\V1;

use App\Enums\ErrorCode;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * The one response format of the v1 API (the same format as the Sports API v1):
 *
 * - success: `{"data": …}`, `data` always present (`null` or `[]` when empty), plus
 *   `"meta": {current_page, per_page, total, last_page}` for a paginated list;
 * - write with a message: `{"message": "…", "data": null}`;
 * - error: `{"message": "…", "error": {"code": "…", "request_id": "…"}}`, plus `errors` for validation.
 *
 * The body never repeats the HTTP status: clients tell success from error by the status code.
 */
final class ApiResponse implements Responsable
{
    public const array PAGINATION_META_KEYS = ['current_page', 'per_page', 'total', 'last_page'];

    /**
     * @param  array<string, array<int, string>>  $errors
     * @param  array<string, string>  $headers
     */
    public function __construct(
        private mixed $data = null,
        private ?string $message = null,
        private int $status = Response::HTTP_OK,
        private ?ErrorCode $errorCode = null,
        private array $errors = [],
        private array $headers = [],
    ) {}

    public static function make(mixed $data = null, int $status = Response::HTTP_OK): self
    {
        return new self(data: $data, status: $status);
    }

    /**
     * A successful write that only reports what happened: `{"message": "…", "data": null}`.
     */
    public static function message(?string $message = null, int $status = Response::HTTP_OK): self
    {
        return new self(message: $message ?? __('messages.operation_done'), status: $status);
    }

    /**
     * @param  array<string, array<int, string>>  $errors
     * @param  array<string, string>  $headers
     */
    public static function error(ErrorCode $code, ?string $message = null, ?int $status = null, array $errors = [], array $headers = []): self
    {
        return new self(
            message: $message ?? $code->message(),
            status: $status ?? $code->status(),
            errorCode: $code,
            errors: $errors,
            headers: $headers,
        );
    }

    public function toResponse($request): JsonResponse
    {
        return response()->json(
            $this->errorCode ? $this->errorBody() : $this->successBody($request),
            $this->status,
            $this->headers,
            JSON_UNESCAPED_UNICODE,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function successBody(Request $request): array
    {
        $body = $this->data instanceof JsonResource ? $this->resourceBody($request) : ['data' => $this->data];

        return $this->message ? ['message' => $this->message, ...$body] : $body;
    }

    /**
     * The resource as Laravel renders it, with the paginator's `links` removed and its `meta` cut to the v1 keys.
     *
     * @return array<string, mixed>
     */
    private function resourceBody(Request $request): array
    {
        $body = $this->data->response($request)->getData(true);
        $meta = Arr::get($body, 'meta');
        $body = Arr::except($body, ['links', 'meta']);

        if (is_array($meta) && Arr::has($meta, self::PAGINATION_META_KEYS)) {
            $body['meta'] = Arr::mapWithKeys(self::PAGINATION_META_KEYS, fn (string $key): array => [$key => $meta[$key]]);
        }

        return ['data' => Arr::get($body, 'data'), ...$body];
    }

    /**
     * @return array<string, mixed>
     */
    private function errorBody(): array
    {
        $body = [
            'message' => $this->message,
            'error' => [
                'code' => $this->errorCode->value,
                'request_id' => Context::get('request_id') ?? (string) Str::uuid(),
            ],
        ];

        return $this->errors ? [...$body, 'errors' => $this->errors] : $body;
    }
}

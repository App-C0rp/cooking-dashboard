<?php

declare(strict_types=1);

namespace App\Support\BunnyStream;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The one place the app talks to Bunny Stream (config `services.bunny_stream`). It reads a video's length from
 * the Get Video API: `GET /library/{libraryId}/videos/{videoId}`, whose `length` is in seconds and 0 until the
 * video has finished encoding.
 */
class BunnyStreamClient
{
    /**
     * Waits between retries of a dropped connection, in milliseconds. Other errors are retried by the caller's job.
     *
     * @var array<int, int>
     */
    private const array CONNECTION_RETRY_DELAYS = [200, 1000];

    public function isConfigured(): bool
    {
        return filled(config('services.bunny_stream.library_id')) && filled(config('services.bunny_stream.api_key'));
    }

    /**
     * The video's length in seconds, or `null` while Bunny is still encoding it.
     *
     * @throws VideoNotFoundException when the library has no video with this id
     * @throws UnexpectedResponseException when the response has no usable `length`
     * @throws RequestException|ConnectionException on other failures, which are worth retrying
     */
    public function videoLength(string $videoId): ?int
    {
        $libraryId = config('services.bunny_stream.library_id');
        $response = $this->request()->get("library/{$libraryId}/videos/{$videoId}");

        if ($response->notFound()) {
            throw new VideoNotFoundException($videoId);
        }

        $length = $response->throw()->json('length');

        if (! is_int($length) || $length < 0) {
            throw new UnexpectedResponseException($videoId);
        }

        return $length === 0 ? null : $length;
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(config('services.bunny_stream.base_url'))
            ->withHeaders(['AccessKey' => config('services.bunny_stream.api_key')])
            ->acceptJson()
            ->timeout(config('services.bunny_stream.timeout_seconds'))
            ->retry(self::CONNECTION_RETRY_DELAYS, when: fn (Throwable $exception): bool => $exception instanceof ConnectionException, throw: false);
    }
}

<?php

declare(strict_types=1);

use App\Jobs\SyncVideoDuration;
use App\Support\BunnyStream\BunnyStreamClient;
use App\Support\BunnyStream\UnexpectedResponseException;
use App\Support\BunnyStream\VideoNotFoundException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

const BUNNY_VIDEO_URL = 'https://video.bunnycdn.com/library/1234/videos/video-1';

beforeEach(function (): void {
    config([
        'services.bunny_stream.library_id' => '1234',
        'services.bunny_stream.api_key' => 'secret-key',
    ]);
    Http::preventStrayRequests();
});

it('reads the video length from Bunny with the library key', function (): void {
    Http::fake([BUNNY_VIDEO_URL => Http::response(['guid' => 'video-1', 'length' => 95, 'status' => 4])]);

    expect(app(BunnyStreamClient::class)->videoLength('video-1'))->toBe(95);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('AccessKey', 'secret-key'));
});

it('returns no length while Bunny is still encoding', function (): void {
    Http::fake([BUNNY_VIDEO_URL => Http::response(['guid' => 'video-1', 'length' => 0, 'status' => 3])]);

    expect(app(BunnyStreamClient::class)->videoLength('video-1'))->toBeNull();
});

it('reports a video Bunny does not know', function (): void {
    Http::fake([BUNNY_VIDEO_URL => Http::response(['message' => 'Not found'], 404)]);

    app(BunnyStreamClient::class)->videoLength('video-1');
})->throws(VideoNotFoundException::class);

it('rejects a response without a valid length', function (mixed $length): void {
    Http::fake([BUNNY_VIDEO_URL => Http::response(['guid' => 'video-1', 'length' => $length])]);

    app(BunnyStreamClient::class)->videoLength('video-1');
})->with([null, '95', -1])->throws(UnexpectedResponseException::class);

it('lets the job retry a server error', function (): void {
    Http::fake([BUNNY_VIDEO_URL => Http::response('Bad gateway', 502)]);

    app(BunnyStreamClient::class)->videoLength('video-1');
})->throws(RequestException::class);

it('knows when Bunny is not configured', function (): void {
    config(['services.bunny_stream.api_key' => null]);

    expect(app(BunnyStreamClient::class)->isConfigured())->toBeFalse();
});

it('gives up for a few hours at most', function (): void {
    $this->freezeTime();

    $job = new SyncVideoDuration(new class extends Model {}, 'video-1');

    expect($job->retryUntil()->getTimestamp())->toBe(now()->addHours(6)->getTimestamp());
});

<?php

declare(strict_types=1);

use App\Jobs\SyncVideoDuration;
use App\Support\BunnyStream\BunnyStreamClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    config([
        'services.bunny_stream.library_id' => '1234',
        'services.bunny_stream.api_key' => 'secret-key',
    ]);
    Http::preventStrayRequests();
});

it('queues a length lookup when a video is set, and clears the old length', function (): void {
    $recipe = Recipe::factory()->create(['video_id' => 'old-video', 'video_duration' => 40]);
    Queue::fake();

    $recipe->update(['video_id' => 'new-video']);

    expect($recipe->video_duration)->toBeNull();
    Queue::assertPushed(SyncVideoDuration::class, fn (SyncVideoDuration $job): bool => $job->videoId === 'new-video'
        && $job->video->is($recipe));
});

it('does not queue a lookup when the video is unchanged, removed or given with its length', function (Closure $change): void {
    $recipe = Recipe::factory()->create(['video_id' => 'video-1', 'video_duration' => 40]);
    Queue::fake();

    $change($recipe);

    Queue::assertNothingPushed();
})->with([
    'unchanged' => fn () => fn (Recipe $recipe) => $recipe->update(['cook_minutes' => 15]),
    'removed' => fn () => fn (Recipe $recipe) => $recipe->update(['video_id' => null]),
    'with length' => fn () => fn (Recipe $recipe) => $recipe->update(['video_id' => 'video-2', 'video_duration' => 50]),
]);

it('does not queue a lookup while Bunny is not configured', function (): void {
    config(['services.bunny_stream.api_key' => null]);
    Queue::fake();

    Recipe::factory()->create(['video_id' => 'video-1']);

    Queue::assertNothingPushed();
});

it('stores the length Bunny reports', function (): void {
    Http::fake(['video.bunnycdn.com/*' => Http::response(['length' => 95])]);

    $recipe = Recipe::factory()->create(['video_id' => 'video-1']);

    expect($recipe->fresh()->video_duration)->toBe(95);
});

it('checks again later while Bunny is still encoding', function (): void {
    Queue::fake();
    $recipe = Recipe::factory()->create(['video_id' => 'video-1']);
    Http::fake(['video.bunnycdn.com/*' => Http::response(['length' => 0])]);

    $job = (new SyncVideoDuration($recipe, 'video-1'))->withFakeQueueInteractions();
    $job->handle(app(BunnyStreamClient::class));

    $job->assertReleased(60);
    expect($recipe->fresh()->video_duration)->toBeNull();
});

it('fails at once for a video Bunny does not know', function (): void {
    Queue::fake();
    $recipe = Recipe::factory()->create(['video_id' => 'video-1']);
    Http::fake(['video.bunnycdn.com/*' => Http::response([], 404)]);

    $job = (new SyncVideoDuration($recipe, 'video-1'))->withFakeQueueInteractions();
    $job->handle(app(BunnyStreamClient::class));

    $job->assertFailed();
});

it('does nothing when the video changed before the job ran', function (): void {
    Queue::fake();
    $recipe = Recipe::factory()->create(['video_id' => 'video-2']);

    (new SyncVideoDuration($recipe, 'video-1'))->handle(app(BunnyStreamClient::class));

    Http::assertNothingSent();
    expect($recipe->fresh()->video_duration)->toBeNull();
});

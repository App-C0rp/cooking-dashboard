<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Modules\Explore\Models\Reel;
use Modules\Recipe\Models\Recipe;

it('lists active reels of published recipes in their sort order', function (): void {
    $second = Reel::factory()->create(['sort_order' => 2]);
    $first = Reel::factory()->create(['sort_order' => 1]);
    Reel::factory()->inactive()->create();
    Reel::factory()->for(Recipe::factory())->create();
    Reel::factory()->create()->recipe->delete();

    $this->getJson('api/v1/reels')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$first->id, $second->id])
        ->assertJsonPath('meta.total', 2);
});

it('opens the reel of a free recipe', function (): void {
    $reel = Reel::factory()->for(Recipe::factory()->published()->free())->create([
        'video_path' => 'reels/koshari.mp4',
        'video_duration' => 45,
    ]);

    $this->getJson('api/v1/reels')
        ->assertOk()
        ->assertJsonPath('data.0.is_locked', false)
        ->assertJsonPath('data.0.video', ['url' => Storage::disk('public')->url('reels/koshari.mp4'), 'duration' => 45])
        ->assertJsonPath('data.0.recipe.id', $reel->recipe_id)
        ->assertJsonMissingPath('data.0.recipe.steps');
});

it('locks the reel of a paid recipe', function (): void {
    Reel::factory()->create(['video_path' => 'reels/koshari.mp4']);

    $this->getJson('api/v1/reels')
        ->assertOk()
        ->assertJsonPath('data.0.is_locked', true)
        ->assertJsonPath('data.0.video', null)
        ->assertJsonPath('data.0.recipe.is_locked', true);
});

it('lists reels in the same number of queries however many there are', function (): void {
    Reel::factory()->create();
    $queriesForOneReel = countQueries(fn () => $this->getJson('api/v1/reels')->assertOk());

    Reel::factory()->count(4)->create();

    expect(countQueries(fn () => $this->getJson('api/v1/reels')->assertJsonCount(5, 'data')))->toBe($queriesForOneReel);
});

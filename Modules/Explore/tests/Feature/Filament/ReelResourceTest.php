<?php

declare(strict_types=1);

use App\Jobs\SyncVideoDuration;
use App\Models\Admin;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Modules\Explore\Filament\Resources\Reels\Pages\CreateReel;
use Modules\Explore\Filament\Resources\Reels\Pages\EditReel;
use Modules\Explore\Filament\Resources\Reels\Pages\ListReels;
use Modules\Explore\Models\Reel;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

it('lists reels', function (): void {
    $reels = Reel::factory()->count(3)->create();

    Livewire::test(ListReels::class)
        ->assertOk()
        ->assertCanSeeTableRecords($reels);
});

it('creates an active reel and asks Bunny for its length', function (): void {
    config(['services.bunny_stream.library_id' => '1234', 'services.bunny_stream.api_key' => 'secret-key']);
    Queue::fake();
    $recipe = Recipe::factory()->published()->create();

    Livewire::test(CreateReel::class)
        ->fillForm(['recipe_id' => $recipe->id, 'video_id' => 'reel-video'])
        ->assertFormFieldIsDisabled('video_duration')
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Reel::query()->sole())
        ->recipe_id->toBe($recipe->id)
        ->video_id->toBe('reel-video')
        ->video_duration->toBeNull()
        ->is_active->toBeTrue();
    Queue::assertPushed(SyncVideoDuration::class, fn (SyncVideoDuration $job): bool => $job->videoId === 'reel-video');
});

it('hides a reel without deleting it', function (): void {
    $reel = Reel::factory()->create();

    Livewire::test(EditReel::class, ['record' => $reel->getRouteKey()])
        ->fillForm(['is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($reel->refresh()->is_active)->toBeFalse();
});

it('requires the recipe and the video', function (): void {
    Livewire::test(CreateReel::class)
        ->call('create')
        ->assertHasFormErrors(['recipe_id' => 'required', 'video_id' => 'required']);
});

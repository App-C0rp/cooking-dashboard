<?php

declare(strict_types=1);

use App\Enums\VideoSource;
use App\Models\Admin;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Explore\Filament\Resources\Reels\Pages\CreateReel;
use Modules\Explore\Filament\Resources\Reels\Pages\EditReel;
use Modules\Explore\Filament\Resources\Reels\Pages\ListReels;
use Modules\Explore\Models\Reel;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    Storage::fake('public');
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

it('lists reels', function (): void {
    $reels = Reel::factory()->count(3)->create();

    Livewire::test(ListReels::class)
        ->assertOk()
        ->assertCanSeeTableRecords($reels);
});

it('creates an active reel with a linked video', function (): void {
    Storage::disk('public')->put('reels/koshari.mp4', 'video');
    $recipe = Recipe::factory()->published()->create();

    Livewire::test(CreateReel::class)
        ->fillForm(['recipe_id' => $recipe->id, 'video_source' => VideoSource::Link, 'video_path' => 'reels/koshari.mp4', 'video_duration' => 30])
        ->assertFormFieldIsReadOnly('video_duration')
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Reel::query()->sole())
        ->recipe_id->toBe($recipe->id)
        ->video_path->toBe('reels/koshari.mp4')
        ->video_duration->toBe(30)
        ->is_active->toBeTrue();
});

it('hides a reel without deleting it', function (): void {
    $reel = Reel::factory()->create();
    Storage::disk('public')->put($reel->video_path, 'video');

    Livewire::test(EditReel::class, ['record' => $reel->getRouteKey()])
        ->fillForm(['is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($reel->refresh()->is_active)->toBeFalse();
});

it('requires the recipe and the video, whichever its source', function (VideoSource $source, string $videoField): void {
    Livewire::test(CreateReel::class)
        ->fillForm(['video_source' => $source])
        ->call('create')
        ->assertHasFormErrors(['recipe_id' => 'required', $videoField => 'required']);
})->with([
    'upload' => [VideoSource::Upload, 'video'],
    'link' => [VideoSource::Link, 'video_path'],
]);

it('refuses to save a reel whose linked file is gone', function (): void {
    $reel = Reel::factory()->create();

    Livewire::test(EditReel::class, ['record' => $reel->getRouteKey()])
        ->fillForm(['is_active' => false])
        ->call('save')
        ->assertHasFormErrors(['video_path']);
});

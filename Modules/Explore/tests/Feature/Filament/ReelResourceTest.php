<?php

declare(strict_types=1);

use App\Models\Admin;
use Livewire\Livewire;
use Modules\Explore\Filament\Resources\Reels\Pages\CreateReel;
use Modules\Explore\Filament\Resources\Reels\Pages\EditReel;
use Modules\Explore\Filament\Resources\Reels\Pages\ListReels;
use Modules\Explore\Models\Reel;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin');
});

it('lists reels', function (): void {
    $reels = Reel::factory()->count(3)->create();

    Livewire::test(ListReels::class)
        ->assertOk()
        ->assertCanSeeTableRecords($reels);
});

it('creates an active reel', function (): void {
    $recipe = Recipe::factory()->published()->create();

    Livewire::test(CreateReel::class)
        ->fillForm(['recipe_id' => $recipe->id, 'video_id' => 'reel-video', 'video_duration' => 45])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Reel::query()->sole())
        ->recipe_id->toBe($recipe->id)
        ->video_id->toBe('reel-video')
        ->video_duration->toBe(45)
        ->is_active->toBeTrue();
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

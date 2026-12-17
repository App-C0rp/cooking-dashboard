<?php

declare(strict_types=1);

use App\Models\Admin;
use Filament\Actions\ForceDeleteAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Explore\Models\DailyIdea;
use Modules\Recipe\Filament\Resources\Recipes\Pages\EditRecipe;
use Modules\Recipe\Models\Recipe;

beforeEach(function (): void {
    Storage::fake('public');
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
});

it('refuses to delete for good a recipe used as a daily idea, and keeps its image', function (): void {
    $recipe = Recipe::factory()->published()->create();
    $recipe->addMedia(UploadedFile::fake()->image('dish.webp'))->toMediaCollection(Recipe::IMAGE_COLLECTION);
    DailyIdea::factory()->for($recipe)->create();
    $recipe->delete();

    Livewire::test(EditRecipe::class, ['record' => $recipe->getRouteKey()])
        ->callAction(ForceDeleteAction::class)
        ->assertNotified(__('dashboard.delete_blocked.title'));

    $recipe = Recipe::withTrashed()->find($recipe->id);

    expect($recipe)->not->toBeNull()
        ->and($recipe->getFirstMedia(Recipe::IMAGE_COLLECTION))->not->toBeNull();
    Storage::disk('public')->assertExists($recipe->getFirstMedia(Recipe::IMAGE_COLLECTION)->getPathRelativeToRoot());
});

it('still moves a recipe used as a daily idea to the trash', function (): void {
    $recipe = Recipe::factory()->published()->create();
    DailyIdea::factory()->for($recipe)->create();

    expect($recipe->delete())->toBeTrue()
        ->and($recipe->trashed())->toBeTrue();
});

it('deletes for good a recipe that no daily idea uses', function (): void {
    $recipe = Recipe::factory()->published()->create();

    expect($recipe->forceDelete())->toBeTrue()
        ->and(Recipe::withTrashed()->find($recipe->id))->toBeNull();
});

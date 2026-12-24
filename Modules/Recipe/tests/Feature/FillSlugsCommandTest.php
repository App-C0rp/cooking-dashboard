<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Modules\Recipe\Models\Meal;
use Modules\Recipe\Models\Tag;

/**
 * A tag as production has it before this change: spatie wrote its slug as json, one slug per locale.
 *
 * @param  array<string, string>  $oldSlugs
 */
function tagWithOldSlug(string $arabicName, array $oldSlugs): Tag
{
    $tag = Tag::create(['name' => ['ar' => $arabicName], 'slug' => 'placeholder-'.fake()->unique()->numberBetween()]);
    DB::table('tags')->where('id', $tag->id)->update(['slug' => json_encode($oldSlugs)]);

    return $tag;
}

it('turns old json tag slugs into one slug, English first', function (): void {
    $withEnglish = tagWithOldSlug('شيف لينا', ['ar' => 'shyf-lyna', 'en' => 'chef-lina']);
    $arabicOnly = tagWithOldSlug('مميز', ['ar' => 'mmyz']);

    $this->artisan('recipe:fill-slugs')->assertSuccessful();

    expect($withEnglish->refresh()->slug)->toBe('chef-lina')
        ->and($arabicOnly->refresh()->slug)->toBe('mmyz');
});

it('gives a converted tag a free slug when its own is taken', function (): void {
    Tag::create(['name' => ['ar' => 'لينا'], 'slug' => 'chef-lina']);
    $old = tagWithOldSlug('شيف لينا', ['en' => 'chef-lina']);

    $this->artisan('recipe:fill-slugs')->assertSuccessful();

    expect($old->refresh()->slug)->toBe('chef-lina-2');
});

it('gives meals without a slug one from their name', function (): void {
    $meal = Meal::factory()->create(['name' => ['ar' => 'فطار', 'en' => 'Iftar']]);
    DB::table('meals')->where('id', $meal->id)->update(['slug' => null]);

    $this->artisan('recipe:fill-slugs')->assertSuccessful();

    expect($meal->refresh()->slug)->toBe('iftar');
});

it('changes nothing on a second run', function (): void {
    $tag = Tag::create(['name' => ['ar' => 'شيف لينا'], 'slug' => 'lina']);
    $meal = Meal::factory()->create(['slug' => 'suhoor']);

    $this->artisan('recipe:fill-slugs')->assertSuccessful();
    $this->artisan('recipe:fill-slugs')->assertSuccessful();

    expect($tag->refresh()->slug)->toBe('lina')
        ->and($meal->refresh()->slug)->toBe('suhoor');
});

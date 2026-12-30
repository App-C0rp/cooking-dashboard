<?php

declare(strict_types=1);

use Modules\Recipe\Models\Tag;

it('lists every tag, oldest first, with its slug and name', function (): void {
    Tag::create(['name' => ['ar' => 'شيف لينا', 'en' => 'Chef Lina'], 'slug' => 'lina']);
    Tag::create(['name' => ['ar' => 'مميز', 'en' => 'Special'], 'slug' => 'special']);

    $this->getJson('api/v1/tags', ['Accept-Language' => 'ar'])
        ->assertOk()
        ->assertExactJsonStructure(['data' => ['*' => ['id', 'slug', 'name']]])
        ->assertJsonPath('data.*.slug', ['lina', 'special'])
        ->assertJsonPath('data.0.name', 'شيف لينا')
        ->assertJsonMissingPath('meta');
});

it('returns an empty list when there are no tags', function (): void {
    $this->getJson('api/v1/tags')->assertOk()->assertExactJson(['data' => []]);
});

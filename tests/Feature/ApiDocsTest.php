<?php

declare(strict_types=1);

function apiDocs(): array
{
    return test()->getJson('docs/api.json')->assertOk()->json();
}

it('documents every app endpoint', function (): void {
    expect(array_keys(apiDocs()['paths']))->toEqualCanonicalizing([
        '/ramadan', '/carousel', '/dish-types', '/meals', '/tags', '/recipes', '/recipes/{recipe}', '/favorites', '/favorites/{recipe}',
        '/auth/guest', '/auth/otp', '/auth/register', '/auth/sign-in', '/auth/sign-out', '/auth/me',
    ]);
});

it('documents which endpoints need a token', function (): void {
    $documentation = apiDocs();

    expect($documentation['security'])->toBe([['http' => []]])
        ->and($documentation['paths']['/favorites']['get'])->not->toHaveKey('security')
        ->and($documentation['paths']['/recipes']['get']['security'])->toBe([]);
});

it('documents the recipe filters', function (): void {
    $parameters = collect(apiDocs()['paths']['/recipes']['get']['parameters'])->pluck('name');

    expect($parameters)->toContain('tags', 'meal', 'upcoming_meal', 'dish_type', 'search', 'quick', 'has_video', 'featured', 'sort', 'per_page');
});

it('documents the v1 response shape, not the error shapes', function (): void {
    $responses = apiDocs()['paths'];
    $recipeList = $responses['/recipes']['get']['responses']['200']['content']['application/json']['schema'];

    expect($responses['/ramadan']['get']['responses']['200']['content']['application/json']['schema'])
        ->toMatchArray(['properties' => ['data' => ['$ref' => '#/components/schemas/RamadanCardResource']], 'required' => ['data']])
        ->and($recipeList['required'])->toBe(['data', 'meta'])
        ->and(array_keys($recipeList['properties']['meta']['properties']))->toEqualCanonicalizing(['current_page', 'per_page', 'total', 'last_page']);
});

it('documents translatable fields as text in the request\'s language', function (): void {
    $recipe = apiDocs()['components']['schemas']['RecipeResource']['properties'];

    expect($recipe['title'])->toBe(['type' => ['string', 'null']])
        ->and($recipe)->not->toHaveKey('translations');
});

it('documents the language header on every endpoint', function (): void {
    $operations = collect(apiDocs()['paths'])->flatMap(fn (array $path): array => array_values(array_intersect_key($path, array_flip(['get', 'post', 'put', 'patch', 'delete']))));

    expect($operations)->not->toBeEmpty()->each(fn ($operation) => $operation->parameters->toContain([
        'name' => 'Accept-Language',
        'in' => 'header',
        'description' => 'The language of every text in the response.',
        'schema' => ['type' => 'string', 'enum' => ['ar', 'en'], 'default' => 'ar'],
    ]));
});

it('shows the docs to everyone, also outside local', function (string $uri): void {
    $this->app['env'] = 'production';

    $this->get($uri)->assertOk();
})->with(['docs/api', 'docs/api.json']);

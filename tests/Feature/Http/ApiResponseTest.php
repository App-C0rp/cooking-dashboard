<?php

use App\Enums\ErrorCode;
use App\Http\Responses\V1\ApiResponse;
use App\Models\Admin;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

it('returns a resource as data', function () {
    Route::get('api/testing/resource', fn () => ApiResponse::make(JsonResource::make(['id' => 7, 'name' => 'Koshari'])));

    $this->getJson('api/testing/resource')
        ->assertOk()
        ->assertExactJson(['data' => ['id' => 7, 'name' => 'Koshari']]);
});

it('always returns data, even when it is empty', function (mixed $data, string $json) {
    Route::get('api/testing/empty', fn () => ApiResponse::make($data));

    expect($this->getJson('api/testing/empty')->assertOk()->getContent())->toBe($json);
})->with([
    'null' => [null, '{"data":null}'],
    'empty list' => [[], '{"data":[]}'],
    'zero' => [0, '{"data":0}'],
]);

it('returns only the new id after a store', function () {
    Route::post('api/testing/store', fn () => ApiResponse::make(['id' => 7], Response::HTTP_CREATED));

    $this->postJson('api/testing/store')
        ->assertCreated()
        ->assertExactJson(['data' => ['id' => 7]]);
});

it('returns a translated message and empty data after a write', function (string $locale, string $message) {
    Route::put('api/testing/update', fn () => ApiResponse::message());

    $this->putJson('api/testing/update', [], ['Accept-Language' => $locale])
        ->assertOk()
        ->assertExactJson(['message' => $message, 'data' => null]);
})->with([
    'arabic' => ['ar', 'تم بنجاح.'],
    'english' => ['en', 'Done.'],
]);

it('returns a paginated list with only the v1 meta keys', function () {
    Admin::factory()->count(3)->create();
    Route::get('api/testing/paginated', fn () => ApiResponse::make(JsonResource::collection(Admin::query()->select('id')->paginate(2))));

    $this->getJson('api/testing/paginated')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonMissingPath('links')
        ->assertExactJsonStructure(['data' => [['id'], ['id']], 'meta' => ['current_page', 'per_page', 'total', 'last_page']])
        ->assertJsonPath('meta', ['current_page' => 1, 'per_page' => 2, 'total' => 3, 'last_page' => 2]);
});

it('returns an error with its code and the request id', function () {
    Route::get('api/testing/error', fn () => ApiResponse::error(ErrorCode::Conflict, 'Recipe is not published yet.'));

    $response = $this->getJson('api/testing/error');

    $response->assertConflict()
        ->assertExactJsonStructure(['message', 'error' => ['code', 'request_id']])
        ->assertJsonPath('message', 'Recipe is not published yet.')
        ->assertJsonPath('error.code', 'conflict')
        ->assertHeader('X-Request-Id', $response->json('error.request_id'));

    expect(Str::isUuid($response->json('error.request_id')))->toBeTrue();
});

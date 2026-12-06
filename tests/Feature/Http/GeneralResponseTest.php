<?php

use App\Http\Responses\V1\GeneralResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

it('returns a resource as data', function () {
    Route::get('api/testing/resource', fn () => GeneralResponse::make(JsonResource::make(['id' => 7, 'name' => 'Koshari'])));

    $this->getJson('api/testing/resource')
        ->assertOk()
        ->assertExactJson(['data' => ['id' => 7, 'name' => 'Koshari']]);
});

it('returns only the new id after a store', function () {
    Route::post('api/testing/store', fn () => GeneralResponse::make(['id' => 7], statusCode: Response::HTTP_CREATED));

    $this->postJson('api/testing/store')
        ->assertCreated()
        ->assertExactJson(['data' => ['id' => 7]]);
});

it('returns a success message after an update', function () {
    Route::put('api/testing/update', fn () => GeneralResponse::successMessage());

    $this->putJson('api/testing/update')
        ->assertOk()
        ->assertExactJson(['message' => GeneralResponse::SUCCESS_MESSAGE]);
});

it('returns only a message for an error', function () {
    Route::get('api/testing/error', fn () => GeneralResponse::errorMessage('Recipe is not published yet.', Response::HTTP_CONFLICT));

    $this->getJson('api/testing/error')
        ->assertConflict()
        ->assertExactJson(['message' => 'Recipe is not published yet.']);
});

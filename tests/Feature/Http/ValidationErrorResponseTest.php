<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    Route::post('api/testing/validation', fn () => Validator::make(request()->all(), [
        'name' => ['required'],
        'minutes' => ['required', 'integer'],
        'servings' => ['required', 'integer'],
    ])->validate());
});

it('returns the first error as the message and counts the rest', function () {
    $response = $this->postJson('api/testing/validation', [], ['Accept-Language' => 'en']);

    $response->assertUnprocessable()
        ->assertJsonPath('message', __('validation.required', ['attribute' => __('validation.attributes.name', [], 'en')], 'en').' (and 2 more errors)')
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['request_id']])
        ->assertJsonValidationErrors(['name', 'minutes', 'servings']);
});

it('returns only the error when there is one', function () {
    $response = $this->postJson('api/testing/validation', ['name' => 'Koshari', 'minutes' => 20], ['Accept-Language' => 'en']);

    $response->assertUnprocessable()
        ->assertJsonPath('message', 'The servings field is required.');
});

it('answers in Arabic when the client asks for it', function () {
    $response = $this->postJson('api/testing/validation', ['minutes' => 20, 'servings' => 2], ['Accept-Language' => 'ar']);

    $response->assertUnprocessable()
        ->assertJsonPath('message', __('validation.required', ['attribute' => __('validation.attributes.name', [], 'ar')], 'ar'));
});

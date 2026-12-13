<?php

use App\Models\Admin;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

it('answers a framework error with its code and a translated message', function (string $method, string $uri, int $status, string $code) {
    Route::middleware('api')->group(function () {
        Route::get('api/testing/admins/{admin}', fn (Admin $admin) => $admin->id);
        Route::get('api/testing/private', fn () => 'secret')->middleware('auth:sanctum');
        Route::get('api/testing/forbidden', fn () => Gate::authorize('never'));
        Route::get('api/testing/broken', fn () => throw new RuntimeException('SQLSTATE secret details'));
    });

    $response = $this->json($method, $uri, [], ['Accept-Language' => 'en']);

    $response->assertStatus($status)
        ->assertExactJsonStructure(['message', 'error' => ['code', 'request_id']])
        ->assertJsonPath('error.code', $code)
        ->assertJsonPath('message', __("errors.{$code}", [], 'en'));
})->with([
    'unknown route' => ['GET', 'api/testing/nothing-here', 404, 'not_found'],
    'unknown id in the path' => ['GET', 'api/testing/admins/999', 404, 'not_found'],
    'wrong method' => ['POST', 'api/testing/admins/1', 405, 'method_not_allowed'],
    'guest' => ['GET', 'api/testing/private', 401, 'unauthenticated'],
    'denied' => ['GET', 'api/testing/forbidden', 403, 'forbidden'],
    'server error' => ['GET', 'api/testing/broken', 500, 'server_error'],
]);

it('keeps the message given to abort', function () {
    Route::get('api/testing/conflict', fn () => abort(409, 'Recipe is not published yet.'));

    $this->getJson('api/testing/conflict')
        ->assertConflict()
        ->assertJsonPath('message', 'Recipe is not published yet.')
        ->assertJsonPath('error.code', 'conflict');
});

it('tells a throttled client when to retry', function () {
    Route::get('api/testing/throttled', fn () => 'ok')->middleware('throttle:1,1');

    $this->getJson('api/testing/throttled')->assertOk();

    $this->getJson('api/testing/throttled', ['Accept-Language' => 'ar'])
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertJsonPath('error.code', 'too_many_requests')
        ->assertJsonPath('message', 'طلبات كثيرة، حاول بعد قليل.');
});

it('never shows the exception text of a server error', function () {
    Route::get('api/testing/broken', fn () => throw new RuntimeException('SQLSTATE secret details'));

    $this->getJson('api/testing/broken')
        ->assertInternalServerError()
        ->assertDontSee('SQLSTATE')
        ->assertJsonMissingPath('exception')
        ->assertJsonMissingPath('trace');
});

it('leaves errors outside the API alone', function () {
    $this->get('nothing-here')->assertNotFound()->assertDontSee('request_id');
});

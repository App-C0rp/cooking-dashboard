<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;

beforeEach(function (): void {
    config(['ramadan.start_date' => '2027-02-08', 'ramadan.days' => 30]);
});

it('returns the day, the upcoming meal and its time in UTC', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-02-10 15:00', 'Africa/Cairo'));

    $response = $this->getJson('api/v1/ramadan', ['Accept-Language' => 'ar'])
        ->assertOk()
        ->assertExactJsonStructure(['data' => ['is_ramadan', 'day', 'upcoming_meal' => ['value', 'label'], 'upcoming_meal_at']])
        ->assertJsonPath('data.is_ramadan', true)
        ->assertJsonPath('data.day', 3)
        ->assertJsonPath('data.upcoming_meal.value', 'iftar')
        ->assertJsonPath('data.upcoming_meal.label', 'الإفطار');

    $iftar = CarbonImmutable::parse($response->json('data.upcoming_meal_at'));

    expect($response->json('data.upcoming_meal_at'))->toEndWith('Z')
        ->and($iftar->setTimezone('Africa/Cairo')->format('Y-m-d H'))->toBe('2027-02-10 17');
});

it('counts down to suhoor after Maghrib', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-02-10 21:00', 'Africa/Cairo'));

    $this->getJson('api/v1/ramadan')
        ->assertOk()
        ->assertJsonPath('data.day', 4)
        ->assertJsonPath('data.upcoming_meal.value', 'suhoor');
});

it('says Ramadan is not on outside it', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 15:00', 'Africa/Cairo'));

    $this->getJson('api/v1/ramadan')
        ->assertOk()
        ->assertJsonPath('data.is_ramadan', false)
        ->assertJsonPath('data.day', null)
        ->assertJsonPath('data.upcoming_meal.value', 'iftar');
});

it('answers in English when asked', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-02-10 21:00', 'Africa/Cairo'));

    $this->getJson('api/v1/ramadan', ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.upcoming_meal.label', 'Suhoor');
});

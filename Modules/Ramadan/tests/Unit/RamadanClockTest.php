<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Ramadan\Enums\RamadanMeal;
use Modules\Ramadan\Support\RamadanClock;

beforeEach(function (): void {
    config(['ramadan.start_date' => '2027-02-08', 'ramadan.days' => 30]);
});

function cairo(string $moment): CarbonImmutable
{
    return CarbonImmutable::parse($moment, 'Africa/Cairo');
}

/**
 * Cairo's Fajr and Maghrib from the Egyptian General Authority for Survey's imsakiya for Ramadan 1448, as published by
 * Masrawy on 2026-12-08 (days 1, 10 and 29). The clock may differ by at most 2 minutes.
 */
it('matches the published Cairo times within 2 minutes', function (string $date, string $fajr, string $maghrib): void {
    $clock = RamadanClock::at(cairo("{$date} 12:00"));

    expect($clock->fajrOn(cairo($date))->diffInMinutes(cairo("{$date} {$fajr}"), absolute: true))->toBeLessThanOrEqual(2)
        ->and($clock->maghribOn(cairo($date))->diffInMinutes(cairo("{$date} {$maghrib}"), absolute: true))->toBeLessThanOrEqual(2);
})->with([
    'day 1' => ['2027-02-08', '05:13', '17:38'],
    'day 10' => ['2027-02-17', '05:06', '17:45'],
    'day 29' => ['2027-03-08', '04:47', '17:58'],
]);

it('counts down to iftar between Fajr and Maghrib', function (): void {
    $clock = RamadanClock::at(cairo('2027-02-10 15:00'));

    expect($clock->upcomingMeal())->toBe(RamadanMeal::Iftar)
        ->and($clock->upcomingMealAt()->equalTo($clock->maghribOn(cairo('2027-02-10'))))->toBeTrue()
        ->and($clock->day())->toBe(3);
});

it('counts down to the next Fajr after Maghrib, on the next day of Ramadan', function (): void {
    $clock = RamadanClock::at(cairo('2027-02-10 21:00'));

    expect($clock->upcomingMeal())->toBe(RamadanMeal::Suhoor)
        ->and($clock->upcomingMealAt()->equalTo($clock->fajrOn(cairo('2027-02-11'))))->toBeTrue()
        ->and($clock->day())->toBe(4);
});

it('counts down to this morning\'s Fajr after midnight', function (): void {
    $clock = RamadanClock::at(cairo('2027-02-11 01:00'));

    expect($clock->upcomingMeal())->toBe(RamadanMeal::Suhoor)
        ->and($clock->upcomingMealAt()->equalTo($clock->fajrOn(cairo('2027-02-11'))))->toBeTrue()
        ->and($clock->day())->toBe(4);
});

it('switches at the exact minute of Fajr and of Maghrib', function (): void {
    $fajr = RamadanClock::at(cairo('2027-02-10 12:00'))->fajrOn(cairo('2027-02-10'));
    $maghrib = RamadanClock::at(cairo('2027-02-10 12:00'))->maghribOn(cairo('2027-02-10'));

    expect(RamadanClock::at($fajr->subSecond())->upcomingMeal())->toBe(RamadanMeal::Suhoor)
        ->and(RamadanClock::at($fajr)->upcomingMeal())->toBe(RamadanMeal::Iftar)
        ->and(RamadanClock::at($maghrib->subSecond())->upcomingMeal())->toBe(RamadanMeal::Iftar)
        ->and(RamadanClock::at($maghrib)->upcomingMeal())->toBe(RamadanMeal::Suhoor);
});

it('knows the first and last days of Ramadan, and the days around them', function (string $moment, ?int $day): void {
    $clock = RamadanClock::at(cairo($moment));

    expect($clock->day())->toBe($day)
        ->and($clock->isRamadan())->toBe($day !== null);
})->with([
    'the afternoon before' => ['2027-02-07 15:00', null],
    'the night before: the first suhoor' => ['2027-02-07 21:00', 1],
    'day 1' => ['2027-02-08 12:00', 1],
    'day 30' => ['2027-03-09 12:00', 30],
    'the night after day 30' => ['2027-03-09 21:00', null],
    'the day after' => ['2027-03-10 12:00', null],
]);

it('follows a 29-day Ramadan from config', function (): void {
    config(['ramadan.days' => 29]);

    expect(RamadanClock::at(cairo('2027-03-08 12:00'))->day())->toBe(29)
        ->and(RamadanClock::at(cairo('2027-03-09 12:00'))->isRamadan())->toBeFalse();
});

it('is not Ramadan when no start date is set, but still knows the next meal', function (): void {
    config(['ramadan.start_date' => null]);

    $clock = RamadanClock::at(cairo('2027-02-10 15:00'));

    expect($clock->isRamadan())->toBeFalse()
        ->and($clock->day())->toBeNull()
        ->and($clock->upcomingMeal())->toBe(RamadanMeal::Iftar);
});

it('uses Cairo time whatever the moment\'s time zone', function (): void {
    $utcAfternoon = RamadanClock::at(CarbonImmutable::parse('2027-02-10 13:00', 'UTC'));
    $utcAfterMidnightInCairo = RamadanClock::at(CarbonImmutable::parse('2027-02-10 22:30', 'UTC'));

    expect($utcAfternoon->upcomingMeal())->toBe(RamadanMeal::Iftar)
        ->and($utcAfternoon->upcomingMealAt()->equalTo($utcAfternoon->maghribOn(cairo('2027-02-10'))))->toBeTrue()
        ->and($utcAfterMidnightInCairo->upcomingMeal())->toBe(RamadanMeal::Suhoor)
        ->and($utcAfterMidnightInCairo->day())->toBe(4);
});

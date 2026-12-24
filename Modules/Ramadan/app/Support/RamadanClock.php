<?php

declare(strict_types=1);

namespace Modules\Ramadan\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use IslamicNetwork\PrayerTimes\Method;
use IslamicNetwork\PrayerTimes\PrayerTimes;
use Modules\Ramadan\Enums\RamadanMeal;

/**
 * Cairo's prayer clock at one moment: the upcoming meal (iftar from Fajr until Maghrib, suhoor from Maghrib until
 * the next Fajr), its time, and the day of Ramadan of the fast the user is heading into. The Ramadan card and the
 * recipe list's `upcoming_meal` filter both read it, so they always agree.
 *
 * Times come from islamic-network/prayer-times with the Egyptian General Authority for Survey's method; they match its
 * published Cairo imsakiya to within a minute.
 */
class RamadanClock
{
    private readonly CarbonImmutable $moment;

    /**
     * @var array<string, array<string, string>> prayer times by date (`Y-m-d`), memoized for this moment
     */
    private array $timesByDate = [];

    private function __construct(CarbonInterface $moment)
    {
        $this->moment = CarbonImmutable::instance($moment)->setTimezone(self::timezone());
    }

    /**
     * The clock at a moment, now by default.
     */
    public static function at(?CarbonInterface $moment = null): self
    {
        return new self($moment ?? CarbonImmutable::now());
    }

    public function upcomingMeal(): RamadanMeal
    {
        return $this->isFasting() ? RamadanMeal::Iftar : RamadanMeal::Suhoor;
    }

    /**
     * When the upcoming meal is due: today's Maghrib for iftar; the next Fajr for suhoor.
     */
    public function upcomingMealAt(): CarbonImmutable
    {
        return $this->isFasting() ? $this->maghribOn($this->today()) : $this->fajrOn($this->fastDate());
    }

    /**
     * The day of Ramadan (1 to `ramadan.days`) of the fast the user is heading into, or `null` outside Ramadan.
     */
    public function day(): ?int
    {
        $startDate = config('ramadan.start_date');

        if (blank($startDate)) {
            return null;
        }

        $day = (int) CarbonImmutable::parse($startDate, self::timezone())->diffInDays($this->fastDate(), absolute: false) + 1;

        return $day >= 1 && $day <= (int) config('ramadan.days') ? $day : null;
    }

    public function isRamadan(): bool
    {
        return $this->day() !== null;
    }

    public function fajrOn(CarbonInterface $date): CarbonImmutable
    {
        return $this->prayerTimeOn($date, PrayerTimes::FAJR);
    }

    public function maghribOn(CarbonInterface $date): CarbonImmutable
    {
        return $this->prayerTimeOn($date, PrayerTimes::MAGHRIB);
    }

    /**
     * Between Fajr and Maghrib today.
     */
    private function isFasting(): bool
    {
        return $this->moment->greaterThanOrEqualTo($this->fajrOn($this->today()))
            && $this->moment->lessThan($this->maghribOn($this->today()));
    }

    /**
     * The date of the fast the user is heading into: today until Maghrib, then tomorrow.
     */
    private function fastDate(): CarbonImmutable
    {
        return $this->moment->lessThan($this->maghribOn($this->today())) ? $this->today() : $this->today()->addDay();
    }

    private function today(): CarbonImmutable
    {
        return $this->moment->startOfDay();
    }

    private function prayerTimeOn(CarbonInterface $date, string $prayer): CarbonImmutable
    {
        $day = CarbonImmutable::instance($date)->setTimezone(self::timezone())->startOfDay();

        $this->timesByDate[$day->toDateString()] ??= (new PrayerTimes(Method::METHOD_EGYPT))->getTimes(
            $day->toDateTime(),
            config('ramadan.latitude'),
            config('ramadan.longitude'),
            format: PrayerTimes::TIME_FORMAT_ISO8601,
        );

        return CarbonImmutable::parse($this->timesByDate[$day->toDateString()][$prayer]);
    }

    private static function timezone(): string
    {
        return config('app.local_timezone');
    }
}

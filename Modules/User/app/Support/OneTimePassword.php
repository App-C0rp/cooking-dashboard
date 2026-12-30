<?php

declare(strict_types=1);

namespace Modules\User\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The code that confirms a phone number. It is kept hashed in the cache, works once, and stops working after
 * `MINUTES_VALID` or `MAX_ATTEMPTS` wrong tries. A new code replaces the last one.
 */
class OneTimePassword
{
    public const int LENGTH = 6;

    public const int MINUTES_VALID = 5;

    public const int MAX_ATTEMPTS = 5;

    private const int LOCK_SECONDS = 10;

    public function issue(string $phone): string
    {
        $code = str_pad((string) random_int(0, 10 ** self::LENGTH - 1), self::LENGTH, '0', STR_PAD_LEFT);

        Cache::put(self::codeKey($phone), Hash::make($code), now()->addMinutes(self::MINUTES_VALID));
        RateLimiter::clear(self::attemptsKey($phone));

        return $code;
    }

    /**
     * Whether the code is right; a right code can't be used again. Locked per phone, so parallel requests can't
     * use one code twice or try more codes than allowed.
     */
    public function redeem(string $phone, string $code): bool
    {
        return Cache::lock("user:otp-lock:{$phone}", self::LOCK_SECONDS)
            ->block(self::LOCK_SECONDS, fn (): bool => $this->check($phone, $code));
    }

    private function check(string $phone, string $code): bool
    {
        if (RateLimiter::tooManyAttempts(self::attemptsKey($phone), self::MAX_ATTEMPTS)) {
            return false;
        }

        RateLimiter::hit(self::attemptsKey($phone), self::MINUTES_VALID * 60);

        if (! Hash::check($code, (string) Cache::get(self::codeKey($phone)))) {
            return false;
        }

        Cache::forget(self::codeKey($phone));

        return true;
    }

    private static function codeKey(string $phone): string
    {
        return "user:otp:{$phone}";
    }

    private static function attemptsKey(string $phone): string
    {
        return "user:otp-attempts:{$phone}";
    }
}

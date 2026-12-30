<?php

declare(strict_types=1);

namespace Modules\User\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Modules\User\Exceptions\InvalidOneTimePasswordException;

/**
 * The code that confirms a phone number. It is kept hashed in the cache, works once, and stops working after
 * `MINUTES_VALID` or `MAX_ATTEMPTS` tries. A new code replaces the last one.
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
     * Runs the action if the code is right, then uses the code up. When the action throws, the code still works, so
     * a user sent from signing in to registering, or back, doesn't need a new one. Locked per phone, so parallel
     * requests can't use one code twice or try more codes than allowed.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $action
     * @return TResult
     *
     * @throws InvalidOneTimePasswordException
     */
    public function redeem(string $phone, string $code, Closure $action): mixed
    {
        return Cache::lock("user:otp-lock:{$phone}", self::LOCK_SECONDS)->block(self::LOCK_SECONDS, function () use ($phone, $code, $action): mixed {
            throw_unless($this->isRight($phone, $code), InvalidOneTimePasswordException::class);

            $result = $action();
            Cache::forget(self::codeKey($phone));

            return $result;
        });
    }

    private function isRight(string $phone, string $code): bool
    {
        if (RateLimiter::tooManyAttempts(self::attemptsKey($phone), self::MAX_ATTEMPTS)) {
            return false;
        }

        RateLimiter::hit(self::attemptsKey($phone), self::MINUTES_VALID * 60);

        return Hash::check($code, (string) Cache::get(self::codeKey($phone)));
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

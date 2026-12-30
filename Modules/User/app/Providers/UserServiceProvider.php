<?php

declare(strict_types=1);

namespace Modules\User\Providers;

use App\Support\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Modules\User\Support\EgyptianMobileNumber;

/**
 * User: the app's users (`App\Models\User`). A guest is a user without a phone number, known only by a token; a
 * registered user has a name and a phone number confirmed with a one-time code.
 *
 * Tier 2 (workflow): registering and signing in check a code; registering turns a guest into the registered user, and
 * signing in merges the guest into the account (`GuestSignedIn`). It depends on no other module.
 */
class UserServiceProvider extends ModuleServiceProvider
{
    /**
     * Many phones share one address on a mobile network, so the limits per address are generous.
     */
    private const int REQUESTS_PER_MINUTE_PER_ADDRESS = 60;

    private const int CODES_PER_HOUR_PER_PHONE = 5;

    protected string $name = 'User';

    protected string $nameLower = 'user';

    /**
     * @var array<int, class-string>
     */
    protected array $providers = [
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        $this->configureRateLimits();
    }

    private function configureRateLimits(): void
    {
        RateLimiter::for('user-auth', fn (Request $request): Limit => self::limitPerAddress($request));

        RateLimiter::for('user-otp', function (Request $request): array {
            $phone = EgyptianMobileNumber::normalize($request->input('phone'));

            if ($phone === null) {
                return [self::limitPerAddress($request)];
            }

            return [
                self::limitPerAddress($request),
                Limit::perMinute(1)->by("minute:{$phone}"),
                Limit::perHour(self::CODES_PER_HOUR_PER_PHONE)->by("hour:{$phone}"),
            ];
        });
    }

    private static function limitPerAddress(Request $request): Limit
    {
        return Limit::perMinute(self::REQUESTS_PER_MINUTE_PER_ADDRESS)->by("address:{$request->ip()}");
    }
}

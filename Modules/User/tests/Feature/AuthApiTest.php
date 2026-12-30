<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\PersonalAccessToken;
use Modules\User\Events\GuestSignedIn;
use Modules\User\Notifications\OneTimePasswordNotification;
use Modules\User\Support\OneTimePassword;
use Modules\User\Support\SmsChannel;

const PHONE = '+201012345678';

function signIn(array $input = [], ?string $token = null): Illuminate\Testing\TestResponse
{
    auth()->forgetGuards();

    return test()->withHeaders($token === null ? [] : ['Authorization' => "Bearer {$token}"])
        ->postJson('api/v1/auth/sign-in', ['name' => 'Mona', 'phone' => PHONE, ...$input]);
}

function issueCode(): string
{
    return app(OneTimePassword::class)->issue(PHONE);
}

describe('guest', function (): void {
    it('creates a guest whose token works', function (): void {
        $response = $this->postJson('api/v1/auth/guest')
            ->assertCreated()
            ->assertJsonPath('data.name', null)
            ->assertJsonPath('data.phone', null)
            ->assertJsonPath('data.is_guest', true);

        $this->withToken($response->json('data.token'))
            ->getJson('api/v1/auth/me')
            ->assertOk()
            ->assertExactJson(['data' => ['id' => $response->json('data.id'), 'name' => null, 'phone' => null, 'is_guest' => true]]);
    });
});

describe('one-time code', function (): void {
    it('texts a code to the number, however it was typed', function (string $typed): void {
        Notification::fake();

        $this->postJson('api/v1/auth/otp', ['phone' => $typed])->assertOk()->assertJsonPath('data', null);

        Notification::assertSentOnDemand(
            OneTimePasswordNotification::class,
            fn (OneTimePasswordNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes === [SmsChannel::class => PHONE]
                && preg_match('/^\d{6}$/', $notification->code) === 1,
        );
    })->with(['01012345678', '+20 101 234 5678', '00201012345678', '٠١٠١٢٣٤٥٦٧٨']);

    it('refuses anything but an Egyptian mobile number', function (mixed $phone): void {
        Notification::fake();

        $this->postJson('api/v1/auth/otp', ['phone' => $phone])->assertUnprocessable()->assertJsonValidationErrors('phone');

        Notification::assertNothingSent();
    })->with(['missing' => [null], 'text' => ['mona'], 'too short' => ['0101234'], 'landline' => ['0223456789'], 'Saudi' => ['+966512345678'], 'a list' => [['01012345678']]]);

    it('sends one code a minute per number, however it is typed', function (): void {
        Notification::fake();
        $this->postJson('api/v1/auth/otp', ['phone' => '01012345678'])->assertOk();

        $this->postJson('api/v1/auth/otp', ['phone' => PHONE])->assertTooManyRequests();
        $this->postJson('api/v1/auth/otp', ['phone' => '01112345678'])->assertOk();

        $this->travel(61)->seconds();
        $this->postJson('api/v1/auth/otp', ['phone' => PHONE])->assertOk();
    });

    it('sends five codes an hour per number', function (): void {
        Notification::fake();

        foreach (range(1, 5) as $ignored) {
            $this->postJson('api/v1/auth/otp', ['phone' => PHONE])->assertOk();
            $this->travel(61)->seconds();
        }

        $this->postJson('api/v1/auth/otp', ['phone' => PHONE])->assertTooManyRequests();
    });

    it('writes the message to the log until there is an SMS provider', function (): void {
        Log::shouldReceive('info')->once()->withArgs(fn (string $message, array $context): bool => $context['to'] === PHONE);

        $this->postJson('api/v1/auth/otp', ['phone' => PHONE])->assertOk();
    });

    it('fails in production instead of logging the code', function (): void {
        $this->app['env'] = 'production';
        Log::spy();

        $this->postJson('api/v1/auth/otp', ['phone' => PHONE])->assertInternalServerError();

        Log::shouldNotHaveReceived('info');
    });
});

describe('sign in', function (): void {
    it('registers a new number and returns a token', function (): void {
        $response = signIn(['phone' => '01012345678', 'code' => issueCode()])
            ->assertOk()
            ->assertJson(['data' => ['name' => 'Mona', 'phone' => PHONE, 'is_guest' => false]]);

        $this->withToken($response->json('data.token'))->getJson('api/v1/auth/me')->assertOk()->assertJsonPath('data.phone', PHONE);
        expect(User::query()->count())->toBe(1);
    });

    it('signs in to the existing account and takes the new name', function (): void {
        $user = User::factory()->create(['name' => 'Old', 'phone' => PHONE]);

        signIn(['code' => issueCode()])->assertOk()->assertJson(['data' => ['id' => $user->id, 'name' => 'Mona']]);

        expect(User::query()->count())->toBe(1);
    });

    it('turns the guest into the registered user and replaces the guest\'s token', function (): void {
        Event::fake([GuestSignedIn::class]);
        $guest = User::factory()->guest()->create();
        $guestToken = $guest->issueToken();

        signIn(['code' => issueCode()], $guestToken)->assertOk()->assertJson(['data' => ['id' => $guest->id, 'is_guest' => false]]);

        Event::assertNotDispatched(GuestSignedIn::class);
        expect(PersonalAccessToken::findToken($guestToken))->toBeNull();
    });

    it('merges the guest into the account that already has the number', function (): void {
        Event::fake([GuestSignedIn::class]);
        $user = User::factory()->create(['phone' => PHONE]);
        $guest = User::factory()->guest()->create();
        $guestToken = $guest->issueToken();

        signIn(['code' => issueCode()], $guestToken)->assertOk()->assertJsonPath('data.id', $user->id);

        Event::assertDispatched(fn (GuestSignedIn $event): bool => $event->guest->is($guest) && $event->user->is($user));
        expect($guest->fresh())->toBeNull()
            ->and(PersonalAccessToken::findToken($guestToken))->toBeNull();
    });

    it('leaves a registered user alone when someone signs in with another number on their phone', function (): void {
        $other = User::factory()->create(['name' => 'Other']);

        signIn(['code' => issueCode()], $other->issueToken())->assertOk();

        expect($other->fresh()->name)->toBe('Other')
            ->and($other->tokens()->count())->toBe(1)
            ->and(User::query()->count())->toBe(2);
    });

    it('refuses a wrong code and changes nothing', function (): void {
        $code = issueCode();

        signIn(['code' => $code === '000000' ? '111111' : '000000'])
            ->assertBadRequest()
            ->assertJsonPath('error.code', 'bad_request');

        expect(User::query()->count())->toBe(0);
    });

    it('refuses a code when none was sent, and one sent to another number', function (): void {
        signIn(['code' => '123456'])->assertBadRequest();
        signIn(['phone' => '01112345678', 'code' => issueCode()])->assertBadRequest();
    });

    it('takes a code once', function (): void {
        $code = issueCode();

        signIn(['code' => $code])->assertOk();
        signIn(['code' => $code])->assertBadRequest();
    });

    it('refuses an expired code', function (): void {
        $code = issueCode();
        $this->travel(OneTimePassword::MINUTES_VALID * 60 + 1)->seconds();

        signIn(['code' => $code])->assertBadRequest();
    });

    it('refuses even the right code after too many wrong ones, until a new code is sent', function (): void {
        $code = issueCode();

        foreach (range(1, OneTimePassword::MAX_ATTEMPTS) as $ignored) {
            signIn(['code' => $code === '000000' ? '111111' : '000000'])->assertBadRequest();
        }

        signIn(['code' => $code])->assertBadRequest();
        signIn(['code' => issueCode()])->assertOk();
    });

    it('needs a name, a phone number and a six-digit code', function (array $input, string $field): void {
        signIn(['code' => '123456', ...$input])->assertUnprocessable()->assertJsonValidationErrors($field);
    })->with([
        'no name' => [['name' => ''], 'name'],
        'long name' => [['name' => str_repeat('a', 101)], 'name'],
        'no phone' => [['phone' => null], 'phone'],
        'bad phone' => [['phone' => '123'], 'phone'],
        'no code' => [['code' => null], 'code'],
        'short code' => [['code' => '12345'], 'code'],
    ]);
});

it('signs out of this device only', function (): void {
    $user = User::factory()->create();
    $token = $user->issueToken();
    $otherToken = $user->issueToken();

    $this->withToken($token)->postJson('api/v1/auth/sign-out')->assertOk();

    expect(PersonalAccessToken::findToken($token))->toBeNull()
        ->and(PersonalAccessToken::findToken($otherToken))->not->toBeNull();
});

it('answers 401 without a token, whatever the client accepts', function (string $method, string $uri): void {
    $this->json($method, $uri)->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
    $this->call($method, $uri)->assertUnauthorized();
})->with([['GET', 'api/v1/auth/me'], ['POST', 'api/v1/auth/sign-out']]);

<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * An app user: a guest, or a registered user whose phone number (E.164) was confirmed with a one-time code. There is
 * no password: both are known by their Sanctum token. The User module creates them and signs them in.
 */
#[Fillable(['name', 'phone'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory;

    private const string TOKEN_NAME = 'app';

    /**
     * A phone number is saved only once it is confirmed, so a user without one is a guest.
     */
    public function isGuest(): bool
    {
        return $this->phone === null;
    }

    public function issueToken(): string
    {
        return $this->createToken(self::TOKEN_NAME)->plainTextToken;
    }
}

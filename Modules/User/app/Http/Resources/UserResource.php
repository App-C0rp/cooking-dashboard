<?php

declare(strict_types=1);

namespace Modules\User\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An app user. A guest has no name or phone. `token` is there only when the user has just got one.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function __construct(User $user, private readonly ?string $token = null)
    {
        parent::__construct($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'is_guest' => $this->isGuest(),
            'token' => $this->when($this->token !== null, $this->token),
        ];
    }
}

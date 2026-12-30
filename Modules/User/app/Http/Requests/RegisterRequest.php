<?php

declare(strict_types=1);

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\User\Support\EgyptianMobileNumber;
use Modules\User\Support\OneTimePassword;

class RegisterRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', EgyptianMobileNumber::RULE],
            'code' => ['required', 'string', 'digits:'.OneTimePassword::LENGTH],
        ];
    }
}

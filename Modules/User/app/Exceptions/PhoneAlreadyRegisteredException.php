<?php

declare(strict_types=1);

namespace Modules\User\Exceptions;

use App\Enums\ErrorCode;
use App\Http\Responses\V1\ApiResponse;
use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;

class PhoneAlreadyRegisteredException extends Exception implements ShouldntReport
{
    public function render(): ApiResponse
    {
        return ApiResponse::error(ErrorCode::Conflict, __('user::errors.phone_already_registered'));
    }
}

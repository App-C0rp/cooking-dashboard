<?php

namespace App\Enums;

use Symfony\Component\HttpFoundation\Response;

/**
 * The `error.code` of an API error. Clients switch on it instead of the translated message.
 */
enum ErrorCode: string
{
    case BadRequest = 'bad_request';
    case Unauthenticated = 'unauthenticated';
    case Forbidden = 'forbidden';
    case NotFound = 'not_found';
    case MethodNotAllowed = 'method_not_allowed';
    case Conflict = 'conflict';
    case ValidationFailed = 'validation_failed';
    case TooManyRequests = 'too_many_requests';
    case ServerError = 'server_error';
    case ServiceUnavailable = 'service_unavailable';

    public static function fromStatus(int $status): self
    {
        return match ($status) {
            Response::HTTP_UNAUTHORIZED => self::Unauthenticated,
            Response::HTTP_FORBIDDEN => self::Forbidden,
            Response::HTTP_NOT_FOUND => self::NotFound,
            Response::HTTP_METHOD_NOT_ALLOWED => self::MethodNotAllowed,
            Response::HTTP_CONFLICT => self::Conflict,
            Response::HTTP_UNPROCESSABLE_ENTITY => self::ValidationFailed,
            Response::HTTP_TOO_MANY_REQUESTS => self::TooManyRequests,
            Response::HTTP_SERVICE_UNAVAILABLE => self::ServiceUnavailable,
            default => $status >= Response::HTTP_INTERNAL_SERVER_ERROR ? self::ServerError : self::BadRequest,
        };
    }

    public function status(): int
    {
        return match ($this) {
            self::BadRequest => Response::HTTP_BAD_REQUEST,
            self::Unauthenticated => Response::HTTP_UNAUTHORIZED,
            self::Forbidden => Response::HTTP_FORBIDDEN,
            self::NotFound => Response::HTTP_NOT_FOUND,
            self::MethodNotAllowed => Response::HTTP_METHOD_NOT_ALLOWED,
            self::Conflict => Response::HTTP_CONFLICT,
            self::ValidationFailed => Response::HTTP_UNPROCESSABLE_ENTITY,
            self::TooManyRequests => Response::HTTP_TOO_MANY_REQUESTS,
            self::ServerError => Response::HTTP_INTERNAL_SERVER_ERROR,
            self::ServiceUnavailable => Response::HTTP_SERVICE_UNAVAILABLE,
        };
    }

    /**
     * The default message shown to the user, in the request's language.
     */
    public function message(): string
    {
        return __("errors.{$this->value}");
    }
}

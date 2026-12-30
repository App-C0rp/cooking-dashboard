<?php

declare(strict_types=1);

namespace Modules\User\Support;

use libphonenumber\PhoneNumberFormat;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * An Egyptian mobile number, always stored and compared as E.164 (`+201012345678`) however it was typed.
 */
class EgyptianMobileNumber
{
    public const string RULE = 'phone:'.self::COUNTRY.',mobile';

    private const string COUNTRY = 'EG';

    /**
     * The number as E.164, or `null` when it isn't a valid Egyptian number.
     */
    public static function normalize(mixed $number): ?string
    {
        if (! is_string($number)) {
            return null;
        }

        $phone = new PhoneNumber($number, self::COUNTRY);

        return $phone->isValid() ? $phone->format(PhoneNumberFormat::E164) : null;
    }
}

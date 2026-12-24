<?php

declare(strict_types=1);

namespace Modules\Recipe\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A slug: lowercase Latin letters and digits, in words joined by single hyphens (`lina`, `chef-lina`, `iftar-2`).
 */
class Slug implements ValidationRule
{
    public const string PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public const int MAX_LENGTH = 100;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match(self::PATTERN, $value) === 1) {
            return;
        }

        $fail('recipe::dashboard.validation.slug')->translate();
    }
}

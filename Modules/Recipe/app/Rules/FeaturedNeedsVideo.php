<?php

declare(strict_types=1);

namespace Modules\Recipe\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A featured recipe is shown in the featured videos, so `is_featured` can only be on when the recipe has a video.
 */
class FeaturedNeedsVideo implements ValidationRule
{
    public function __construct(private readonly bool $hasVideo) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! filter_var($value, FILTER_VALIDATE_BOOLEAN) || $this->hasVideo) {
            return;
        }

        $fail(__('recipe::dashboard.validation.featured_needs_video'));
    }
}

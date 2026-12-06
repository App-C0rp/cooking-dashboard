<?php

namespace Modules\Core\Support;

use Illuminate\Support\Str;

/**
 * Keeps an uploaded file's original name (spaces, Arabic text, punctuation) and removes only the
 * invisible Unicode control and format characters (`\p{C}`, e.g. U+200F right-to-left marks)
 * that Flysystem rejects with `CorruptedPathDetected`.
 */
final readonly class OriginalFileNameSanitizer
{
    public function __invoke(string $fileName): string
    {
        return Str::replaceMatches('#\p{C}+#u', '', $fileName);
    }
}

<?php

use Modules\Core\Support\OriginalFileNameSanitizer;

it('keeps the original name and drops invisible control characters', function () {
    expect((new OriginalFileNameSanitizer)("\u{200F}كشري بالعدس (1).jpg"))->toBe('كشري بالعدس (1).jpg');
});

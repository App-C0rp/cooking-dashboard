<?php

declare(strict_types=1);

it('caches the views when a module has no views folder', function (): void {
    $this->artisan('view:cache')->assertSuccessful();
});

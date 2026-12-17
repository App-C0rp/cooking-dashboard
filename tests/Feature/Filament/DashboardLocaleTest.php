<?php

declare(strict_types=1);

use App\Models\Admin;

it('shows the dashboard in Arabic, right to left, whatever the browser prefers', function (): void {
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin')
        ->get('admin', ['Accept-Language' => 'en-US,en;q=0.9'])
        ->assertOk()
        ->assertSee('lang="ar"', escape: false)
        ->assertSee('dir="rtl"', escape: false);
});

it('labels dashboard fields in Arabic', function (): void {
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin')
        ->get(route('filament.admin.resources.cuisines.create'), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee('الاسم')
        ->assertSee('البيانات الأساسية');
});

it('still answers the API in the language the app asks for', function (): void {
    $this->getJson('api/v1/cuisines', ['Accept-Language' => 'en'])->assertOk();

    expect(app()->getLocale())->toBe('en');
});

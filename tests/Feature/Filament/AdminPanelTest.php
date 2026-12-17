<?php

use App\Models\Admin;
use App\Models\User;

it('sends a guest to the login page', function () {
    $this->get('admin')->assertRedirect('admin/login');
});

it('shows the login page', function () {
    $this->get('admin/login')->assertOk();
});

it('opens the dashboard for an admin', function () {
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin')
        ->get('admin')
        ->assertOk();
});

it('keeps a user who is not an admin out of the dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get('admin')
        ->assertRedirect('admin/login');
});

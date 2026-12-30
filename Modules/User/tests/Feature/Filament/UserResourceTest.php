<?php

declare(strict_types=1);

use App\Models\Admin;
use App\Models\User;
use Livewire\Livewire;
use Modules\User\Filament\Resources\Users\Pages\ListUsers;
use Spatie\Permission\Models\Permission;

describe('a super admin', function (): void {
    beforeEach(function (): void {
        $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');
        $this->registered = User::factory()->create(['name' => 'Mona Hassan', 'phone' => '+201012345678']);
        $this->otherRegistered = User::factory()->create(['name' => 'Ali', 'phone' => '+201187654321']);
        $this->guest = User::factory()->guest()->create();
    });

    it('lists guests and registered users, the newest first', function (): void {
        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$this->guest, $this->otherRegistered, $this->registered], inOrder: true)
            ->assertTableColumnStateSet('type', __('user::dashboard.types.registered'), $this->registered)
            ->assertTableColumnStateSet('type', __('user::dashboard.types.guest'), $this->guest);
    });

    it('filters by account type', function (): void {
        Livewire::test(ListUsers::class)
            ->filterTable('phone', true)
            ->assertCanSeeTableRecords([$this->registered, $this->otherRegistered])
            ->assertCanNotSeeTableRecords([$this->guest])
            ->filterTable('phone', false)
            ->assertCanSeeTableRecords([$this->guest])
            ->assertCanNotSeeTableRecords([$this->registered, $this->otherRegistered]);
    });

    it('finds a user by name, or by phone number however it is typed', function (string $search): void {
        Livewire::test(ListUsers::class)
            ->searchTable($search)
            ->assertCanSeeTableRecords([$this->registered])
            ->assertCanNotSeeTableRecords([$this->otherRegistered, $this->guest]);
    })->with(['Mona', '01012345678', '+201012345678', '+20 101 234 5678', '2345678']);

    it('labels the page in Arabic and only lets it be read', function (): void {
        $this->get('admin/users')
            ->assertOk()
            ->assertSee('المستخدمون')
            ->assertSee('رقم الهاتف')
            ->assertDontSee('user::');

        $this->get('admin/users/create')->assertNotFound();
        $this->get("admin/users/{$this->registered->id}/edit")->assertNotFound();
    });
});

it('opens for an admin only with the permission', function (): void {
    $admin = Admin::factory()->panelUser()->create();
    $this->actingAs($admin, 'admin')->get('admin/users')->assertForbidden();

    $admin->givePermissionTo(Permission::findOrCreate('ViewAny:User', 'admin'));
    $this->actingAs($admin->fresh(), 'admin')->get('admin/users')->assertOk();
});

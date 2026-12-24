<?php

declare(strict_types=1);

use App\Filament\Resources\Admins\Pages\CreateAdmin;
use App\Filament\Resources\Admins\Pages\EditAdmin;
use App\Filament\Resources\Admins\Pages\ListAdmins;
use App\Models\Admin;
use App\Providers\Filament\AdminPanelProvider;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

/**
 * An admin who may manage admins (every Admin permission) but is not a super admin.
 */
function adminManager(): Admin
{
    $admin = Admin::factory()->panelUser()->create();

    foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'] as $ability) {
        $admin->givePermissionTo(Permission::findOrCreate("{$ability}:Admin", 'admin'));
    }

    return $admin;
}

function editorRole(): Spatie\Permission\Models\Role
{
    return Utils::createRole('editor');
}

describe('a super admin', function (): void {
    beforeEach(function (): void {
        $this->superAdmin = Admin::factory()->superAdmin()->create();
        $this->actingAs($this->superAdmin, 'admin');
    });

    it('opens the roles dropdown with the first 15 roles and finds the rest by searching', function (): void {
        collect(range(1, AdminPanelProvider::DROPDOWN_OPTIONS_LIMIT + 5))->each(fn (int $index) => Utils::createRole("role {$index}"));

        Livewire::test(CreateAdmin::class)
            ->assertFormFieldExists('roles', checkFieldUsing: function (Select $field): bool {
                expect($field->isPreloaded())->toBeTrue()
                    ->and($field->getOptions())->toHaveCount(AdminPanelProvider::DROPDOWN_OPTIONS_LIMIT)
                    ->and($field->getSearchResults('role 20'))->toContain('role 20');

                return true;
            });
    });

    it('creates an admin with a role', function (): void {
        $role = editorRole();

        Livewire::test(CreateAdmin::class)
            ->fillForm([
                'name' => 'Mona Hassan',
                'email' => 'mona@example.com',
                'password' => 'a-Strong-password-1',
                'roles' => [$role->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $admin = Admin::query()->where('email', 'mona@example.com')->sole();

        expect($admin->hasRole('editor'))->toBeTrue();
    });

    it("changes another admin's roles", function (): void {
        $admin = Admin::factory()->panelUser()->create();
        $role = editorRole();

        Livewire::test(EditAdmin::class, ['record' => $admin->getRouteKey()])
            ->fillForm(['roles' => [$role->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($admin->fresh()->roles->pluck('name')->all())->toBe(['editor']);
    });

    it('cannot change their own roles', function (): void {
        Livewire::test(EditAdmin::class, ['record' => $this->superAdmin->getRouteKey()])
            ->assertFormFieldIsDisabled('roles')
            ->fillForm(['roles' => [editorRole()->id]])
            ->call('save');

        expect($this->superAdmin->fresh()->roles->pluck('name')->all())->toBe([Utils::getSuperAdminName()]);
    });

    it('cannot delete their own account', function (): void {
        Livewire::test(EditAdmin::class, ['record' => $this->superAdmin->getRouteKey()])
            ->assertActionHidden(DeleteAction::class);
    });

    it('keeps the password when it is left empty', function (): void {
        $admin = Admin::factory()->create();
        $passwordHash = $admin->password;

        Livewire::test(EditAdmin::class, ['record' => $admin->getRouteKey()])
            ->fillForm(['name' => 'New name', 'password' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($admin->fresh()->password)->toBe($passwordHash);
    });

    it('opens the roles page', function (): void {
        $this->get('admin/shield/roles')->assertOk();
    });
});

describe('an admin who is not a super admin', function (): void {
    beforeEach(function (): void {
        $this->manager = adminManager();
        $this->actingAs($this->manager, 'admin');
    });

    it('does not see the roles field', function (): void {
        Livewire::test(EditAdmin::class, ['record' => Admin::factory()->panelUser()->create()->getRouteKey()])
            ->assertFormFieldIsHidden('roles');
    });

    it("cannot change another admin's roles, even by sending them", function (): void {
        $admin = Admin::factory()->panelUser()->create();

        Livewire::test(EditAdmin::class, ['record' => $admin->getRouteKey()])
            ->fillForm(['name' => 'Renamed', 'roles' => [editorRole()->id]])
            ->call('save');

        expect($admin->fresh())
            ->name->toBe('Renamed')
            ->roles->pluck('name')->all()->toBe([Utils::getPanelUserRoleName()]);
    });

    it('cannot change their own roles', function (): void {
        Livewire::test(EditAdmin::class, ['record' => $this->manager->getRouteKey()])
            ->fillForm(['roles' => [Utils::createRole()->id]])
            ->call('save');

        expect($this->manager->fresh()->isSuperAdmin())->toBeFalse();
    });

    it('cannot open or delete a super admin', function (): void {
        $superAdmin = Admin::factory()->superAdmin()->create();

        $this->get("admin/admins/{$superAdmin->getRouteKey()}/edit")->assertForbidden();

        Livewire::test(ListAdmins::class)
            ->selectTableRecords([$superAdmin])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        expect($superAdmin->fresh())->not->toBeNull();
    });

    it('cannot open the roles page, even with the role permissions', function (): void {
        $this->manager->givePermissionTo(Permission::findOrCreate('ViewAny:Role', 'admin'));

        $this->get('admin/shield/roles')->assertForbidden();
    });
});

it('keeps an admin without the admin permissions out of the admins page', function (): void {
    $this->actingAs(Admin::factory()->panelUser()->create(), 'admin')
        ->get('admin/admins')
        ->assertForbidden();
});

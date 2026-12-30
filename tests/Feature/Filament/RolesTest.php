<?php

declare(strict_types=1);

use App\Filament\Resources\Admins\AdminResource;
use App\Models\Admin;
use App\Models\User;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\ListRoles;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Database\Seeders\SuperAdminSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Recipe\Filament\Resources\Carousels\CarouselResource;
use Modules\Recipe\Filament\Resources\DishTypes\DishTypeResource;
use Modules\Recipe\Filament\Resources\Meals\MealResource;
use Modules\Recipe\Filament\Resources\Meals\Pages\ListMeals;
use Modules\Recipe\Filament\Resources\Recipes\RecipeResource;
use Modules\Recipe\Filament\Resources\Tags\TagResource;
use Modules\Recipe\Models\Recipe;
use Modules\User\Filament\Resources\Users\UserResource;
use Spatie\Permission\Models\Permission;

it('lets a super admin manage roles and every resource', function (): void {
    $this->actingAs(Admin::factory()->superAdmin()->create(), 'admin');

    Livewire::test(ListRoles::class)->assertOk();
    Livewire::test(ListMeals::class)->assertOk();
});

it('offers only the current dashboard pages', function (): void {
    expect(array_values(Filament::getPanel('admin')->getResources()))->toEqualCanonicalizing([
        AdminResource::class,
        RoleResource::class,
        RecipeResource::class,
        MealResource::class,
        DishTypeResource::class,
        TagResource::class,
        CarouselResource::class,
        UserResource::class,
    ]);
});

it('keeps an admin without a role out of the dashboard', function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get('admin')
        ->assertForbidden();
});

it('lets a panel user in, but not into a resource the role does not grant', function (): void {
    $this->actingAs(Admin::factory()->panelUser()->create(), 'admin');

    $this->get('admin')->assertOk();
    $this->get('admin/meals')->assertForbidden();
    $this->get('admin/shield/roles')->assertForbidden();
});

it('opens a resource once the role grants it', function (): void {
    $admin = Admin::factory()->panelUser()->create();
    $admin->givePermissionTo(Permission::findOrCreate('ViewAny:Meal', 'admin'));

    $this->actingAs($admin, 'admin')->get('admin/meals')->assertOk();
});

it('still answers subscriber checks on the API', function (): void {
    $recipe = Recipe::factory()->free()->create();

    expect(Gate::forUser(User::factory()->create())->allows('viewContent', $recipe))->toBeTrue()
        ->and(Gate::forUser(null)->allows('viewContent', Recipe::factory()->create()))->toBeFalse();
});

describe('super admin seeder', function (): void {
    beforeEach(function (): void {
        config([
            'auth.super_admin.email' => 'owner@example.com',
            'auth.super_admin.password' => 'a-strong-password',
        ]);
    });

    it('creates the roles, the permissions and the super admin', function (): void {
        $this->seed(SuperAdminSeeder::class);

        $admin = Admin::query()->sole();

        expect($admin->email)->toBe('owner@example.com')
            ->and(Hash::check('a-strong-password', $admin->password))->toBeTrue()
            ->and($admin->hasRole(Utils::getSuperAdminName()))->toBeTrue()
            ->and(Permission::query()->where('name', 'ViewAny:Recipe')->exists())->toBeTrue()
            ->and(Utils::getRoleModel()::query()->pluck('name')->all())
            ->toEqualCanonicalizing([Utils::getSuperAdminName(), Utils::getPanelUserRoleName()]);
    });

    it('can run again without changing the account', function (): void {
        $this->seed(SuperAdminSeeder::class);
        config(['auth.super_admin.password' => 'another-password']);

        $this->seed(SuperAdminSeeder::class);

        expect(Admin::query()->count())->toBe(1)
            ->and(Hash::check('a-strong-password', Admin::query()->sole()->password))->toBeTrue();
    });

    it('makes an existing admin with that email a super admin', function (): void {
        $admin = Admin::factory()->create(['email' => 'owner@example.com']);

        $this->seed(SuperAdminSeeder::class);

        expect($admin->fresh()->hasRole(Utils::getSuperAdminName()))->toBeTrue();
    });

    it('stops when the email or password is missing', function (string $key): void {
        config(["auth.super_admin.{$key}" => null]);

        $this->seed(SuperAdminSeeder::class);
    })->with(['email', 'password'])->throws(RuntimeException::class, 'SUPER_ADMIN_EMAIL');
});

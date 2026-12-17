<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Admin;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

/**
 * Creates the dashboard's permissions and roles (Shield's `super_admin` and `panel_user`) and the first super
 * admin from `config('auth.super_admin')`. Safe to run again: it adds new permissions, and it keeps an existing
 * account's name and password while making sure it is a super admin.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('auth.super_admin.email');
        $password = config('auth.super_admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('Set SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD before seeding the super admin.');
        }

        Artisan::call('shield:generate', ['--all' => true, '--option' => 'permissions', '--panel' => 'admin']);
        Utils::createRole(Utils::getPanelUserRoleName());

        Admin::query()
            ->firstOrCreate(['email' => $email], ['name' => config('auth.super_admin.name'), 'password' => $password])
            ->assignRole(Utils::createRole());
    }
}

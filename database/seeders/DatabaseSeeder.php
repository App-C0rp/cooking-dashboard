<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Recipe\Database\Seeders\RecipeDatabaseSeeder;

/**
 * The data every environment starts with: roles and the super admin, then the base content. It runs with model
 * events on, because the sort order and the tag slugs are set by them.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SuperAdminSeeder::class,
            RecipeDatabaseSeeder::class,
        ]);
    }
}

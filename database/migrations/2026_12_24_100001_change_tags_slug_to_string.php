<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tag's slug becomes one fixed text the admin types, instead of spatie's json rebuilt from the name on every save.
 * Each row keeps its old json as text (already unique, because Arabic tag names are unique) until
 * `php artisan recipe:fill-slugs` turns it into a real slug.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table): void {
            $table->string('slug', 100)->change();
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->json('slug')->change();
        });
    }
};

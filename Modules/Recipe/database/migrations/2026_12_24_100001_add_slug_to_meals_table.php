<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A meal's fixed name for the app and the code (`iftar`, `suhoor`). Nullable until `php artisan recipe:fill-slugs`
 * has given every existing meal one; the dashboard form requires it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meals', function (Blueprint $table): void {
            $table->string('slug', 100)->nullable()->unique()->after('name_ar');
        });
    }

    public function down(): void
    {
        Schema::table('meals', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};

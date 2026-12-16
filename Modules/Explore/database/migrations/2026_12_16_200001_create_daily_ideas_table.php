<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_ideas', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->unique();
            $table->foreignId('recipe_id')->constrained()->restrictOnDelete();
            $table->json('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_ideas');
    }
};

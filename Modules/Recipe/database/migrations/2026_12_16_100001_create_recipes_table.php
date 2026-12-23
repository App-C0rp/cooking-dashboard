<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dish_type_id')->constrained()->restrictOnDelete();
            $table->json('title');
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('cook_minutes');
            $table->string('difficulty', 20);
            $table->decimal('cost_per_person', 8, 2);
            $table->json('steps');
            $table->string('video_path', 1024)->nullable();
            $table->unsignedInteger('video_duration')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_free')->default(false);
            $table->string('status', 20);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};

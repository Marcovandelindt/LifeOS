<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gaming_trophies', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('gaming_game_id')->constrained('gaming_games')->cascadeOnDelete();

            // PSN identifiers
            $table->string('trophy_id');
            $table->string('trophy_group_id')->default('default');

            // Definition
            $table->string('name');
            $table->text('detail')->nullable();
            $table->string('icon_url')->nullable();
            $table->string('type'); // platinum, gold, silver, bronze

            // Earned status
            $table->boolean('is_earned')->default(false);
            $table->timestampTz('earned_at')->nullable();

            // Rarity (from PSN: 0=ultra rare … 4=common)
            $table->unsignedTinyInteger('rarity')->nullable();
            $table->decimal('earned_rate', 5, 2)->nullable();

            // Progress trophies
            $table->unsignedInteger('progress_value')->nullable();
            $table->unsignedInteger('progress_target')->nullable();

            $table->text('user_notes')->nullable();

            $table->unique(['gaming_game_id', 'trophy_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gaming_trophies');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gaming_game_genre', function (Blueprint $table): void {
            $table->foreignUlid('gaming_game_id')->constrained('gaming_games')->cascadeOnDelete();
            $table->foreignUlid('gaming_genre_id')->constrained('gaming_genres')->cascadeOnDelete();
            $table->primary(['gaming_game_id', 'gaming_genre_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gaming_game_genre');
    }
};

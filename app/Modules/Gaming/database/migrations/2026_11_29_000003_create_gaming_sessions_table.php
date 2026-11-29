<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gaming_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('gaming_game_id')->constrained('gaming_games')->cascadeOnDelete();
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at');
            $table->unsignedInteger('duration_minutes');
            $table->string('platform');

            $table->unique(['gaming_game_id', 'started_at']);
            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gaming_sessions');
    }
};

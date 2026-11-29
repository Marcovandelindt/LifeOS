<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gaming_games', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            // Identity
            $table->string('name');
            $table->string('display_name')->nullable();
            $table->string('platform');
            $table->string('image_url')->nullable();

            // PSN identifiers (needed for trophy sync)
            $table->string('np_communication_id')->nullable()->unique();
            $table->string('np_service_name')->nullable();
            $table->string('trophy_search_name')->nullable();
            $table->string('tracker_name')->nullable();
            $table->string('psn_url')->nullable();

            // Playtime (denormalised from sessions for quick access)
            $table->decimal('hours', 8, 1)->default(0);
            $table->unsignedInteger('session_count')->default(0);
            $table->unsignedInteger('avg_session_minutes')->nullable();
            $table->date('last_played_on')->nullable();

            // Trophy summary (denormalised from trophies for quick access)
            $table->unsignedSmallInteger('trophy_count')->default(0);
            $table->unsignedSmallInteger('trophy_earned_count')->default(0);
            $table->unsignedTinyInteger('completion_percentage')->default(0);
            $table->jsonb('trophy_earned')->nullable();
            $table->jsonb('trophy_defined')->nullable();
            $table->timestampTz('trophies_synced_at')->nullable();

            // Completion
            $table->timestampTz('completed_at')->nullable();
            $table->unsignedInteger('completion_minutes')->nullable();

            // Editorial fields (managed by Marco)
            $table->string('backlog_status')->nullable();
            $table->string('play_mode')->nullable();
            $table->boolean('main_story_completed')->default(false);
            $table->boolean('is_favorite')->default(false);
            $table->boolean('exclude_from_sync')->default(false);
            $table->unsignedTinyInteger('user_rating')->nullable();
            $table->unsignedTinyInteger('critic_rating')->nullable();
            $table->text('notes')->nullable();
            $table->date('released_on')->nullable();

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gaming_games');
    }
};

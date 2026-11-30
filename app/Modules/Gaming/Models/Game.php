<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Models;

use App\Core\Audit\RecordsAuditLog;
use App\Modules\Gaming\Enums\BacklogStatus;
use App\Modules\Gaming\Enums\Platform;
use App\Modules\Gaming\Enums\PlayMode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $name
 * @property string|null $display_name
 * @property Platform $platform
 * @property string|null $image_url
 * @property string|null $np_communication_id
 * @property string|null $np_service_name
 * @property string|null $trophy_search_name
 * @property string|null $tracker_name
 * @property string|null $psn_url
 * @property float $hours
 * @property int $session_count
 * @property int|null $avg_session_minutes
 * @property CarbonImmutable|null $last_played_on
 * @property CarbonImmutable|null $last_session_at
 * @property int $trophy_count
 * @property int $trophy_earned_count
 * @property int $completion_percentage
 * @property array<string, mixed>|null $trophy_earned
 * @property array<string, mixed>|null $trophy_defined
 * @property CarbonImmutable|null $trophies_synced_at
 * @property CarbonImmutable|null $completed_at
 * @property int|null $completion_minutes
 * @property BacklogStatus|null $backlog_status
 * @property PlayMode|null $play_mode
 * @property bool $main_story_completed
 * @property bool $is_favorite
 * @property bool $exclude_from_sync
 * @property int|null $user_rating
 * @property int|null $critic_rating
 * @property float|null $price
 * @property string|null $notes
 * @property CarbonImmutable|null $released_on
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property Collection<int, PlaySession> $sessions
 * @property Collection<int, Trophy> $trophies
 * @property Collection<int, Genre> $genres
 */
#[Table('gaming_games')]
final class Game extends Model
{
    use HasUlids;
    use RecordsAuditLog;

    public function displayName(): string
    {
        return $this->display_name ?? $this->name;
    }

    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'backlog_status' => BacklogStatus::class,
            'play_mode' => PlayMode::class,
            'main_story_completed' => 'boolean',
            'is_favorite' => 'boolean',
            'exclude_from_sync' => 'boolean',
            'trophy_earned' => 'array',
            'trophy_defined' => 'array',
            'last_played_on' => 'immutable_date',
            'last_session_at' => 'immutable_datetime',
            'trophies_synced_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'hours' => 'float',
            'released_on' => 'immutable_date',
            'price' => 'float',
        ];
    }

    /** @return HasMany<PlaySession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(PlaySession::class, 'gaming_game_id');
    }

    /** @return HasMany<Trophy, $this> */
    public function trophies(): HasMany
    {
        return $this->hasMany(Trophy::class, 'gaming_game_id');
    }

    /** @return BelongsToMany<Genre, $this> */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'gaming_game_genre', 'gaming_game_id', 'gaming_genre_id');
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Models;

use App\Modules\Gaming\Enums\Platform;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $gaming_game_id
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable $ended_at
 * @property int $duration_minutes
 * @property Platform $platform
 */
#[Table('gaming_sessions')]
final class PlaySession extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'started_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'platform' => Platform::class,
        ];
    }

    /** @return BelongsTo<Game, $this> */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'gaming_game_id');
    }
}

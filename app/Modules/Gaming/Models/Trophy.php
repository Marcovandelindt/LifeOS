<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Models;

use App\Modules\Gaming\Enums\TrophyRarity;
use App\Modules\Gaming\Enums\TrophyType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $gaming_game_id
 * @property string $trophy_id
 * @property string $trophy_group_id
 * @property string $name
 * @property string|null $detail
 * @property string|null $icon_url
 * @property TrophyType $type
 * @property bool $is_earned
 * @property CarbonImmutable|null $earned_at
 * @property TrophyRarity|null $rarity
 * @property float|null $earned_rate
 * @property int|null $progress_value
 * @property int|null $progress_target
 * @property string|null $user_notes
 */
#[Table('gaming_trophies')]
final class Trophy extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => TrophyType::class,
            'rarity' => TrophyRarity::class,
            'is_earned' => 'boolean',
            'earned_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Game, $this> */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'gaming_game_id');
    }
}

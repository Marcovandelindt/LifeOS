<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Data;

use App\Modules\Gaming\Enums\BacklogStatus;
use App\Modules\Gaming\Enums\Platform;
use App\Modules\Gaming\Enums\PlayMode;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class GameData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly Platform $platform,
        public readonly ?string $imageUrl,
        public readonly ?string $psnUrl,
        public readonly float $hours,
        public readonly int $sessionCount,
        public readonly ?int $avgSessionMinutes,
        public readonly int $trophyCount,
        public readonly int $trophyEarnedCount,
        public readonly int $completionPercentage,
        public readonly ?BacklogStatus $backlogStatus,
        public readonly ?PlayMode $playMode,
        public readonly bool $isFavorite,
        public readonly bool $mainStoryCompleted,
        public readonly ?int $userRating,
        public readonly ?int $criticRating,
        public readonly ?float $price,
        public readonly ?string $notes,
        #[LiteralTypeScriptType('string | null')]
        public readonly ?CarbonImmutable $lastPlayedOn,
        #[LiteralTypeScriptType('string | null')]
        public readonly ?CarbonImmutable $lastSessionAt,
        #[LiteralTypeScriptType('string | null')]
        public readonly ?CarbonImmutable $completedAt,
        #[LiteralTypeScriptType('string | null')]
        public readonly ?CarbonImmutable $trophiesSyncedAt,
        public readonly ?string $npCommunicationId,
    ) {}
}

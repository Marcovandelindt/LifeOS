<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Data;

use App\Modules\Gaming\Enums\TrophyRarity;
use App\Modules\Gaming\Enums\TrophyType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class TrophyData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $trophyId,
        public readonly string $trophyGroupId,
        public readonly string $name,
        public readonly ?string $detail,
        public readonly ?string $iconUrl,
        public readonly TrophyType $type,
        public readonly bool $isEarned,
        #[LiteralTypeScriptType('string | null')]
        public readonly ?CarbonImmutable $earnedAt,
        public readonly ?TrophyRarity $rarity,
        public readonly ?float $earnedRate,
        public readonly ?int $progressValue,
        public readonly ?int $progressTarget,
    ) {}
}

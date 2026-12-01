<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class GameStatsData extends Data
{
    /**
     * @param  array{labels: list<string>, values: list<float>}  $hoursPerMonth
     * @param  array{labels: list<string>, values: list<int>}  $weekdayActivity
     * @param  array{labels: list<string>, values: list<int>}  $rarityDistribution
     * @param  list<array{name: string, earnedRate: float, type: string}>  $hardestEarnedTrophies
     */
    public function __construct(
        #[LiteralTypeScriptType('{ labels: string[]; values: number[] }')]
        public readonly array $hoursPerMonth,
        #[LiteralTypeScriptType('{ labels: string[]; values: number[] }')]
        public readonly array $weekdayActivity,
        public readonly ?int $shortestSessionMinutes,
        #[LiteralTypeScriptType('string | null')]
        public readonly ?CarbonImmutable $shortestSessionAt,
        public readonly ?int $avgSessionMinutes,
        public readonly ?int $longestSessionMinutes,
        #[LiteralTypeScriptType('string | null')]
        public readonly ?CarbonImmutable $longestSessionAt,
        #[LiteralTypeScriptType('{ labels: string[]; values: number[] }')]
        public readonly array $rarityDistribution,
        public readonly float $trophiesPerHour,
        #[LiteralTypeScriptType('{ name: string; earnedRate: number; type: string }[]')]
        public readonly array $hardestEarnedTrophies,
    ) {}
}

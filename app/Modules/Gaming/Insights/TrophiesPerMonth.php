<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Insights;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class TrophiesPerMonth
{
    /** @return array{labels: list<string>, values: list<int>} */
    public function calculate(int $months = 12): array
    {
        $rows = DB::table('gaming_trophies')
            ->selectRaw("TO_CHAR(earned_at, 'YYYY-MM') as month, COUNT(*) as count")
            ->whereNotNull('earned_at')
            ->where('earned_at', '>=', CarbonImmutable::now()->subMonths($months)->startOfMonth())
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month');

        $labels = [];
        $values = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $date = CarbonImmutable::now()->subMonths($i)->startOfMonth();
            $key = $date->format('Y-m');
            $labels[] = $date->format("M 'y");
            $raw = $rows[$key] ?? 0;
            $values[] = is_numeric($raw) ? (int) $raw : 0;
        }

        return ['labels' => $labels, 'values' => $values];
    }
}

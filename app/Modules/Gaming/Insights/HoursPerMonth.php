<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Insights;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class HoursPerMonth
{
    /** @return array{labels: list<string>, values: list<float>} */
    public function calculate(int $months = 12): array
    {
        $rows = DB::table('gaming_sessions')
            ->selectRaw("TO_CHAR(started_at, 'YYYY-MM') as month, SUM(duration_minutes) / 60.0 as hours")
            ->where('started_at', '>=', CarbonImmutable::now()->subMonths($months)->startOfMonth())
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('hours', 'month');

        $labels = [];
        $values = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $date = CarbonImmutable::now()->subMonths($i)->startOfMonth();
            $key = $date->format('Y-m');
            $labels[] = $date->format("M 'y");
            $raw = $rows[$key] ?? 0;
            $values[] = round(is_numeric($raw) ? (float) $raw : 0.0, 1);
        }

        return ['labels' => $labels, 'values' => $values];
    }
}

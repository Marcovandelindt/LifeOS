<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Insights;

use Illuminate\Support\Facades\DB;

final readonly class SessionsPerWeekday
{
    private const array LABELS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

    /** @return array{labels: list<string>, values: list<int>} */
    public function calculate(): array
    {
        // ISODOW: 1 = Monday … 7 = Sunday
        $rows = DB::table('gaming_sessions')
            ->selectRaw('EXTRACT(ISODOW FROM started_at)::int as weekday, COUNT(*) as count')
            ->groupBy('weekday')
            ->orderBy('weekday')
            ->pluck('count', 'weekday');

        $values = [];

        for ($day = 1; $day <= 7; $day++) {
            $raw = $rows[$day] ?? 0;
            $values[] = is_numeric($raw) ? (int) $raw : 0;
        }

        return ['labels' => self::LABELS, 'values' => $values];
    }
}

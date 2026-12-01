<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Actions;

use App\Modules\Gaming\Data\GameStatsData;
use App\Modules\Gaming\Enums\TrophyRarity;
use App\Modules\Gaming\Models\Game;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class CalculateGameStats
{
    public function handle(Game $game): GameStatsData
    {
        $extremes = DB::table('gaming_sessions')
            ->where('gaming_game_id', $game->id)
            ->selectRaw('MIN(duration_minutes) as min_minutes, ROUND(AVG(duration_minutes)) as avg_minutes, MAX(duration_minutes) as max_minutes')
            ->first();

        $extremesArr = $extremes !== null ? (array) $extremes : [];
        $minRaw = $extremesArr['min_minutes'] ?? null;
        $avgRaw = $extremesArr['avg_minutes'] ?? null;
        $maxRaw = $extremesArr['max_minutes'] ?? null;

        $shortestAtRaw = DB::table('gaming_sessions')
            ->where('gaming_game_id', $game->id)
            ->orderBy('duration_minutes')
            ->orderBy('started_at')
            ->value('started_at');

        $longestAtRaw = DB::table('gaming_sessions')
            ->where('gaming_game_id', $game->id)
            ->orderByDesc('duration_minutes')
            ->orderBy('started_at')
            ->value('started_at');

        return new GameStatsData(
            hoursPerMonth: $this->hoursPerMonth($game),
            weekdayActivity: $this->weekdayActivity($game),
            shortestSessionMinutes: is_numeric($minRaw) ? (int) $minRaw : null,
            shortestSessionAt: is_string($shortestAtRaw) ? CarbonImmutable::parse($shortestAtRaw) : null,
            avgSessionMinutes: is_numeric($avgRaw) ? (int) $avgRaw : null,
            longestSessionMinutes: is_numeric($maxRaw) ? (int) $maxRaw : null,
            longestSessionAt: is_string($longestAtRaw) ? CarbonImmutable::parse($longestAtRaw) : null,
            rarityDistribution: $this->rarityDistribution($game),
            trophiesPerHour: $game->hours > 0 ? round($game->trophy_earned_count / $game->hours, 2) : 0.0,
            hardestEarnedTrophies: $this->hardestEarnedTrophies($game),
        );
    }

    /** @return array{labels: list<string>, values: list<float>} */
    private function hoursPerMonth(Game $game): array
    {
        $rows = DB::table('gaming_sessions')
            ->selectRaw("TO_CHAR(started_at, 'YYYY-MM') as month, SUM(duration_minutes) / 60.0 as hours")
            ->where('gaming_game_id', $game->id)
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('hours', 'month');

        if ($rows->isEmpty()) {
            return ['labels' => [], 'values' => []];
        }

        $firstKey = (string) ($rows->keys()->first() ?? '');

        if ($firstKey === '') {
            return ['labels' => [], 'values' => []];
        }

        $firstMonth = CarbonImmutable::parse($firstKey.'-01')->startOfMonth();
        $nowMonth = CarbonImmutable::now()->startOfMonth();

        $labels = [];
        $values = [];
        $current = $firstMonth;

        while ($current->lte($nowMonth)) {
            $key = $current->format('Y-m');
            $labels[] = $current->format("M 'y");
            $raw = $rows[$key] ?? 0;
            $values[] = round(is_numeric($raw) ? (float) $raw : 0.0, 1);
            $current = $current->addMonth();
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /** @return array{labels: list<string>, values: list<int>} */
    private function weekdayActivity(Game $game): array
    {
        $rows = DB::table('gaming_sessions')
            ->selectRaw('EXTRACT(ISODOW FROM started_at)::int as weekday, COUNT(*) as count')
            ->where('gaming_game_id', $game->id)
            ->groupBy('weekday')
            ->orderBy('weekday')
            ->pluck('count', 'weekday');

        $values = [];

        for ($day = 1; $day <= 7; $day++) {
            $raw = $rows[$day] ?? 0;
            $values[] = is_numeric($raw) ? (int) $raw : 0;
        }

        return ['labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], 'values' => $values];
    }

    /** @return array{labels: list<string>, values: list<int>} */
    private function rarityDistribution(Game $game): array
    {
        $rows = DB::table('gaming_trophies')
            ->selectRaw('rarity, COUNT(*) as count')
            ->where('gaming_game_id', $game->id)
            ->where('is_earned', true)
            ->whereNotNull('rarity')
            ->groupBy('rarity')
            ->pluck('count', 'rarity');

        $labels = [];
        $values = [];

        foreach (TrophyRarity::cases() as $rarity) {
            $raw = $rows[$rarity->value] ?? 0;
            $count = is_numeric($raw) ? (int) $raw : 0;

            if ($count > 0) {
                $labels[] = $rarity->label();
                $values[] = $count;
            }
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /** @return list<array{name: string, earnedRate: float, type: string}> */
    private function hardestEarnedTrophies(Game $game): array
    {
        $rows = DB::table('gaming_trophies')
            ->select('name', 'earned_rate', 'type')
            ->where('gaming_game_id', $game->id)
            ->where('is_earned', true)
            ->whereNotNull('earned_rate')
            ->orderBy('earned_rate')
            ->limit(5)
            ->get();

        $result = [];

        foreach ($rows as $row) {
            $data = (array) $row;
            $result[] = [
                'name' => is_string($data['name'] ?? null) ? $data['name'] : '',
                'earnedRate' => is_numeric($data['earned_rate'] ?? null) ? (float) $data['earned_rate'] : 0.0,
                'type' => is_string($data['type'] ?? null) ? $data['type'] : '',
            ];
        }

        return $result;
    }
}

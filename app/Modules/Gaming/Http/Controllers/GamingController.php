<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Http\Controllers;

use App\Modules\Gaming\Actions\CalculateGameStats;
use App\Modules\Gaming\Actions\UpdateGame;
use App\Modules\Gaming\Data\GameData;
use App\Modules\Gaming\Data\PlaySessionData;
use App\Modules\Gaming\Data\TrophyData;
use App\Modules\Gaming\Data\UpdateGameData;
use App\Modules\Gaming\Enums\Platform;
use App\Modules\Gaming\Insights\HoursPerMonth;
use App\Modules\Gaming\Insights\SessionsPerWeekday;
use App\Modules\Gaming\Insights\TrophiesPerMonth;
use App\Modules\Gaming\Jobs\FetchCoverImageJob;
use App\Modules\Gaming\Jobs\SyncGamesJob;
use App\Modules\Gaming\Jobs\SyncSessionsJob;
use App\Modules\Gaming\Jobs\SyncTrophiesJob;
use App\Modules\Gaming\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final readonly class GamingController
{
    public function __construct(
        private UpdateGame $updateGame,
        private HoursPerMonth $hoursPerMonth,
        private SessionsPerWeekday $sessionsPerWeekday,
        private TrophiesPerMonth $trophiesPerMonth,
        private CalculateGameStats $calculateGameStats,
    ) {}

    public function index(Request $request): Response
    {
        $platform = $request->query('platform');
        $backlogStatus = $request->query('backlog_status');

        $query = Game::query()->orderByDesc('last_played_on')->orderByDesc('hours');

        if (is_string($platform) && $platform !== '') {
            $query->where('platform', $platform);
        }

        if (is_string($backlogStatus) && $backlogStatus !== '') {
            $query->where('backlog_status', $backlogStatus);
        }

        return Inertia::render('Gaming/Index', [
            'games' => GameData::collect($query->get()),
            'filters' => [
                'platform' => $platform,
                'backlogStatus' => $backlogStatus,
            ],
        ]);
    }

    public function show(string $id): Response
    {
        $game = Game::query()
            ->with([
                'trophies' => fn ($q) => $q->orderByRaw("CASE type WHEN 'platinum' THEN 0 WHEN 'gold' THEN 1 WHEN 'silver' THEN 2 ELSE 3 END"),
                'sessions' => fn ($q) => $q->orderByDesc('started_at'),
            ])
            ->findOrFail($id);

        return Inertia::render('Gaming/Show', [
            'game' => GameData::from($game),
            'trophies' => TrophyData::collect($game->trophies),
            'sessions' => PlaySessionData::collect($game->sessions),
            'stats' => $this->calculateGameStats->handle($game),
        ]);
    }

    public function insights(): Response
    {
        return Inertia::render('Gaming/Insights', [
            'hoursPerMonth' => $this->hoursPerMonth->calculate(),
            'weekdayActivity' => $this->sessionsPerWeekday->calculate(),
            'trophiesPerMonth' => $this->trophiesPerMonth->calculate(),
        ]);
    }

    public function edit(string $id): Response
    {
        $game = Game::findOrFail($id);

        return Inertia::render('Gaming/Edit', [
            'game' => GameData::from($game),
        ]);
    }

    public function update(UpdateGameData $data, string $id): RedirectResponse
    {
        $game = Game::findOrFail($id);
        $this->updateGame->handle($game, $data);

        return redirect("/gaming/{$id}");
    }

    public function sync(Request $request): RedirectResponse
    {
        $input = $request->input('cookie');
        $cookie = is_string($input) ? trim($input) : '';

        if ($cookie === '') {
            return back()->withErrors(['cookie' => 'Plak een geldige cookie.']);
        }

        SyncGamesJob::dispatch($cookie);
        SyncSessionsJob::dispatch($cookie);

        return back();
    }

    public function fetchAllCovers(): RedirectResponse
    {
        Game::query()->whereNull('image_url')->each(function (Game $game): void {
            FetchCoverImageJob::dispatch($game);
        });

        return back();
    }

    public function syncTrophies(string $id): RedirectResponse
    {
        $game = Game::findOrFail($id);
        SyncTrophiesJob::dispatch($game);

        return back();
    }

    public function fetchCover(string $id): RedirectResponse
    {
        $game = Game::findOrFail($id);
        FetchCoverImageJob::dispatch($game);

        return back();
    }

    public function stats(): Response
    {
        $rows = DB::table('gaming_games')
            ->selectRaw('platform, COUNT(*) as game_count, COALESCE(SUM(hours), 0) as total_hours')
            ->groupBy('platform')
            ->get();

        $platformBreakdown = [];

        foreach ($rows as $row) {
            $data = (array) $row;
            $platformRaw = $data['platform'] ?? null;
            $gameCountRaw = $data['game_count'] ?? null;
            $totalHoursRaw = $data['total_hours'] ?? null;

            $platform = is_string($platformRaw) ? $platformRaw : '';
            $games = is_numeric($gameCountRaw) ? (int) $gameCountRaw : 0;
            $hours = is_numeric($totalHoursRaw) ? (float) $totalHoursRaw : 0.0;

            $enum = Platform::tryFrom($platform);
            $platformBreakdown[] = [
                'platform' => $platform,
                'label' => $enum?->label() ?? $platform,
                'games' => $games,
                'hours' => round($hours, 1),
            ];
        }

        return Inertia::render('Gaming/Stats', [
            'totalGames' => Game::count(),
            'completedGames' => Game::whereNotNull('completed_at')->count(),
            'totalHours' => round((float) Game::sum('hours'), 1),
            'totalTrophies' => (int) Game::sum('trophy_count'),
            'totalEarnedTrophies' => (int) Game::sum('trophy_earned_count'),
            'platformBreakdown' => $platformBreakdown,
            'recentlyPlayed' => GameData::collect(
                Game::query()
                    ->where(fn ($q) => $q->whereNotNull('last_session_at')->orWhereNotNull('last_played_on'))
                    ->orderByRaw('COALESCE(last_session_at, last_played_on::timestamptz) DESC NULLS LAST')
                    ->limit(5)
                    ->get()
            ),
        ]);
    }
}

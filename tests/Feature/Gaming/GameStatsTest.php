<?php

declare(strict_types=1);

use App\Modules\Gaming\Actions\CalculateGameStats;
use App\Modules\Gaming\Enums\Platform;
use App\Modules\Gaming\Enums\TrophyRarity;
use App\Modules\Gaming\Enums\TrophyType;
use App\Modules\Gaming\Models\Game;
use App\Modules\Gaming\Models\PlaySession;
use App\Modules\Gaming\Models\Trophy;
use Carbon\CarbonImmutable;

function makeStatsGame(float $hours = 0.0, int $trophyEarnedCount = 0): Game
{
    $game = new Game;
    $game->name = 'Stats Test Game';
    $game->platform = Platform::PS5;
    $game->hours = $hours;
    $game->trophy_earned_count = $trophyEarnedCount;
    $game->save();

    return $game;
}

function makeStatsSession(Game $game, CarbonImmutable $startedAt, int $durationMinutes): void
{
    $session = new PlaySession;
    $session->gaming_game_id = $game->id;
    $session->started_at = $startedAt;
    $session->ended_at = $startedAt->addMinutes($durationMinutes);
    $session->duration_minutes = $durationMinutes;
    $session->platform = Platform::PS5;
    $session->save();
}

function makeStatsTrophy(Game $game, TrophyType $type, TrophyRarity $rarity, float $earnedRate): void
{
    $trophy = new Trophy;
    $trophy->gaming_game_id = $game->id;
    $trophy->trophy_id = (string) random_int(1, 999999);
    $trophy->trophy_group_id = 'default';
    $trophy->name = "Trophy {$rarity->label()} {$type->label()}";
    $trophy->type = $type;
    $trophy->rarity = $rarity;
    $trophy->is_earned = true;
    $trophy->earned_rate = $earnedRate;
    $trophy->save();
}

// ── hoursPerMonth ─────────────────────────────────────────────────────────────

it('sums session hours per month for the specific game', function (): void {
    $game = makeStatsGame();
    $other = makeStatsGame();

    $thisMonth = CarbonImmutable::now()->startOfMonth()->addDays(5);
    $lastMonth = CarbonImmutable::now()->subMonth()->startOfMonth()->addDays(5);

    makeStatsSession($game, $thisMonth, 120);         // 2h this game
    makeStatsSession($game, $lastMonth, 60);          // 1h this game
    makeStatsSession($other, $thisMonth, 300);        // 5h other game — must not appear

    $stats = app(CalculateGameStats::class)->handle($game);

    $thisValue = end($stats->hoursPerMonth['values']);
    $prevValue = $stats->hoursPerMonth['values'][count($stats->hoursPerMonth['values']) - 2];

    expect($thisValue)->toBe(2.0)
        ->and($prevValue)->toBe(1.0);
});

it('returns empty arrays when game has no sessions', function (): void {
    $game = makeStatsGame();

    $stats = app(CalculateGameStats::class)->handle($game);

    expect($stats->hoursPerMonth['labels'])->toBe([])
        ->and($stats->hoursPerMonth['values'])->toBe([]);
});

// ── weekdayActivity ───────────────────────────────────────────────────────────

it('counts sessions per weekday for the specific game', function (): void {
    $game = makeStatsGame();

    $monday = CarbonImmutable::now()->startOfWeek();    // ISODOW 1
    $wednesday = $monday->addDays(2);                   // ISODOW 3

    makeStatsSession($game, $monday, 60);
    makeStatsSession($game, $monday->addHours(4), 60);
    makeStatsSession($game, $wednesday, 60);

    $stats = app(CalculateGameStats::class)->handle($game);

    expect($stats->weekdayActivity['labels'])->toBe(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
        ->and($stats->weekdayActivity['values'][0])->toBe(2)   // Monday
        ->and($stats->weekdayActivity['values'][2])->toBe(1);  // Wednesday
});

// ── shortestSessionMinutes / longestSessionMinutes ────────────────────────────

it('returns shortest and longest session durations', function (): void {
    $game = makeStatsGame();
    $base = CarbonImmutable::now()->startOfMonth()->addDays(1);

    makeStatsSession($game, $base, 15);
    makeStatsSession($game, $base->addHours(2), 90);
    makeStatsSession($game, $base->addHours(5), 45);

    $stats = app(CalculateGameStats::class)->handle($game);

    expect($stats->shortestSessionMinutes)->toBe(15)
        ->and($stats->longestSessionMinutes)->toBe(90);
});

it('calculates average session duration', function (): void {
    $game = makeStatsGame();
    $base = CarbonImmutable::now()->startOfMonth()->addDays(1);

    makeStatsSession($game, $base, 30);
    makeStatsSession($game, $base->addHours(2), 60);
    makeStatsSession($game, $base->addHours(5), 90);

    $stats = app(CalculateGameStats::class)->handle($game);

    expect($stats->avgSessionMinutes)->toBe(60);
});

it('returns null extremes when game has no sessions', function (): void {
    $game = makeStatsGame();

    $stats = app(CalculateGameStats::class)->handle($game);

    expect($stats->shortestSessionMinutes)->toBeNull()
        ->and($stats->avgSessionMinutes)->toBeNull()
        ->and($stats->longestSessionMinutes)->toBeNull();
});

// ── rarityDistribution ────────────────────────────────────────────────────────

it('groups earned trophies by rarity', function (): void {
    $game = makeStatsGame(hours: 10.0, trophyEarnedCount: 3);

    makeStatsTrophy($game, TrophyType::Bronze, TrophyRarity::UltraRare, 0.5);
    makeStatsTrophy($game, TrophyType::Silver, TrophyRarity::UltraRare, 1.2);
    makeStatsTrophy($game, TrophyType::Gold, TrophyRarity::Rare, 15.0);

    $stats = app(CalculateGameStats::class)->handle($game);

    expect($stats->rarityDistribution['labels'])->toContain('Ultra Rare')
        ->and($stats->rarityDistribution['labels'])->toContain('Rare');

    $ultraRareIndex = array_search('Ultra Rare', $stats->rarityDistribution['labels']);
    expect($stats->rarityDistribution['values'][$ultraRareIndex])->toBe(2);
});

it('omits rarity buckets with zero earned trophies', function (): void {
    $game = makeStatsGame(hours: 5.0, trophyEarnedCount: 1);

    makeStatsTrophy($game, TrophyType::Bronze, TrophyRarity::Common, 50.0);

    $stats = app(CalculateGameStats::class)->handle($game);

    expect($stats->rarityDistribution['labels'])->toBe(['Common'])
        ->and($stats->rarityDistribution['values'])->toBe([1]);
});

// ── trophiesPerHour ───────────────────────────────────────────────────────────

it('calculates trophies per hour', function (): void {
    $game = makeStatsGame(hours: 10.0, trophyEarnedCount: 25);

    $stats = app(CalculateGameStats::class)->handle($game);

    expect($stats->trophiesPerHour)->toBe(2.5);
});

it('returns zero trophies per hour when game has no hours', function (): void {
    $game = makeStatsGame(hours: 0.0, trophyEarnedCount: 5);

    $stats = app(CalculateGameStats::class)->handle($game);

    expect($stats->trophiesPerHour)->toBe(0.0);
});

// ── hardestEarnedTrophies ─────────────────────────────────────────────────────

it('returns top 5 hardest earned trophies ordered by earned rate ascending', function (): void {
    $game = makeStatsGame(hours: 20.0, trophyEarnedCount: 6);

    makeStatsTrophy($game, TrophyType::Bronze, TrophyRarity::Common, 50.0);
    makeStatsTrophy($game, TrophyType::Silver, TrophyRarity::Uncommon, 20.0);
    makeStatsTrophy($game, TrophyType::Gold, TrophyRarity::Rare, 5.0);
    makeStatsTrophy($game, TrophyType::Platinum, TrophyRarity::UltraRare, 0.5);
    makeStatsTrophy($game, TrophyType::Bronze, TrophyRarity::VeryRare, 2.0);
    makeStatsTrophy($game, TrophyType::Silver, TrophyRarity::Rare, 10.0);

    $stats = app(CalculateGameStats::class)->handle($game);

    expect($stats->hardestEarnedTrophies)->toHaveCount(5);

    $rates = array_column($stats->hardestEarnedTrophies, 'earnedRate');
    expect($rates[0])->toBe(0.5)
        ->and($rates[1])->toBe(2.0)
        ->and($rates[2])->toBe(5.0);
});

it('returns empty array when no trophies are earned', function (): void {
    $game = makeStatsGame();

    $stats = app(CalculateGameStats::class)->handle($game);

    expect($stats->hardestEarnedTrophies)->toBe([]);
});

<?php

declare(strict_types=1);

use App\Modules\Gaming\Enums\Platform;
use App\Modules\Gaming\Enums\TrophyType;
use App\Modules\Gaming\Insights\HoursPerMonth;
use App\Modules\Gaming\Insights\SessionsPerWeekday;
use App\Modules\Gaming\Insights\TrophiesPerMonth;
use App\Modules\Gaming\Models\Game;
use App\Modules\Gaming\Models\PlaySession;
use App\Modules\Gaming\Models\Trophy;
use Carbon\CarbonImmutable;

function makeSession(CarbonImmutable $startedAt, int $durationMinutes): void
{
    $game = Game::first() ?? (function (): Game {
        $g = new Game;
        $g->name = 'Test Game';
        $g->platform = Platform::PS5;
        $g->save();

        return $g;
    })();

    $session = new PlaySession;
    $session->gaming_game_id = $game->id;
    $session->started_at = $startedAt;
    $session->ended_at = $startedAt->addMinutes($durationMinutes);
    $session->duration_minutes = $durationMinutes;
    $session->platform = Platform::PS5;
    $session->save();
}

function makeTrophy(CarbonImmutable $earnedAt): void
{
    $game = Game::first() ?? (function (): Game {
        $g = new Game;
        $g->name = 'Test Game';
        $g->platform = Platform::PS5;
        $g->save();

        return $g;
    })();

    $trophy = new Trophy;
    $trophy->gaming_game_id = $game->id;
    $trophy->trophy_id = (string) random_int(1, 999999);
    $trophy->trophy_group_id = 'default';
    $trophy->name = 'Test Trophy';
    $trophy->type = TrophyType::Bronze;
    $trophy->is_earned = true;
    $trophy->earned_at = $earnedAt;
    $trophy->save();
}

// ── HoursPerMonth ─────────────────────────────────────────────────────────────

it('sums session minutes into hours per month', function (): void {
    $thisMonth = CarbonImmutable::now()->startOfMonth()->addDays(5);
    $lastMonth = CarbonImmutable::now()->subMonth()->startOfMonth()->addDays(5);

    makeSession($thisMonth, 120);            // 2h
    makeSession($thisMonth->addHours(3), 60);  // 1h → total 3h this month
    makeSession($lastMonth, 90);             // 1.5h last month

    $result = app(HoursPerMonth::class)->calculate(12);

    expect($result['values'])->toHaveCount(12);

    $thisMonthValue = $result['values'][11];
    $lastMonthValue = $result['values'][10];

    expect($thisMonthValue)->toBe(3.0)
        ->and($lastMonthValue)->toBe(1.5);
});

it('fills months with no sessions as zero', function (): void {
    $result = app(HoursPerMonth::class)->calculate(12);

    expect($result['values'])->each->toBe(0.0);
    expect($result['labels'])->toHaveCount(12);
});

it('returns exactly the requested number of months', function (): void {
    $result = app(HoursPerMonth::class)->calculate(6);

    expect($result['labels'])->toHaveCount(6)
        ->and($result['values'])->toHaveCount(6);
});

// ── SessionsPerWeekday ────────────────────────────────────────────────────────

it('counts sessions per weekday', function (): void {
    // Find the most recent Monday and Wednesday
    $monday = CarbonImmutable::now()->startOfWeek(); // Monday
    $wednesday = $monday->addDays(2);

    makeSession($monday, 60);
    makeSession($monday->addHours(3), 60);
    makeSession($wednesday, 60);

    $result = app(SessionsPerWeekday::class)->calculate();

    expect($result['labels'])->toBe(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
        ->and($result['values'][0])->toBe(2)  // Monday
        ->and($result['values'][2])->toBe(1); // Wednesday
});

it('returns seven days even with no sessions', function (): void {
    $result = app(SessionsPerWeekday::class)->calculate();

    expect($result['labels'])->toHaveCount(7)
        ->and($result['values'])->toHaveCount(7)
        ->and($result['values'])->each->toBe(0);
});

// ── TrophiesPerMonth ──────────────────────────────────────────────────────────

it('counts trophies earned per month', function (): void {
    $thisMonth = CarbonImmutable::now()->startOfMonth()->addDays(5);
    $lastMonth = CarbonImmutable::now()->subMonth()->startOfMonth()->addDays(5);

    makeTrophy($thisMonth);
    makeTrophy($thisMonth);
    makeTrophy($thisMonth);
    makeTrophy($lastMonth);

    $result = app(TrophiesPerMonth::class)->calculate(12);

    expect($result['values'])->toHaveCount(12)
        ->and($result['values'][11])->toBe(3)
        ->and($result['values'][10])->toBe(1);
});

it('fills months with no trophies as zero', function (): void {
    $result = app(TrophiesPerMonth::class)->calculate(12);

    expect($result['values'])->each->toBe(0);
});

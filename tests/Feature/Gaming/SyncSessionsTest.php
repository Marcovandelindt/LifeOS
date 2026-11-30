<?php

declare(strict_types=1);

use App\Core\Import\ExternalIdentifier;
use App\Modules\Gaming\Actions\SyncSessions;
use App\Modules\Gaming\Enums\Platform;
use App\Modules\Gaming\Events\GameStarted;
use App\Modules\Gaming\Models\Game;
use App\Modules\Gaming\Models\PlaySession;
use App\Modules\Gaming\Services\PsTimeTrackerScraper;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    config(['services.playstation.username' => 'marco']);
});

function makeGameWithIdentifier(string $name = 'Spider-Man', string $platform = 'PS5'): Game
{
    $game = new Game;
    $game->name = $name;
    $game->platform = Platform::PS5;
    $game->save();

    $ext = new ExternalIdentifier;
    $ext->source = 'ps-timetracker';
    $ext->external_id = "{$name}:{$platform}";
    $ext->identifiable_type = Game::class;
    $ext->identifiable_id = $game->id;
    $ext->save();

    return $game;
}

function scrapedSession(string $name = 'Spider-Man', string $startedAt = '2026-11-01 10:00:00'): array
{
    return [
        'gameName' => $name,
        'platform' => 'PS5',
        'startedAt' => $startedAt,
        'endedAt' => '2026-11-01 11:30:00',
        'durationMinutes' => 90,
    ];
}

function mockScraper(array $sessions): void
{
    test()->mock(PsTimeTrackerScraper::class)
        ->shouldReceive('scrapeSessionsPage')
        ->andReturn(['sessions' => $sessions, 'hasMore' => false])
        ->shouldReceive('normalizeGameName')
        ->andReturnArg(0);
}

it('creates sessions for a known game', function (): void {
    makeGameWithIdentifier();
    mockScraper([scrapedSession()]);

    app(SyncSessions::class)->handle('cookie');

    $this->assertDatabaseHas('gaming_sessions', [
        'started_at' => '2026-11-01 10:00:00',
        'duration_minutes' => 90,
    ]);
});

it('skips sessions for unknown games', function (): void {
    mockScraper([scrapedSession('Unknown Game')]);

    app(SyncSessions::class)->handle('cookie');

    expect(DB::table('gaming_sessions')->count())->toBe(0);
});

it('is idempotent — running twice creates no duplicate sessions', function (): void {
    makeGameWithIdentifier();
    mockScraper([scrapedSession()]);

    app(SyncSessions::class)->handle('cookie');
    app(SyncSessions::class)->handle('cookie');

    expect(DB::table('gaming_sessions')->count())->toBe(1);
});

it('dispatches GameStarted when first session is inserted', function (): void {
    Event::fake([GameStarted::class]);

    makeGameWithIdentifier();
    mockScraper([scrapedSession()]);

    app(SyncSessions::class)->handle('cookie');

    Event::assertDispatched(GameStarted::class);
});

it('does not dispatch GameStarted when game already had sessions', function (): void {
    Event::fake([GameStarted::class]);

    $game = makeGameWithIdentifier();
    $session = new PlaySession;
    $session->gaming_game_id = $game->id;
    $session->started_at = '2026-10-01 10:00:00';
    $session->ended_at = '2026-10-01 11:00:00';
    $session->duration_minutes = 60;
    $session->platform = Platform::PS5;
    $session->save();

    mockScraper([scrapedSession()]);

    app(SyncSessions::class)->handle('cookie');

    Event::assertNotDispatched(GameStarted::class);
});

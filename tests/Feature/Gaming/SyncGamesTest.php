<?php

declare(strict_types=1);

use App\Core\Import\ExternalIdentifier;
use App\Modules\Gaming\Actions\SyncGames;
use App\Modules\Gaming\Models\Game;
use App\Modules\Gaming\Services\PsTimeTrackerScraper;

beforeEach(function (): void {
    config(['services.playstation.username' => 'marco']);
});

function scrapedGame(string $name = 'Spider-Man', string $platform = 'PS5', float $hours = 12.5): array
{
    return [
        'name' => $name,
        'platform' => $platform,
        'imageUrl' => null,
        'hours' => $hours,
        'sessions' => 4,
        'avgMinutes' => 90,
        'lastPlayedOn' => '2026-11-01',
        'trophies' => null,
        'completion' => null,
        'psnUrl' => null,
    ];
}

it('creates a new game from scraper data', function (): void {
    $this->mock(PsTimeTrackerScraper::class)
        ->shouldReceive('scrapeGames')->andReturn([scrapedGame()])
        ->shouldReceive('normalizeGameName')->andReturnArg(0);

    app(SyncGames::class)->handle('cookie');

    $this->assertDatabaseHas('gaming_games', ['name' => 'Spider-Man', 'hours' => 12.5]);
    expect(ExternalIdentifier::query()->where('source', 'ps-timetracker')->count())->toBe(1);
});

it('updates an existing game on second run', function (): void {
    $this->mock(PsTimeTrackerScraper::class)
        ->shouldReceive('scrapeGames')->andReturn([scrapedGame()])
        ->shouldReceive('normalizeGameName')->andReturnArg(0);

    app(SyncGames::class)->handle('cookie');
    app(SyncGames::class)->handle('cookie');

    expect(Game::count())->toBe(1);
});

it('updates hours when game is synced again with new data', function (): void {
    $mock = $this->mock(PsTimeTrackerScraper::class);
    $mock->shouldReceive('normalizeGameName')->andReturnArg(0);
    $mock->shouldReceive('scrapeGames')->once()->andReturn([scrapedGame(hours: 12.5)]);
    $mock->shouldReceive('scrapeGames')->once()->andReturn([scrapedGame(hours: 20.0)]);

    app(SyncGames::class)->handle('cookie');
    app(SyncGames::class)->handle('cookie');

    expect(Game::first()->hours)->toBe(20.0);
});

it('strips trademark symbols from game names', function (): void {
    $this->mock(PsTimeTrackerScraper::class)
        ->shouldReceive('scrapeGames')->andReturn([scrapedGame('Spider-Man™')])
        ->shouldReceive('normalizeGameName')
        ->with('Spider-Man™')
        ->andReturn('Spider-Man');

    app(SyncGames::class)->handle('cookie');

    $this->assertDatabaseHas('gaming_games', ['name' => 'Spider-Man']);
});

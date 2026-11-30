<?php

declare(strict_types=1);

use App\Modules\Gaming\Actions\FetchTrophies;
use App\Modules\Gaming\Enums\Platform;
use App\Modules\Gaming\Events\GameCompleted;
use App\Modules\Gaming\Models\Game;
use App\Modules\Gaming\Services\PsnTrophyDetailService;
use Illuminate\Support\Facades\Event;

it('dispatches GameCompleted when platinum is earned for the first time', function (): void {
    Event::fake([GameCompleted::class]);

    $game = new Game;
    $game->name = 'Spider-Man';
    $game->platform = Platform::PS5;
    $game->np_communication_id = 'NPWR12345_00';
    $game->save();

    $this->mock(PsnTrophyDetailService::class)
        ->shouldReceive('fetchAndStore')
        ->andReturnUsing(function (Game $g): int {
            $g->completed_at = now();
            $g->trophies_synced_at = now();
            $g->save();

            return 50;
        });

    app(FetchTrophies::class)->handle($game);

    Event::assertDispatched(GameCompleted::class);
});

it('does not dispatch GameCompleted when game was already completed', function (): void {
    Event::fake([GameCompleted::class]);

    $game = new Game;
    $game->name = 'Spider-Man';
    $game->platform = Platform::PS5;
    $game->np_communication_id = 'NPWR12345_00';
    $game->completed_at = now()->subDay();
    $game->save();

    $this->mock(PsnTrophyDetailService::class)
        ->shouldReceive('fetchAndStore')
        ->andReturnUsing(function (Game $g): int {
            $g->trophies_synced_at = now();
            $g->save();

            return 50;
        });

    app(FetchTrophies::class)->handle($game);

    Event::assertNotDispatched(GameCompleted::class);
});

it('returns the trophy count from the service', function (): void {
    $game = new Game;
    $game->name = 'Spider-Man';
    $game->platform = Platform::PS5;
    $game->np_communication_id = 'NPWR12345_00';
    $game->save();

    $this->mock(PsnTrophyDetailService::class)
        ->shouldReceive('fetchAndStore')
        ->andReturn(78);

    $count = app(FetchTrophies::class)->handle($game);

    expect($count)->toBe(78);
});

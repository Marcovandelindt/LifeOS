<?php

declare(strict_types=1);

use App\Modules\Gaming\Actions\FetchCoverImage;
use App\Modules\Gaming\Enums\Platform;
use App\Modules\Gaming\Models\Game;
use App\Modules\Gaming\Services\IgdbService;

it('sets image_url when igdb returns a cover', function (): void {
    $game = new Game;
    $game->name = 'Spider-Man';
    $game->platform = Platform::PS5;
    $game->save();

    $this->mock(IgdbService::class)
        ->shouldReceive('getCoverForGame')
        ->with('Spider-Man')
        ->andReturn('https://cdn.igdb.com/t_cover_big/abc.jpg');

    app(FetchCoverImage::class)->handle($game);

    $game->refresh();
    expect($game->image_url)->toBe('https://cdn.igdb.com/t_cover_big/abc.jpg');
});

it('leaves image_url unchanged when igdb returns null', function (): void {
    $game = new Game;
    $game->name = 'Unknown Game';
    $game->platform = Platform::PS5;
    $game->image_url = 'https://example.com/existing.jpg';
    $game->save();

    $this->mock(IgdbService::class)
        ->shouldReceive('getCoverForGame')
        ->andReturn(null);

    app(FetchCoverImage::class)->handle($game);

    $game->refresh();
    expect($game->image_url)->toBe('https://example.com/existing.jpg');
});

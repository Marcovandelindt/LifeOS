<?php

declare(strict_types=1);

use App\Modules\Gaming\Actions\UpdateGame;
use App\Modules\Gaming\Data\UpdateGameData;
use App\Modules\Gaming\Enums\Platform;
use App\Modules\Gaming\Models\Game;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function makeGame(): Game
{
    $game = new Game;
    $game->name = 'Test Game';
    $game->platform = Platform::PS5;
    $game->save();

    return $game;
}

it('updates price, rating and image url', function (): void {
    $game = makeGame();
    $data = new UpdateGameData(null, 'https://example.com/cover.jpg', 29.99, 8);

    app(UpdateGame::class)->handle($game, $data);

    $game->refresh();
    expect($game->image_url)->toBe('https://example.com/cover.jpg')
        ->and($game->price)->toBe(29.99)
        ->and($game->user_rating)->toBe(8);
});

it('stores uploaded cover and sets image_url', function (): void {
    Storage::fake('public');

    $game = makeGame();
    $file = UploadedFile::fake()->create('cover.jpg', 100, 'image/jpeg');
    $data = new UpdateGameData($file, null, null, null);

    app(UpdateGame::class)->handle($game, $data);

    $game->refresh();
    expect($game->image_url)->toStartWith('/storage/gaming/covers/');
    Storage::disk('public')->assertExists(
        str_replace('/storage/', '', (string) $game->image_url)
    );
});

it('clears image_url when no file and empty url', function (): void {
    $game = makeGame();
    $game->image_url = 'https://example.com/old.jpg';
    $game->save();

    $data = new UpdateGameData(null, '', null, null);

    app(UpdateGame::class)->handle($game, $data);

    $game->refresh();
    expect($game->image_url)->toBeNull();
});

it('file takes precedence over url', function (): void {
    Storage::fake('public');

    $game = makeGame();
    $file = UploadedFile::fake()->create('cover.jpg', 100, 'image/jpeg');
    $data = new UpdateGameData($file, 'https://example.com/should-be-ignored.jpg', null, null);

    app(UpdateGame::class)->handle($game, $data);

    $game->refresh();
    expect($game->image_url)->toStartWith('/storage/gaming/covers/');
});

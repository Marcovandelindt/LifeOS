<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Actions;

use App\Modules\Gaming\Data\UpdateGameData;
use App\Modules\Gaming\Models\Game;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final readonly class UpdateGame
{
    public function handle(Game $game, UpdateGameData $data): void
    {
        DB::transaction(function () use ($game, $data): void {
            if ($data->coverFile instanceof UploadedFile) {
                $path = $data->coverFile->store('gaming/covers', 'public');
                $game->image_url = Storage::url((string) $path);
            } else {
                $game->image_url = $data->imageUrl ?: null;
            }
            $game->price = $data->price;
            $game->user_rating = $data->userRating;
            $game->save();
        });
    }
}

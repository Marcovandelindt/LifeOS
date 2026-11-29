<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Actions;

use App\Modules\Gaming\Models\Game;
use App\Modules\Gaming\Models\Genre;
use App\Modules\Gaming\Services\IgdbService;

final readonly class FetchGenres
{
    public function __construct(private IgdbService $igdbService) {}

    public function handle(Game $game): void
    {
        $genres = $this->igdbService->getGenresForGame($game->name);

        $genreIds = [];

        foreach ($genres as $name) {
            $genre = Genre::query()->where('name', $name)->first();

            if (! $genre instanceof Genre) {
                $genre = new Genre;
                $genre->name = $name;
                $genre->save();
            }

            $genreIds[] = $genre->id;
        }

        $game->genres()->sync($genreIds);
    }
}

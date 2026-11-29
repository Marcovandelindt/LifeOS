<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Actions;

use App\Modules\Gaming\Models\Game;
use App\Modules\Gaming\Services\IgdbService;

final readonly class FetchCoverImage
{
    public function __construct(private IgdbService $igdb) {}

    public function handle(Game $game): void
    {
        $url = $this->igdb->getCoverForGame($game->name);

        if ($url === null) {
            return;
        }

        $game->image_url = $url;
        $game->save();
    }
}

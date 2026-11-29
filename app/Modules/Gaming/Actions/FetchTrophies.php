<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Actions;

use App\Modules\Gaming\Events\GameCompleted;
use App\Modules\Gaming\Models\Game;
use App\Modules\Gaming\Services\PsnTrophyDetailService;
use Carbon\CarbonImmutable;

final readonly class FetchTrophies
{
    public function __construct(private PsnTrophyDetailService $trophyDetailService) {}

    public function handle(Game $game): int
    {
        $wasCompleted = $game->completed_at !== null;

        $count = $this->trophyDetailService->fetchAndStore($game);
        $game->refresh();

        if (! $wasCompleted && $game->completed_at instanceof CarbonImmutable) {
            GameCompleted::dispatch($game, $game->completed_at);
        }

        return $count;
    }
}

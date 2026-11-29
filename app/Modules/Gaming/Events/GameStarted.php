<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Events;

use App\Modules\Gaming\Models\Game;
use App\Modules\Gaming\Models\PlaySession;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class GameStarted
{
    use Dispatchable;

    public function __construct(
        public Game $game,
        public PlaySession $firstSession,
    ) {}
}

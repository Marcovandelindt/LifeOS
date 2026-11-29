<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Jobs;

use App\Modules\Gaming\Actions\FetchCoverImage;
use App\Modules\Gaming\Models\Game;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\FailOnTimeout;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

#[Tries(3)]
#[Backoff(30, 60, 120)]
#[Timeout(30)]
#[FailOnTimeout]
#[DeleteWhenMissingModels]
final class FetchCoverImageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly Game $game) {}

    public function handle(FetchCoverImage $action): void
    {
        $action->handle($this->game);
    }
}

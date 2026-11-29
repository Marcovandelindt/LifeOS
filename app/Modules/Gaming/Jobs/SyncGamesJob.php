<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Jobs;

use App\Modules\Gaming\Actions\SyncGames;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\FailOnTimeout;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

#[Tries(3)]
#[Backoff(30, 60, 120)]
#[Timeout(120)]
#[FailOnTimeout]
final class SyncGamesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly string $cookie) {}

    public function handle(SyncGames $action): void
    {
        $action->handle($this->cookie);
    }
}

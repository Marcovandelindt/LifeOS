<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Listeners;

use App\Core\Timeline\Actions\RecordTimelineEvent;
use App\Modules\Gaming\Events\GameStarted;

final readonly class WriteGameStartedToTimeline
{
    public function __construct(private RecordTimelineEvent $recordEvent) {}

    public function handle(GameStarted $event): void
    {
        $this->recordEvent->handle(
            module: 'gaming',
            type: 'game_started',
            subject: $event->game,
            title: "Started playing {$event->game->displayName()}",
            occurredAt: $event->firstSession->started_at,
        );
    }
}

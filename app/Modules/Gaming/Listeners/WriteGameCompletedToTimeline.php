<?php

declare(strict_types=1);

namespace App\Modules\Gaming\Listeners;

use App\Core\Timeline\Actions\RecordTimelineEvent;
use App\Modules\Gaming\Events\GameCompleted;

final readonly class WriteGameCompletedToTimeline
{
    public function __construct(private RecordTimelineEvent $recordEvent) {}

    public function handle(GameCompleted $event): void
    {
        $this->recordEvent->handle(
            module: 'gaming',
            type: 'game_completed',
            subject: $event->game,
            title: "Completed {$event->game->displayName()}",
            occurredAt: $event->completedAt,
        );
    }
}

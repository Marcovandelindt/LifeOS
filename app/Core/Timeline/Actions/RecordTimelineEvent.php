<?php

declare(strict_types=1);

namespace App\Core\Timeline\Actions;

use App\Core\Timeline\TimelineEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

final readonly class RecordTimelineEvent
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function handle(
        string $module,
        string $type,
        Model $subject,
        string $title,
        CarbonImmutable $occurredAt,
        ?string $description = null,
        ?array $metadata = null,
    ): TimelineEvent {
        $event = new TimelineEvent;
        $event->module = $module;
        $event->type = $type;
        $key = $subject->getKey();

        $event->subject_type = $subject::class;
        $event->subject_id = match (true) {
            is_string($key) => $key,
            is_int($key) => (string) $key,
            default => '',
        };
        $event->title = $title;
        $event->description = $description;
        $event->metadata = $metadata;
        $event->occurred_at = $occurredAt;
        $event->save();

        return $event;
    }
}

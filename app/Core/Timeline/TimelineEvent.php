<?php

declare(strict_types=1);

namespace App\Core\Timeline;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $module
 * @property string $type
 * @property string $subject_type
 * @property string $subject_id
 * @property string $title
 * @property string|null $description
 * @property array<string, mixed>|null $metadata
 * @property CarbonImmutable $occurred_at
 */
#[Table('timeline_events')]
final class TimelineEvent extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'occurred_at' => 'immutable_datetime',
        ];
    }
}

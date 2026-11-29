<?php

declare(strict_types=1);

namespace App\Core\EntityLink;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $source_type
 * @property string $source_id
 * @property string $target_type
 * @property string $target_id
 * @property string $relation
 * @property CarbonImmutable $created_at
 */
#[Table('entity_links')]
final class EntityLink extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
        ];
    }
}

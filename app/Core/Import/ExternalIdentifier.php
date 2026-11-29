<?php

declare(strict_types=1);

namespace App\Core\Import;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $source
 * @property string $external_id
 * @property string $identifiable_type
 * @property string $identifiable_id
 * @property CarbonImmutable $created_at
 */
#[Table('external_identifiers')]
final class ExternalIdentifier extends Model
{
    public $timestamps = false;

    protected static function booting(): void
    {
        self::creating(function (self $model): void {
            $model->created_at ??= CarbonImmutable::now();
        });
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
        ];
    }
}

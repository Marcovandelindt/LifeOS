<?php

declare(strict_types=1);

namespace App\Core\Import;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $import_batch_id
 * @property string $source
 * @property string|null $source_key
 * @property array<string, mixed> $payload
 * @property CarbonImmutable $fetched_at
 */
#[Table('raw_payloads')]
final class RawPayload extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'fetched_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<ImportBatch, $this> */
    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }
}

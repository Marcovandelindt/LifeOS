<?php

declare(strict_types=1);

namespace App\Core\Import;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $source
 * @property ImportBatchStatus $status
 * @property int $total_received
 * @property int $total_created
 * @property int $total_updated
 * @property int $total_skipped
 * @property int $total_failed
 * @property string|null $error_message
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $finished_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Table('import_batches')]
final class ImportBatch extends Model
{
    use HasUlids;

    protected function casts(): array
    {
        return [
            'status' => ImportBatchStatus::class,
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}

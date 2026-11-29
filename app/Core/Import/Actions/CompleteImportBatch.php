<?php

declare(strict_types=1);

namespace App\Core\Import\Actions;

use App\Core\Import\ImportBatch;
use App\Core\Import\ImportBatchStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class CompleteImportBatch
{
    public function handle(
        ImportBatch $batch,
        int $received,
        int $created,
        int $updated,
        int $skipped,
        int $failed,
        ?string $errorMessage = null,
    ): ImportBatch {
        return DB::transaction(function () use ($batch, $received, $created, $updated, $skipped, $failed, $errorMessage): ImportBatch {
            $batch->total_received = $received;
            $batch->total_created = $created;
            $batch->total_updated = $updated;
            $batch->total_skipped = $skipped;
            $batch->total_failed = $failed;
            $batch->error_message = $errorMessage;
            $batch->status = $errorMessage !== null ? ImportBatchStatus::Failed : ImportBatchStatus::Completed;
            $batch->finished_at = CarbonImmutable::now();
            $batch->save();

            return $batch;
        });
    }
}

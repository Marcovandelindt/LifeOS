<?php

declare(strict_types=1);

namespace App\Core\Import\Actions;

use App\Core\Import\ImportBatch;
use App\Core\Import\ImportBatchStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class CreateImportBatch
{
    public function handle(string $source): ImportBatch
    {
        return DB::transaction(function () use ($source): ImportBatch {
            $batch = new ImportBatch;
            $batch->source = $source;
            $batch->status = ImportBatchStatus::Running;
            $batch->started_at = CarbonImmutable::now();
            $batch->save();

            return $batch;
        });
    }
}

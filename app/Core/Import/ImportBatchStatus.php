<?php

declare(strict_types=1);

namespace App\Core\Import;

enum ImportBatchStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
}

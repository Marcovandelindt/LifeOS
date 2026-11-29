<?php

declare(strict_types=1);

namespace App\Modules\Sandbox\Models;

use App\Core\Audit\RecordsAuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $title
 * @property string|null $note
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Table('sandbox_items')]
#[Fillable(['title', 'note'])]
final class SandboxItem extends Model
{
    use HasUlids;
    use RecordsAuditLog;

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Core\Audit;

use Carbon\CarbonImmutable;

trait RecordsAuditLog
{
    public static function bootRecordsAuditLog(): void
    {
        static::created(function (self $model): void {
            $model->writeAuditLog('created', [], $model->getAttributes());
        });

        static::updated(function (self $model): void {
            $model->writeAuditLog('updated', $model->getOriginal(), $model->getChanges());
        });

        static::deleted(function (self $model): void {
            $model->writeAuditLog('deleted', $model->getAttributes(), []);
        });
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    private function writeAuditLog(string $event, array $oldValues, array $newValues): void
    {
        AuditLog::insert([
            'auditable_type' => static::class,
            'auditable_id' => $this->auditableId(),
            'event' => $event,
            'old_values' => $oldValues !== [] ? json_encode($oldValues) : null,
            'new_values' => $newValues !== [] ? json_encode($newValues) : null,
            'cause_type' => null,
            'cause_id' => null,
            'audited_at' => CarbonImmutable::now(),
        ]);
    }

    private function auditableId(): string
    {
        $key = $this->getKey();

        return match (true) {
            is_string($key) => $key,
            is_int($key) => (string) $key,
            default => '',
        };
    }
}

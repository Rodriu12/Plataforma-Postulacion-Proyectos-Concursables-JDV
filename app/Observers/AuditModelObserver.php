<?php

namespace App\Observers;

use App\Services\AuditService;
use Illuminate\Database\Eloquent\Model;

class AuditModelObserver
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    public function created(Model $model): void
    {
        $this->audit->record(
            action: 'created',
            module: AuditService::moduleFor($model),
            subject: $model,
            newValues: $model->getAttributes(),
        );
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();
        $oldValues = [];
        $newValues = [];

        foreach ($changes as $key => $value) {
            if (in_array($key, ['created_at', 'updated_at'], true)) {
                continue;
            }

            $oldValues[$key] = $model->getOriginal($key);
            $newValues[$key] = $value;
        }

        if ($newValues === []) {
            return;
        }

        $this->audit->record(
            action: 'updated',
            module: AuditService::moduleFor($model),
            subject: $model,
            oldValues: $oldValues,
            newValues: $newValues,
        );
    }

    public function deleted(Model $model): void
    {
        $this->audit->record(
            action: 'deleted',
            module: AuditService::moduleFor($model),
            subject: $model,
            oldValues: $model->getAttributes(),
        );
    }
}

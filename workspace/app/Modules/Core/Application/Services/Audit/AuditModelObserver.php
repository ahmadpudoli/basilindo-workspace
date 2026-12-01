<?php

namespace App\Modules\Core\Application\Services\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditModelObserver
{
    public function created(Model $model): void
    {
        app(AuditLogger::class)->record(
            $this->action($model, 'created'),
            $model,
            metadata: ['source' => 'model_observer'],
            newValues: app(AuditLogger::class)->sanitizeSnapshot($model->getAttributes()),
        );
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();
        $changes = collect($changes)->except(['created_at', 'updated_at'])->all();
        if ($changes === []) {
            return;
        }

        $old = [];
        foreach (array_keys($changes) as $field) {
            $old[$field] = $model->getOriginal($field);
        }

        app(AuditLogger::class)->recordChange(
            $this->action($model, 'updated'),
            $model,
            app(AuditLogger::class)->sanitizeSnapshot($old),
            app(AuditLogger::class)->sanitizeSnapshot($changes),
            metadata: ['source' => 'model_observer', 'changed_fields' => array_keys($changes)],
        );
    }

    public function deleted(Model $model): void
    {
        app(AuditLogger::class)->recordChange(
            $this->action($model, method_exists($model, 'isForceDeleting') && $model->isForceDeleting() ? 'force_deleted' : 'deleted'),
            $model,
            app(AuditLogger::class)->sanitizeSnapshot($model->getOriginal()),
            ['deleted_at' => now()->toIso8601String()],
            metadata: ['source' => 'model_observer'],
        );
    }

    private function action(Model $model, string $verb): string
    {
        $resource = Str::snake(class_basename($model));
        $module = match (true) {
            str_contains($model::class, '\\HRIS\\') => 'hris',
            str_contains($model::class, '\\CRM\\') => 'crm',
            str_contains($model::class, '\\Integration\\') => 'integration',
            str_contains($model::class, '\\Core\\Notifications\\') => 'notifications',
            str_contains($model::class, '\\ProjectManagement\\') || $model instanceof \Core\Models\Project => 'project_management',
            str_contains($model::class, '\\Company\\') || in_array($model::class, [\Core\Models\Company::class, \Core\Models\Vendor::class], true) => 'company',
            str_contains($model::class, '\\DocumentManagement\\') => 'documents',
            str_starts_with($model::class, 'Core\\Models\\') => 'core',
            default => 'workspace',
        };

        return $module.'.'.$resource.'.'.$verb;
    }
}

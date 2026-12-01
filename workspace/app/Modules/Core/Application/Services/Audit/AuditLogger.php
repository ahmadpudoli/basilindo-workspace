<?php

namespace App\Modules\Core\Application\Services\Audit;

use Core\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;
use RuntimeException;

class AuditLogger
{
    public const REQUEST_EVENT_COUNT = 'workspace.audit.events_written';

    public function record(string $action, ?Model $subject = null, ?int $companyId = null, array $metadata = [], ?array $oldValues = null, ?array $newValues = null): AuditLog
    {
        $request = Request::instance();
        $userAgent = Str::limit((string) $request->userAgent(), 1000, '');
        $attributes = [
            'company_id' => $companyId ?? $this->companyId($subject),
            'actor_id' => Auth::id(),
            'action' => $action,
            'module' => Str::before($action, '.') ?: 'system',
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'request_id' => $request->header('X-Request-ID') ?: $request->header('X-Correlation-ID'),
            'ip_address' => $request->ip(),
            'user_agent' => $userAgent ?: null,
            'device' => $this->device($userAgent),
            'http_method' => $request->method(),
            'route_name' => $request->route()?->getName(),
            'metadata' => $this->sanitizeSnapshot($metadata),
            'old_values' => $oldValues === null ? null : $this->sanitizeSnapshot($oldValues),
            'new_values' => $newValues === null ? null : $this->sanitizeSnapshot($newValues),
            'created_at' => now(),
        ];

        if (! \Illuminate\Support\Facades\Schema::connection('core')->hasTable('audit_logs')) {
            throw new RuntimeException('Tabel audit_logs pada koneksi core tidak tersedia. Jalankan migration audit sebelum menerima perubahan data.');
        }

        $event = AuditLog::create($attributes);
        $request->attributes->set(self::REQUEST_EVENT_COUNT, (int) $request->attributes->get(self::REQUEST_EVENT_COUNT, 0) + 1);

        return $event;
    }

    public function recordChange(string $action, Model $subject, array $oldValues, array $newValues, ?int $companyId = null, array $metadata = []): AuditLog
    {
        return $this->record($action, $subject, $companyId, $metadata, $oldValues, $newValues);
    }

    public function sanitizeSnapshot(array $values): array
    {
        return collect($values)->map(fn ($value, $key) => $this->sanitizeValue((string) $key, $value))->all();
    }

    private function sanitizeValue(string $key, mixed $value): mixed
    {
        $key = Str::lower($key);
        $sensitive = [
            'password', 'remember_token', 'token', 'secret', 'private_key', 'access_key',
            'auth', 'credential', 'account_number', 'bank_account', 'iban', 'national_id',
            'tax_identifier', 'npwp', 'nik', 'object_key', 'file_path', 'storage_path',
            'thumbnail_path', 'endpoint', 'file_contents', 'binary', 'cipher', 'signature',
            'salt', 'url', 'message', 'error_message', 'stack_trace',
        ];

        foreach ($sensitive as $needle) {
            if ($key === $needle || Str::contains($key, $needle)) {
                return '[REDACTED]';
            }
        }

        if (is_array($value)) {
            return $this->sanitizeSnapshot($value);
        }

        if (is_string($value)) {
            if (in_array($key, ['metadata', 'data', 'payload', 'old_values', 'new_values'], true)) {
                $decoded = json_decode($value, true);
                if (is_array($decoded)) {
                    return $this->sanitizeValue($key, $decoded);
                }
            }

            return Str::limit($value, 2000, '');
        }

        return $value;
    }

    private function companyId(?Model $subject): ?int
    {
        if (! $subject) return null;
        return $subject->company_id ?? $subject->company?->getKey();
    }

    private function device(?string $userAgent): ?string
    {
        if (blank($userAgent)) return null;

        $browser = match (true) {
            str_contains($userAgent, 'Firefox') => 'Firefox',
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'Chrome') => 'Chrome',
            str_contains($userAgent, 'Safari') => 'Safari',
            default => 'Browser',
        };
        $os = match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        return $browser.' / '.$os;
    }
}

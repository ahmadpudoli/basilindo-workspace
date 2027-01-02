<?php

namespace App\Modules\HRIS\Application\Services;

use App\Modules\HRIS\Domain\Models\OvertimeRequestEntry;
use App\Modules\HRIS\Domain\Models\OvertimeRequest;
use App\Modules\HRIS\Domain\Models\PayrollOvertimeEntry;
use App\Modules\HRIS\Domain\Models\PayrollPeriod;
use Core\Models\Company;
use Core\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OvertimePayrollService
{
    public function visiblePeriods(User $user): Builder
    {
        return PayrollPeriod::query()
            ->whereIn('company_id', Company::query()->operationalFor($user)->pluck('id'));
    }

    public function periodAuditEvents(User $user, PayrollPeriod $period): Collection
    {
        abort_unless($user->hasRole('super_admin') || $user->can('view_hris_payroll_audit_trail'), 403);
        abort_unless($this->visiblePeriods($user)->whereKey($period->getKey())->exists(), 404);

        $events = DB::connection('hris')->table('payroll_events')
            ->where('payroll_period_id', $period->getKey())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $actorNames = User::query()
            ->whereIn('id', $events->pluck('actor_id')->filter()->unique()->all())
            ->pluck('name', 'id');
        $metadataByEvent = [];
        $entryIds = collect();
        foreach ($events as $event) {
            $metadata = is_array($event->metadata)
                ? $event->metadata
                : (json_decode((string) $event->metadata, true) ?: []);
            $metadataByEvent[$event->id] = is_array($metadata) ? $metadata : [];
            if (in_array($event->event, [
                'overtime_entries_recorded',
                'overtime_entry_recording_cancelled',
                'overtime_request_recording_cancelled',
                'overtime_requests_recording_cancelled',
            ], true)) {
                $entryIds = $entryIds->merge($metadata['overtime_request_entry_ids'] ?? array_filter([
                    $metadata['overtime_request_entry_id'] ?? null,
                ]));
            }
        }
        $entryDetails = OvertimeRequestEntry::query()
            ->with(['overtimeRequest.employee'])
            ->whereIn('id', $entryIds->filter()->unique()->values())
            ->get()
            ->keyBy(fn (OvertimeRequestEntry $entry) => (string) $entry->getKey());
        $labels = [
            'period_created' => 'Periode dibuat',
            'period_updated' => 'Periode diperbarui',
            'overtime_entries_recorded' => 'Lembur dicatat',
            'overtime_entry_recording_cancelled' => 'Pencatatan rincian dibatalkan',
            'overtime_request_recording_cancelled' => 'Pencatatan pengajuan dibatalkan',
            'overtime_requests_recording_cancelled' => 'Pencatatan beberapa pengajuan dibatalkan',
            'period_closed' => 'Periode ditutup',
            'period_reopened' => 'Periode dibuka kembali',
        ];

        return $events->map(function (object $event) use ($actorNames, $labels, $metadataByEvent, $entryDetails) {
            $metadata = $metadataByEvent[$event->id] ?? [];
            $event->label = $labels[$event->event] ?? 'Perubahan periode';
            $event->actor_name = $actorNames[$event->actor_id] ?? 'Pengguna tidak ditemukan';
            $eventEntryIds = $metadata['overtime_request_entry_ids'] ?? array_filter([
                $metadata['overtime_request_entry_id'] ?? null,
            ]);
            $event->entry_details = collect($eventEntryIds)
                ->map(fn ($id) => $entryDetails->get((string) $id))
                ->filter()
                ->map(fn (OvertimeRequestEntry $entry) => [
                    'request_number' => $entry->overtimeRequest?->request_number ?? 'Pengajuan lembur',
                    'employee_name' => $entry->overtimeRequest?->employee?->full_name ?? 'Karyawan',
                    'work_date' => $entry->work_date?->format('d/m/Y') ?? '—',
                    'start_time' => substr((string) $entry->start_time, 0, 5),
                    'end_time' => substr((string) $entry->end_time, 0, 5),
                    'end_date' => ($entry->end_date ?? $entry->work_date)?->format('d/m/Y'),
                    'day_type' => match ($entry->day_type) {
                        'holiday' => 'Hari libur',
                        'weekend' => 'Akhir pekan',
                        default => 'Hari kerja',
                    },
                    'duration_minutes' => (int) $entry->duration_minutes,
                    'work_description' => $entry->work_description,
                ])
                ->values();
            $event->details = match ($event->event) {
                'period_created', 'period_updated' => isset($metadata['start_date'], $metadata['end_date'])
                    ? 'Rentang tanggal '.$metadata['start_date'].' sampai '.$metadata['end_date']
                    : null,
                'overtime_entries_recorded' => ((int) ($metadata['entry_count'] ?? 0)).' rincian dari '.count($metadata['overtime_request_ids'] ?? []).' pengajuan dicatat.',
                'overtime_entry_recording_cancelled' => 'Pencatatan 1 rincian lembur dibatalkan.',
                'overtime_request_recording_cancelled' => ((int) ($metadata['entry_count'] ?? 0)).' rincian dari 1 pengajuan dibatalkan.',
                'overtime_requests_recording_cancelled' => ((int) ($metadata['entry_count'] ?? 0)).' rincian dari '.((int) ($metadata['request_count'] ?? 0)).' pengajuan dibatalkan.',
                'period_closed' => ((int) ($metadata['unrecorded_eligible_count'] ?? 0)).' rincian eligible belum dicatat saat periode ditutup.',
                default => null,
            };
            $event->reason = is_string($event->reason) ? $event->reason : null;

            return $event;
        });
    }

    public function eligibleEntries(PayrollPeriod $period): Builder
    {
        return OvertimeRequestEntry::query()
            ->whereHas('overtimeRequest', fn (Builder $request) => $request
                ->where('company_id', $period->company_id)
                ->where('status', 'approved')
                ->whereDate('hr_approved_at', '>=', $period->start_date->toDateString())
                ->whereDate('hr_approved_at', '<=', $period->end_date->toDateString()))
            ->whereNotIn('id', PayrollOvertimeEntry::query()->select('overtime_request_entry_id'))
            ->with(['overtimeRequest.employee.company'])
            ->orderBy('work_date')
            ->orderBy('sort_order');
    }

    public function eligibleRequests(PayrollPeriod $period): Builder
    {
        $recordedEntryIds = PayrollOvertimeEntry::query()->select('overtime_request_entry_id');

        return OvertimeRequest::query()
            ->where('company_id', $period->company_id)
            ->where('status', 'approved')
            ->whereDate('hr_approved_at', '>=', $period->start_date->toDateString())
            ->whereDate('hr_approved_at', '<=', $period->end_date->toDateString())
            ->whereHas('entries', fn (Builder $entries) => $entries->whereNotIn('id', $recordedEntryIds))
            ->with([
                'employee.company',
                'entries' => fn (HasMany $entries) => $entries->whereNotIn('id', $recordedEntryIds)->orderBy('work_date')->orderBy('sort_order'),
            ]);
    }

    public function recordRequests(PayrollPeriod $period, array $requestIds, int|string $actorId): int
    {
        return $this->recordEligibleEntries($period, $requestIds, 'overtime_request_id', $actorId);
    }

    public function recordAllEligibleRequests(PayrollPeriod $period, int|string $actorId): int
    {
        return $this->recordEligibleEntries($period, null, 'overtime_request_id', $actorId);
    }

    public function createPeriod(array $data, int|string $actorId): PayrollPeriod
    {
        return DB::connection('hris')->transaction(function () use ($data, $actorId): PayrollPeriod {
            DB::connection('hris')->select('SELECT pg_advisory_xact_lock(hashtext(?))', ['hris-payroll-period-company-'.$data['company_id']]);
            $overlap = PayrollPeriod::query()
                ->where('company_id', $data['company_id'])
                ->whereDate('start_date', '<=', $data['end_date'])
                ->whereDate('end_date', '>=', $data['start_date'])
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages(['start_date' => 'Periode penggajian bertumpang tindih dengan periode lain di perusahaan ini.']);
            }

            $period = PayrollPeriod::query()->create([
                'company_id' => $data['company_id'],
                'name' => $data['name'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'status' => 'open',
                'created_by' => $actorId,
            ]);

            $this->recordEvent($period, 'period_created', $actorId, null, [
                'company_id' => $period->company_id,
                'start_date' => $period->start_date->toDateString(),
                'end_date' => $period->end_date->toDateString(),
            ]);

            return $period;
        });
    }

    public function updatePeriod(PayrollPeriod $period, array $data, int|string $actorId): void
    {
        if ((int) $period->company_id !== (int) $data['company_id']) {
            throw ValidationException::withMessages(['company_id' => 'Perusahaan periode tidak dapat diubah.']);
        }

        DB::connection('hris')->transaction(function () use ($period, $data, $actorId): void {
            DB::connection('hris')->select('SELECT pg_advisory_xact_lock(hashtext(?))', ['hris-payroll-period-company-'.$period->company_id]);
            $locked = PayrollPeriod::query()->whereKey($period->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'open') {
                throw ValidationException::withMessages(['period' => 'Periode yang sudah ditutup tidak dapat diedit. Buka kembali periode terlebih dahulu jika perubahan memang diperlukan.']);
            }
            $hasRecords = $locked->entries()->exists();
            $scheduleChanged = $locked->start_date->toDateString() !== $data['start_date']
                || $locked->end_date->toDateString() !== $data['end_date'];
            if ($hasRecords && $scheduleChanged) {
                throw ValidationException::withMessages(['start_date' => 'Rentang tanggal tidak dapat diubah setelah lembur dicatat.']);
            }

            $overlap = PayrollPeriod::query()
                ->where('company_id', $locked->company_id)
                ->whereKeyNot($locked->getKey())
                ->whereDate('start_date', '<=', $data['end_date'])
                ->whereDate('end_date', '>=', $data['start_date'])
                ->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['start_date' => 'Periode penggajian bertumpang tindih dengan periode lain di perusahaan ini.']);
            }

            $locked->forceFill([
                'name' => $data['name'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
            ])->save();
            $this->recordEvent($locked, 'period_updated', $actorId, null, [
                'start_date' => $locked->start_date->toDateString(),
                'end_date' => $locked->end_date->toDateString(),
            ]);
        });
    }

    public function recordEntries(PayrollPeriod $period, array $entryIds, int|string $actorId): int
    {
        return $this->recordEligibleEntries($period, $entryIds, 'id', $actorId);
    }

    private function recordEligibleEntries(PayrollPeriod $period, ?array $ids, string $column, int|string $actorId): int
    {
        try {
            return DB::connection('hris')->transaction(function () use ($period, $ids, $column, $actorId): int {
                $lockedPeriod = PayrollPeriod::query()->whereKey($period->getKey())->lockForUpdate()->firstOrFail();
                if ($lockedPeriod->status !== 'open') {
                    throw ValidationException::withMessages([($column === 'overtime_request_id' ? 'request_ids' : 'entry_ids') => 'Periode tertutup. Buka kembali periode sebelum mencatat lembur.']);
                }

                $entriesQuery = $this->eligibleEntries($lockedPeriod);
                if ($ids !== null) {
                    $entriesQuery->whereIn($column, $ids);
                }
                $entries = $entriesQuery->lockForUpdate()->get();

                $selectedCount = $column === 'overtime_request_id'
                    ? $entries->pluck('overtime_request_id')->unique()->count()
                    : $entries->count();
                if ($ids !== null && $selectedCount !== count(array_unique($ids))) {
                    throw ValidationException::withMessages([($column === 'overtime_request_id' ? 'request_ids' : 'entry_ids') => 'Sebagian pengajuan sudah dicatat, belum disetujui, atau tidak termasuk dalam periode/perusahaan ini. Muat ulang daftar lalu pilih kembali.']);
                }

                if ($entries->isEmpty()) {
                    return 0;
                }

                $recordedAt = now();
                foreach ($entries as $entry) {
                    PayrollOvertimeEntry::query()->create([
                        'payroll_period_id' => $lockedPeriod->getKey(),
                        'overtime_request_entry_id' => $entry->getKey(),
                        'overtime_request_id' => $entry->overtime_request_id,
                        'employee_id' => $entry->overtimeRequest->employee_id,
                        'company_id' => $lockedPeriod->company_id,
                        'work_date' => $entry->work_date,
                        'duration_minutes' => $entry->duration_minutes,
                        'recorded_by' => $actorId,
                        'recorded_at' => $recordedAt,
                    ]);
                }

                $this->recordEvent($lockedPeriod, 'overtime_entries_recorded', $actorId, null, [
                    'entry_count' => $entries->count(),
                    'overtime_request_ids' => $entries->pluck('overtime_request_id')->unique()->map(fn ($id) => (string) $id)->values()->all(),
                    'overtime_request_entry_ids' => $entries->map(fn ($entry) => (string) $entry->getKey())->values()->all(),
                ]);

                return $entries->count();
            });
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) !== '23505') throw $exception;
            throw ValidationException::withMessages([($column === 'overtime_request_id' ? 'request_ids' : 'entry_ids') => 'Sebagian pengajuan sudah dicatat ke periode lain. Muat ulang daftar lalu pilih kembali.']);
        }
    }

    public function cancelRecordedEntry(PayrollPeriod $period, PayrollOvertimeEntry $record, int|string $actorId): void
    {
        DB::connection('hris')->transaction(function () use ($period, $record, $actorId): void {
            $lockedPeriod = PayrollPeriod::query()->whereKey($period->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedPeriod->status !== 'open') {
                throw ValidationException::withMessages(['period' => 'Buka kembali periode sebelum membatalkan pencatatan.']);
            }

            $lockedRecord = PayrollOvertimeEntry::query()
                ->whereKey($record->getKey())
                ->where('payroll_period_id', $lockedPeriod->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->recordEvent($lockedPeriod, 'overtime_entry_recording_cancelled', $actorId, null, [
                'payroll_overtime_entry_id' => (string) $lockedRecord->getKey(),
                'overtime_request_id' => (string) $lockedRecord->overtime_request_id,
                'overtime_request_entry_id' => (string) $lockedRecord->overtime_request_entry_id,
            ]);
            $lockedRecord->delete();
        });
    }

    public function cancelRecordedRequest(PayrollPeriod $period, OvertimeRequest $request, int|string $actorId): int
    {
        return DB::connection('hris')->transaction(function () use ($period, $request, $actorId): int {
            $lockedPeriod = PayrollPeriod::query()->whereKey($period->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedPeriod->status !== 'open') {
                throw ValidationException::withMessages(['period' => 'Buka kembali periode sebelum membatalkan pencatatan.']);
            }

            $records = PayrollOvertimeEntry::query()
                ->where('payroll_period_id', $lockedPeriod->getKey())
                ->where('overtime_request_id', $request->getKey())
                ->lockForUpdate()
                ->get();
            if ($records->isEmpty()) {
                throw ValidationException::withMessages(['request' => 'Tidak ada pencatatan pengajuan ini pada periode tersebut. Muat ulang tabel lalu coba kembali.']);
            }

            $this->recordEvent($lockedPeriod, 'overtime_request_recording_cancelled', $actorId, null, [
                'overtime_request_id' => (string) $request->getKey(),
                'entry_count' => $records->count(),
                'payroll_overtime_entry_ids' => $records->map(fn ($record) => (string) $record->getKey())->values()->all(),
                'overtime_request_entry_ids' => $records->pluck('overtime_request_entry_id')->map(fn ($id) => (string) $id)->values()->all(),
            ]);

            $records->each(fn (PayrollOvertimeEntry $record) => $record->delete());

            return $records->count();
        });
    }

    public function cancelRecordedRequests(PayrollPeriod $period, array $requestIds, int|string $actorId): array
    {
        return DB::connection('hris')->transaction(function () use ($period, $requestIds, $actorId): array {
            $lockedPeriod = PayrollPeriod::query()->whereKey($period->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedPeriod->status !== 'open') {
                throw ValidationException::withMessages(['period' => 'Buka kembali periode sebelum membatalkan pencatatan.']);
            }

            $records = PayrollOvertimeEntry::query()
                ->where('payroll_period_id', $lockedPeriod->getKey())
                ->whereIn('overtime_request_id', $requestIds)
                ->lockForUpdate()
                ->get();
            $recordedRequestIds = $records->pluck('overtime_request_id')->unique()->values();
            if ($recordedRequestIds->count() !== count(array_unique($requestIds))) {
                throw ValidationException::withMessages(['request_ids' => 'Sebagian pengajuan tidak lagi tercatat pada periode ini. Muat ulang tabel lalu pilih kembali.']);
            }

            $this->recordEvent($lockedPeriod, 'overtime_requests_recording_cancelled', $actorId, null, [
                'overtime_request_ids' => $recordedRequestIds->map(fn ($id) => (string) $id)->all(),
                'request_count' => $recordedRequestIds->count(),
                'entry_count' => $records->count(),
                'payroll_overtime_entry_ids' => $records->map(fn ($record) => (string) $record->getKey())->values()->all(),
                'overtime_request_entry_ids' => $records->pluck('overtime_request_entry_id')->map(fn ($id) => (string) $id)->values()->all(),
            ]);

            $records->each(fn (PayrollOvertimeEntry $record) => $record->delete());

            return ['request_count' => $recordedRequestIds->count(), 'entry_count' => $records->count()];
        });
    }

    public function closePeriod(PayrollPeriod $period, int|string $actorId): void
    {
        DB::connection('hris')->transaction(function () use ($period, $actorId): void {
            $locked = PayrollPeriod::query()->whereKey($period->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'open') {
                throw ValidationException::withMessages(['period' => 'Periode ini sudah tertutup.']);
            }

            $locked->forceFill(['status' => 'closed', 'closed_by' => $actorId, 'closed_at' => now()])->save();
            $this->recordEvent($locked, 'period_closed', $actorId, null, ['unrecorded_eligible_count' => $this->eligibleEntries($locked)->count()]);
        });
    }

    public function reopenPeriod(PayrollPeriod $period, string $reason, int|string $actorId): void
    {
        DB::connection('hris')->transaction(function () use ($period, $reason, $actorId): void {
            $locked = PayrollPeriod::query()->whereKey($period->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'closed') {
                throw ValidationException::withMessages(['period' => 'Hanya periode tertutup yang dapat dibuka kembali.']);
            }

            $locked->forceFill([
                'status' => 'open',
                'closed_by' => null,
                'closed_at' => null,
                'reopened_by' => $actorId,
                'reopened_at' => now(),
                'reopen_reason' => $reason,
            ])->save();
            $this->recordEvent($locked, 'period_reopened', $actorId, $reason, []);
        });
    }

    private function recordEvent(PayrollPeriod $period, string $event, int|string $actorId, ?string $reason, array $metadata): void
    {
        DB::connection('hris')->table('payroll_events')->insert([
            'payroll_period_id' => $period->getKey(),
            'event' => $event,
            'actor_id' => $actorId,
            'reason' => $reason,
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}

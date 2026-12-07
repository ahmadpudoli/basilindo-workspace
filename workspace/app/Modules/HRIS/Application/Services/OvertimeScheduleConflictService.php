<?php

namespace App\Modules\HRIS\Application\Services;

use App\Modules\HRIS\Domain\Models\Employee;
use App\Modules\HRIS\Domain\Models\OvertimeRequest;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class OvertimeScheduleConflictService
{
    private const ACTIVE_STATUSES = ['pending_manager', 'pending_hr', 'approved'];

    /** @param Collection<int, array{work_date:string,start_time:string,end_time:string}> $proposedEntries */
    public function assertNoConflicts(Employee $employee, Collection $proposedEntries, OvertimeRequest $currentRequest): void
    {
        // Lock the employee for every submission so simultaneous requests cannot
        // both pass this conflict check before either one is committed.
        Employee::query()->whereKey($employee->getKey())->lockForUpdate()->firstOrFail();

        $dates = $proposedEntries->pluck('work_date')->unique()->values();
        if ($dates->isEmpty()) {
            return;
        }

        $existingEntries = OvertimeRequest::query()
            ->where('employee_id', $employee->getKey())
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->when($currentRequest->exists, fn ($query) => $query->where('id', '!=', $currentRequest->getKey()))
            ->whereHas('entries', fn ($query) => $query->whereIn('work_date', $dates))
            ->with(['entries' => fn ($query) => $query->whereIn('work_date', $dates)])
            ->get()
            ->flatMap(fn (OvertimeRequest $request) => $request->entries->map(fn ($entry) => [
                'entry' => $entry,
                'request_number' => $request->request_number,
            ]));

        foreach ($proposedEntries as $index => $proposed) {
            $proposedDate = CarbonImmutable::parse($proposed['work_date'])->toDateString();
            $proposedStart = substr((string) $proposed['start_time'], 0, 5);
            $proposedEnd = substr((string) $proposed['end_time'], 0, 5);

            $conflict = $existingEntries->first(function (array $candidate) use ($proposedDate, $proposedStart, $proposedEnd): bool {
                $existing = $candidate['entry'];
                return $existing->work_date?->toDateString() === $proposedDate
                    && $proposedStart < substr((string) $existing->end_time, 0, 5)
                    && $proposedEnd > substr((string) $existing->start_time, 0, 5);
            });

            if ($conflict) {
                $dateLabel = CarbonImmutable::parse($proposedDate)->format('d/m/Y');
                $existingStart = substr((string) $conflict['entry']->start_time, 0, 5);
                $existingEnd = substr((string) $conflict['entry']->end_time, 0, 5);
                $conflictingRequestNumber = $conflict['request_number'] ?: 'nomor belum tersedia';
                throw ValidationException::withMessages([
                    "entries.{$index}.start_time" => "Jadwal lembur tanggal {$dateLabel} pukul {$proposedStart}–{$proposedEnd} bertabrakan dengan pengajuan {$conflictingRequestNumber} pukul {$existingStart}–{$existingEnd}.",
                ]);
            }
        }
    }
}

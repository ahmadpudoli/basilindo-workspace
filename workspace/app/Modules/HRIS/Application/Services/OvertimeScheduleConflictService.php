<?php

namespace App\Modules\HRIS\Application\Services;

use App\Modules\HRIS\Domain\Models\Employee;
use App\Modules\HRIS\Domain\Models\OvertimeRequest;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class OvertimeScheduleConflictService
{
    private const ACTIVE_STATUSES = ['submitted', 'pending_manager', 'pending_hr', 'approved'];

    /** @param Collection<int, array{work_date:string,end_date:string,start_time:string,end_time:string}> $proposedEntries */
    public function assertNoConflicts(Employee $employee, Collection $proposedEntries, OvertimeRequest $currentRequest): void
    {
        // Lock the employee for every submission so simultaneous requests cannot
        // both pass this conflict check before either one is committed.
        Employee::query()->whereKey($employee->getKey())->lockForUpdate()->firstOrFail();

        if ($proposedEntries->isEmpty()) {
            return;
        }
        $firstDate = $proposedEntries->min('work_date');
        $lastDate = $proposedEntries->max('end_date');

        $existingEntries = OvertimeRequest::query()
            ->where('employee_id', $employee->getKey())
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->when($currentRequest->exists, fn ($query) => $query->where('id', '!=', $currentRequest->getKey()))
            ->whereHas('entries', fn ($query) => $query->where('work_date', '<=', $lastDate)->whereRaw('COALESCE(end_date, work_date) >= ?', [$firstDate]))
            ->with(['entries' => fn ($query) => $query->where('work_date', '<=', $lastDate)->whereRaw('COALESCE(end_date, work_date) >= ?', [$firstDate])])
            ->get()
            ->flatMap(fn (OvertimeRequest $request) => $request->entries->map(fn ($entry) => [
                'entry' => $entry,
                'request_number' => $request->request_number,
            ]));

        foreach ($proposedEntries as $index => $proposed) {
            $proposedStart = CarbonImmutable::parse($proposed['work_date'].' '.$proposed['start_time'], config('app.timezone', 'Asia/Jakarta'));
            $proposedEnd = CarbonImmutable::parse($proposed['end_date'].' '.$proposed['end_time'], config('app.timezone', 'Asia/Jakarta'));

            $overlappingProposal = $proposedEntries->first(function (array $candidate, int $candidateIndex) use ($index, $proposedStart, $proposedEnd): bool {
                if ($candidateIndex >= $index) return false;
                $candidateStart = CarbonImmutable::parse($candidate['work_date'].' '.$candidate['start_time'], config('app.timezone', 'Asia/Jakarta'));
                $candidateEnd = CarbonImmutable::parse($candidate['end_date'].' '.$candidate['end_time'], config('app.timezone', 'Asia/Jakarta'));
                return $proposedStart->lessThan($candidateEnd) && $proposedEnd->greaterThan($candidateStart);
            });
            if ($overlappingProposal) {
                throw ValidationException::withMessages([
                    "entries.{$index}.start_at" => 'Rincian ini bertabrakan dengan rincian lembur nomor '.((int) $overlappingProposal['sort_order'] + 1).'.',
                ]);
            }

            $conflict = $existingEntries->first(function (array $candidate) use ($proposedStart, $proposedEnd): bool {
                $existing = $candidate['entry'];
                $existingStart = CarbonImmutable::parse($existing->work_date->toDateString().' '.substr((string) $existing->start_time, 0, 5), config('app.timezone', 'Asia/Jakarta'));
                $existingEnd = CarbonImmutable::parse(($existing->end_date ?? $existing->work_date)->toDateString().' '.substr((string) $existing->end_time, 0, 5), config('app.timezone', 'Asia/Jakarta'));
                return $proposedStart->lessThan($existingEnd) && $proposedEnd->greaterThan($existingStart);
            });

            if ($conflict) {
                $existingEntry = $conflict['entry'];
                $existingStart = CarbonImmutable::parse($existingEntry->work_date->toDateString().' '.substr((string) $existingEntry->start_time, 0, 5), config('app.timezone', 'Asia/Jakarta'));
                $existingEnd = CarbonImmutable::parse(($existingEntry->end_date ?? $existingEntry->work_date)->toDateString().' '.substr((string) $existingEntry->end_time, 0, 5), config('app.timezone', 'Asia/Jakarta'));
                $conflictingRequestNumber = $conflict['request_number'] ?: 'nomor belum tersedia';
                throw ValidationException::withMessages([
                    "entries.{$index}.start_at" => 'Jadwal lembur '.$proposedStart->format('d/m/Y H:i').'–'.$proposedEnd->format('d/m/Y H:i').' bertabrakan dengan pengajuan '.$conflictingRequestNumber.' pada '.$existingStart->format('d/m/Y H:i').'–'.$existingEnd->format('d/m/Y H:i').'.',
                ]);
            }
        }
    }
}

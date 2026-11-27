<?php

namespace App\Modules\HRIS\Application\Services;

use App\Modules\HRIS\Domain\Models\Employee;
use App\Modules\HRIS\Domain\Models\HrisSetting;
use App\Modules\HRIS\Domain\Models\OvertimeRequest;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class OvertimeDurationLimitService
{
    private const COUNTED_STATUSES = ['pending_manager', 'pending_hr', 'approved'];

    /** @param Collection<int, array{work_date:string,start_time:string,duration_minutes:int}> $proposedEntries */
    public function assertWithinLimits(Employee $employee, Collection $proposedEntries, OvertimeRequest $currentRequest): void
    {
        $limits = [
            'daily' => $this->limit((int) $employee->company_id, 'hris.overtime_daily_limit_minutes'),
            'weekly' => $this->limit((int) $employee->company_id, 'hris.overtime_weekly_limit_minutes'),
            'monthly' => $this->limit((int) $employee->company_id, 'hris.overtime_monthly_limit_minutes'),
        ];
        if (collect($limits)->every(fn (?int $limit): bool => $limit === null)) {
            return;
        }

        // Serializing submissions on the employee row prevents simultaneous requests
        // from both consuming the same remaining allowance.
        Employee::query()->whereKey($employee->getKey())->lockForUpdate()->firstOrFail();

        $totals = ['daily' => [], 'weekly' => [], 'monthly' => []];
        OvertimeRequest::query()
            ->where('employee_id', $employee->getKey())
            ->whereIn('status', self::COUNTED_STATUSES)
            ->when($currentRequest->exists, fn ($query) => $query->where('id', '!=', $currentRequest->getKey()))
            ->with('entries')
            ->get()
            ->each(function (OvertimeRequest $request) use (&$totals): void {
                foreach ($request->entries as $entry) {
                    $this->accumulate($totals, $entry->work_date->format('Y-m-d'), (string) $entry->start_time, (int) $entry->duration_minutes);
                }
            });

        $proposedTotals = ['daily' => [], 'weekly' => [], 'monthly' => []];
        foreach ($proposedEntries as $index => $entry) {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $entry['work_date'], config('app.timezone', 'Asia/Jakarta'));
            $entryTotals = ['daily' => [], 'weekly' => [], 'monthly' => []];
            $this->accumulate($entryTotals, $date->format('Y-m-d'), $entry['start_time'], (int) $entry['duration_minutes']);
            foreach (['daily', 'weekly', 'monthly'] as $period) {
                foreach ($entryTotals[$period] as $key => $minutes) {
                    $proposedTotals[$period][$key] = ($proposedTotals[$period][$key] ?? 0) + $minutes;
                }
            }

            foreach (['daily', 'weekly', 'monthly'] as $period) {
                $limit = $limits[$period];
                if ($limit === null) {
                    continue;
                }
                foreach (array_keys($entryTotals[$period]) as $periodKey) {
                    $currentTotal = $totals[$period][$periodKey] ?? 0;
                    $proposedTotal = $proposedTotals[$period][$periodKey] ?? 0;
                    if ($currentTotal + $proposedTotal > $limit) {
                        throw ValidationException::withMessages([
                            "entries.{$index}.work_date" => $this->limitMessage($period, $periodKey, $limit),
                        ]);
                    }
                }
            }
        }
    }

    private function limit(int $companyId, string $key): ?int
    {
        $value = HrisSetting::resolve($companyId, $key);
        return $value === null ? null : max(0, (int) $value);
    }

    /** @param array{daily:array<string,int>,weekly:array<string,int>,monthly:array<string,int>} $totals */
    private function accumulate(array &$totals, string $workDate, string $startTime, int $durationMinutes): void
    {
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $workDate, config('app.timezone', 'Asia/Jakarta'));
        $time = CarbonImmutable::createFromFormat('!H:i', substr($startTime, 0, 5), config('app.timezone', 'Asia/Jakarta'));
        $minutesIntoDay = ((int) $time->format('H') * 60) + (int) $time->format('i');
        $remaining = $durationMinutes;

        while ($remaining > 0) {
            $chunk = min($remaining, 1440 - $minutesIntoDay);
            foreach ($this->periodKeys($date) as $period => $keys) {
                foreach ($keys as $key) {
                    $totals[$period][$key] = ($totals[$period][$key] ?? 0) + $chunk;
                }
            }
            $remaining -= $chunk;
            $date = $date->addDay();
            $minutesIntoDay = 0;
        }
    }

    /** @return array{daily:array<int,string>,weekly:array<int,string>,monthly:array<int,string>} */
    private function periodKeys(CarbonImmutable $date): array
    {
        return [
            'daily' => [$date->toDateString()],
            'weekly' => [$date->startOfWeek(CarbonImmutable::MONDAY)->toDateString()],
            'monthly' => [$date->format('Y-m')],
        ];
    }

    private function limitMessage(string $period, string $periodKey, int $limit): string
    {
        $label = match ($period) {
            'daily' => 'harian tanggal '.CarbonImmutable::parse($periodKey)->format('d/m/Y'),
            'weekly' => 'mingguan Senin–Minggu mulai '.CarbonImmutable::parse($periodKey)->format('d/m/Y'),
            default => 'bulanan periode '.CarbonImmutable::parse($periodKey.'-01')->format('m/Y'),
        };
        return 'Batas lembur '.$label.' sebesar '.intdiv($limit, 60).' jam '.($limit % 60).' menit akan terlampaui oleh pengajuan ini.';
    }
}

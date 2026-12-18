<?php

namespace App\Modules\HRIS\Application\Services;

use App\Modules\HRIS\Domain\Exceptions\OverlappingLeaveRequest;
use App\Modules\HRIS\Domain\Models\Employee;
use App\Modules\HRIS\Domain\Models\HrisSetting;
use App\Modules\HRIS\Domain\Models\HrisHoliday;
use App\Modules\HRIS\Domain\Models\HrisWorkflowApprover;
use App\Modules\HRIS\Domain\Models\ApprovalEvent;
use App\Modules\HRIS\Domain\Models\LeaveRequest;
use App\Modules\HRIS\Domain\Models\LeaveRequestDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Modules\Core\Application\Services\NumberingService;

class LeaveRequestService
{
    public function saveDraft(Employee $employee, array $data, int $actorId): LeaveRequest
    {
        return DB::connection('hris')->transaction(function () use ($employee, $data, $actorId): LeaveRequest {
            $dates = collect($data['dates'] ?? [])
                ->filter(fn ($date): bool => filled($date))
                ->map(fn (string $date): string => CarbonImmutable::parse($date)->toDateString())
                ->unique()
                ->sort()
                ->values();
            $holidayWorkdayException = $this->validateDraftDates($employee, $dates->all(), null, filter_var($data['holiday_workday_exception'] ?? false, FILTER_VALIDATE_BOOLEAN));
            $request = LeaveRequest::create([
                'request_number' => null,
                'company_id' => $employee->company_id,
                'employee_id' => $employee->getKey(),
                'type' => $data['type'] ?? 'leave',
                'total_days' => $dates->count(),
                'holiday_workday_exception' => $holidayWorkdayException,
                'reason' => $data['reason'] ?? null,
                'supporting_document_id' => $data['supporting_document_id'] ?? null,
                'requester_user_id' => $actorId,
                'created_by' => $actorId,
                'status' => 'draft',
            ]);
            $request->dates()->createMany($dates->map(fn (string $date): array => ['leave_date' => $date])->all());
            return $request;
        });
    }

    public function updateDraft(LeaveRequest $request, Employee $employee, array $data, int $actorId): LeaveRequest
    {
        return DB::connection('hris')->transaction(function () use ($request, $employee, $data): LeaveRequest {
            $dates = collect($data['dates'] ?? [])
                ->filter(fn ($date): bool => filled($date))
                ->map(fn (string $date): string => CarbonImmutable::parse($date)->toDateString())
                ->unique()
                ->sort()
                ->values();
            $holidayWorkdayException = $this->validateDraftDates($employee, $dates->all(), $request->getKey(), filter_var($data['holiday_workday_exception'] ?? false, FILTER_VALIDATE_BOOLEAN));

            $request->update([
                'type' => $data['type'] ?? $request->type,
                'total_days' => $dates->count(),
                'holiday_workday_exception' => $holidayWorkdayException,
                'reason' => $data['reason'] ?? null,
                'supporting_document_id' => $data['supporting_document_id'] ?? $request->supporting_document_id,
            ]);
            $request->dates()->delete();
            $request->dates()->createMany($dates->map(fn (string $date): array => ['leave_date' => $date])->all());

            return $request->refresh();
        });
    }

    public function submitDraft(LeaveRequest $request, Employee $employee, array $data, int $actorId): LeaveRequest
    {
        $submitted = $this->submit($employee, $data, $actorId);
        $request->dates()->delete();
        $request->delete();
        return $submitted;
    }

    public function submit(Employee $employee, array $data, int $actorId): LeaveRequest
    {
        return DB::connection('hris')->transaction(function () use ($employee, $data, $actorId): LeaveRequest {
            $rawDates = $data['dates'] ?? [];
            $dates = collect($rawDates)->map(fn (string $date): string => CarbonImmutable::parse($date)->toDateString())->unique()->sort()->values();
            if ($dates->isEmpty()) throw ValidationException::withMessages(['dates' => 'Pilih minimal satu tanggal pengajuan.']);
            $parsedDates = $dates->map(fn (string $date): CarbonImmutable => CarbonImmutable::parse($date));
            $days = $dates->count();
            $year = $parsedDates->first()->year;
            if ($parsedDates->contains(fn (CarbonImmutable $date): bool => $date->year !== $year)) {
                throw ValidationException::withMessages(['dates' => 'Tanggal pengajuan harus berada pada tahun yang sama.']);
            }
            $data['holiday_workday_exception'] = $this->validateHolidayDates($employee, $dates->all(), $year, filter_var($data['holiday_workday_exception'] ?? false, FILTER_VALIDATE_BOOLEAN));

            $dateOverlap = LeaveRequestDate::query()
                ->whereIn('leave_date', $dates->all())
                ->whereHas('leaveRequest', fn ($query) => $query->where('employee_id', $employee->getKey())->active())
                ->exists();
            if ($dateOverlap) throw new OverlappingLeaveRequest($this->overlapMessage($dates->all(), $employee->getKey()));

            $hrApproverIds = HrisWorkflowApprover::approverIds((int) $employee->company_id, 'leave_sick', 'hr');
            if ($hrApproverIds === []) {
                throw ValidationException::withMessages(['type' => 'Approver HR belum dikonfigurasi untuk perusahaan karyawan ini. Hubungi administrator HRIS.']);
            }

            if (($data['type'] ?? null) === 'leave') {
                $this->validateSubmissionCutoff($employee, $year);
                $quotaSetting = HrisSetting::resolveForYear($employee->company_id, 'hris.annual_leave_quota', $year);
                if ($quotaSetting === null) throw ValidationException::withMessages(['dates' => "Kuota cuti untuk tahun {$year} belum dikonfigurasi. Hubungi administrator HRIS."]);
                $quota = max(0, (int) $quotaSetting);
                $used = (int) LeaveRequestDate::query()->whereYear('leave_date', $year)->whereHas('leaveRequest', fn ($query) => $query->where('employee_id', $employee->getKey())->where('type', 'leave')->where('status', 'approved'))->count();
                if ($used + $days > $quota) throw ValidationException::withMessages(['dates' => "Pengajuan melebihi sisa kuota cuti tahun {$year}."]);
            }

            $request = LeaveRequest::create(array_merge($data, [
                'request_number' => app(NumberingService::class)->next((int) $employee->company_id, 'hris_leave'),
                'company_id' => $employee->company_id,
                'employee_id' => $employee->getKey(),
                'total_days' => $days,
                'requester_user_id' => $actorId,
                'status' => 'pending_manager',
                'created_by' => $actorId,
                'submitted_at' => now(),
            ]));
            $request->dates()->createMany($dates->map(fn (string $date): array => ['leave_date' => $date])->all());
            $label = $request->type === 'sick' ? 'Pengajuan sakit' : 'Pengajuan cuti';
            app(HrisWorkflowService::class)->notify($actorId, $label.' ['.$request->request_number.'] terkirim', $label.' Anda dengan nomor '.$request->request_number.' berhasil dikirim.', ['request_type' => 'leave', 'request_id' => $request->id, 'status' => $request->status]);
            if ($employee->manager?->user_id) app(HrisWorkflowService::class)->notify($employee->manager->user_id, 'Persetujuan Atasan diperlukan: '.$label.' ['.$request->request_number.']', $label.' nomor '.$request->request_number.' dari '.$employee->full_name.' menunggu persetujuan Anda sebagai Atasan.', ['request_type' => 'leave', 'request_id' => $request->id, 'action' => 'pending_approval', 'approval' => true, 'step' => 'manager', 'actor_id' => $actorId]);
            return $request;
        });
    }

    public function resubmit(LeaveRequest $request, Employee $employee, array $data, int $actorId): LeaveRequest
    {
        return DB::connection('hris')->transaction(function () use ($request, $employee, $data, $actorId): LeaveRequest {
            if ($request->status !== 'needs_revision') {
                throw ValidationException::withMessages(['status' => 'Pengajuan ini tidak sedang menunggu revisi.']);
            }
            if (($data['type'] ?? null) !== $request->type) {
                throw ValidationException::withMessages(['type' => 'Jenis pengajuan tidak dapat diubah saat revisi.']);
            }
            $rawDates = $data['dates'] ?? [];
            $dates = collect($rawDates)->map(fn (string $date): string => CarbonImmutable::parse($date)->toDateString())->unique()->sort()->values();
            $parsedDates = $dates->map(fn (string $date): CarbonImmutable => CarbonImmutable::parse($date));
            if ($dates->isEmpty()) throw ValidationException::withMessages(['dates' => 'Pilih minimal satu tanggal pengajuan.']);
            if ($parsedDates->contains(fn (CarbonImmutable $date): bool => $date->year !== $parsedDates->first()->year)) {
                throw ValidationException::withMessages(['dates' => 'Tanggal pengajuan harus berada pada tahun yang sama.']);
            }
            $year = $parsedDates->first()->year;
            $data['holiday_workday_exception'] = $this->validateHolidayDates($employee, $dates->all(), $year, filter_var($data['holiday_workday_exception'] ?? false, FILTER_VALIDATE_BOOLEAN));
            $overlap = LeaveRequestDate::query()->whereIn('leave_date', $dates->all())->where('leave_request_id', '!=', $request->getKey())->whereHas('leaveRequest', fn ($q) => $q->where('employee_id', $employee->getKey())->active())->exists();
            if ($overlap) throw new OverlappingLeaveRequest($this->overlapMessage($dates->all(), $employee->getKey(), $request->getKey()));
            if ($request->type === 'leave') {
                $this->validateSubmissionCutoff($employee, $year);
                $quotaSetting = HrisSetting::resolveForYear($employee->company_id, 'hris.annual_leave_quota', $year);
                if ($quotaSetting === null) throw ValidationException::withMessages(['dates' => "Kuota cuti untuk tahun {$year} belum dikonfigurasi. Hubungi administrator HRIS."]);
                $quota = max(0, (int) $quotaSetting);
                $used = (int) LeaveRequestDate::query()->whereYear('leave_date', $year)->where('leave_request_id', '!=', $request->getKey())->whereHas('leaveRequest', fn ($q) => $q->where('employee_id', $employee->getKey())->where('type', 'leave')->where('status', 'approved'))->count();
                if ($used + $dates->count() > $quota) throw ValidationException::withMessages(['dates' => 'Pengajuan melebihi sisa kuota cuti.']);
            }
            $request->dates()->delete();
            $request->dates()->createMany($dates->map(fn (string $date): array => ['leave_date' => $date])->all());
            $nextStatus = $request->revision_type === 'administrative'
                ? ($request->revision_requested_role === 'hr' ? 'pending_hr' : 'pending_manager')
                : 'pending_manager';
            $resetApproval = $nextStatus === 'pending_manager' ? ['manager_approved_by' => null, 'manager_approved_at' => null] : [];
            $attributes = $data;
            unset($attributes['dates'], $attributes['action'], $attributes['supporting_document']);
            $request->forceFill(array_merge($attributes, $resetApproval, [
                'status' => $nextStatus,
                'total_days' => $dates->count(),
                'revision_submitted_at' => now(),
                'revision_number' => ((int) $request->revision_number) + 1,
                'hr_approved_by' => null,
                'hr_approved_at' => null,
                'decision_reason' => null,
                'revision_requested_by' => null,
                'revision_requested_role' => null,
                'revision_type' => null,
                'revision_reason' => null,
                'revision_requested_at' => null,
            ]))->save();
            ApprovalEvent::create(['request_type' => 'leave', 'request_id' => $request->getKey(), 'step' => 'requester', 'action' => 'resubmitted', 'actor_id' => $actorId, 'comment' => 'Pengajuan hasil revisi dikirim ulang.', 'created_at' => now('UTC')]);
            $label = $request->type === 'sick' ? 'Pengajuan sakit' : 'Pengajuan cuti';
            app(HrisWorkflowService::class)->notify($actorId, 'Revisi '.$label.' ['.$request->request_number.'] terkirim', 'Revisi pengajuan Anda dengan nomor '.$request->request_number.' berhasil dikirim untuk pemeriksaan ulang.', ['request_type' => 'leave', 'request_id' => $request->id, 'status' => $request->status, 'action' => 'resubmitted']);
            if ($nextStatus === 'pending_manager' && $employee->manager?->user_id) app(HrisWorkflowService::class)->notify($employee->manager->user_id, 'Persetujuan Atasan diperlukan: pengajuan cuti/sakit hasil revisi', 'Pengajuan hasil revisi menunggu verifikasi ulang oleh Atasan.', ['request_type' => 'leave', 'request_id' => $request->id, 'action' => 'pending_approval', 'approval' => true, 'step' => 'manager']);
            if ($nextStatus === 'pending_hr') foreach (HrisWorkflowApprover::approverIds((int) $employee->company_id, 'leave_sick', 'hr') as $approverId) app(HrisWorkflowService::class)->notify($approverId, 'Pemeriksaan HR diperlukan: pengajuan cuti/sakit hasil revisi', 'Pengajuan administrasi hasil revisi menunggu pemeriksaan HR.', ['request_type' => 'leave', 'request_id' => $request->id, 'action' => 'pending_approval', 'approval' => true, 'step' => 'hr']);
            return $request;
        });
    }

    private function validateSubmissionCutoff(Employee $employee, int $year): void
    {
        $cutoff = HrisSetting::resolveLeaveSubmissionCutoff($employee->company_id, $year);
        if ($cutoff === null) {
            throw ValidationException::withMessages(['dates' => "Batas akhir pengajuan cuti untuk tahun {$year} belum dikonfigurasi. Hubungi administrator HRIS."]);
        }
        if (now(config('app.timezone', 'Asia/Jakarta'))->greaterThan($cutoff)) {
            throw ValidationException::withMessages(['dates' => "Batas pengajuan cuti untuk tahun {$year} telah lewat pada {$cutoff->format('d/m/Y')}."]);
        }
    }

    private function validateHolidayDates(Employee $employee, array $dates, int $year, bool $holidayWorkdayException = false): bool
    {
        $holidays = HrisHoliday::query()->where('is_active', true)->forCompany((int) $employee->company_id)
            ->whereYear('holiday_date', $year)->whereIn('holiday_date', $dates)->orderBy('holiday_date')->get(['holiday_date', 'name']);
        if ($holidays->isEmpty()) {
            return false;
        }

        $details = $holidays->map(fn (HrisHoliday $holiday): string => $holiday->holiday_date->format('d/m/Y').' ('.$holiday->name.')')->implode(', ');
        if (! $holidayWorkdayException) {
            throw ValidationException::withMessages(['holiday_workday_exception' => 'Konfirmasikan bahwa Anda dijadwalkan bertugas pada tanggal libur berikut: '.$details.'.']);
        }

        return true;
    }

    private function validateDraftDates(Employee $employee, array $dates, ?string $ignoreRequestId = null, bool $holidayWorkdayException = false): bool
    {
        if ($dates === []) {
            return false;
        }

        $year = CarbonImmutable::parse($dates[0])->year;
        $hasHolidayWorkdayException = $this->validateHolidayDates($employee, $dates, $year, $holidayWorkdayException);

        $conflicts = LeaveRequestDate::query()
            ->whereIn('leave_date', $dates)
            ->when($ignoreRequestId, fn ($query) => $query->where('leave_request_id', '!=', $ignoreRequestId))
            ->whereHas('leaveRequest', fn ($query) => $query->where('employee_id', $employee->getKey())->active())
            ->exists();
        if ($conflicts) {
            throw new OverlappingLeaveRequest($this->overlapMessage($dates, $employee->getKey(), $ignoreRequestId));
        }

        return $hasHolidayWorkdayException;
    }

    /**
     * Explain whether each conflicting date is already approved or still in
     * the approval process, so the requester knows why the revision is blocked.
     */
    private function overlapMessage(array $dates, string|int $employeeId, ?string $ignoreRequestId = null): string
    {
        $conflicts = LeaveRequestDate::query()
            ->with('leaveRequest')
            ->whereIn('leave_date', $dates)
            ->when($ignoreRequestId, fn ($query) => $query->where('leave_request_id', '!=', $ignoreRequestId))
            ->whereHas('leaveRequest', fn ($query) => $query->where('employee_id', $employeeId)->active())
            ->get()
            ->groupBy(fn (LeaveRequestDate $date): string => (string) $date->leaveRequest?->status);

        $messages = [];
        $statusLabels = [
            'approved' => 'sudah digunakan oleh pengajuan yang telah disetujui',
            'pending_manager' => 'sedang dalam proses dan menunggu persetujuan atasan',
            'pending_hr' => 'sedang dalam proses pemeriksaan HR',
        ];

        foreach ($statusLabels as $status => $label) {
            $statusDates = $conflicts->get($status, collect())
                ->map(fn (LeaveRequestDate $date): string => $date->leave_date?->format('d/m/Y') ?? '-')
                ->unique()
                ->sort()
                ->values();
            if ($statusDates->isNotEmpty()) {
                $messages[] = 'Tanggal '. $statusDates->implode(', ') .' '. $label . '.';
            }
        }

        return $messages !== []
            ? implode(' ', $messages)
            : 'Tanggal beririsan dengan pengajuan aktif karyawan.';
    }
}

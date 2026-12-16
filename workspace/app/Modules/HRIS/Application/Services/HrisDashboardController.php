<?php

namespace App\Modules\HRIS\Application\Services;

use App\Http\Controllers\Controller;
use App\Modules\HRIS\Domain\Models\Employee;
use App\Modules\HRIS\Domain\Models\Claim;
use App\Modules\HRIS\Domain\Models\LeaveRequest;
use App\Modules\HRIS\Domain\Models\OvertimeRequest;
use App\Modules\HRIS\Domain\Models\HrisWorkflowApprover;
use App\Modules\HRIS\Domain\Models\HrisSetting;
use App\Modules\HRIS\Domain\Models\HrisHoliday;
use App\Modules\HRIS\Domain\Models\OvertimeRequestEntry;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use Core\Models\Region;
use Core\Models\RegionPostalCode;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HrisDashboardController extends Controller
{
    public function biodata(Request $request): View
    {
        // Biodata personal tidak mengikuti scope akses daftar karyawan/company.
        // Identitas tetap dibatasi oleh relasi employee.user_id akun login.
        $employee = Employee::query()->withoutGlobalScopes()->with(['company', 'manager'])
            ->where('user_id', $request->user()->getKey())
            ->whereNull('deleted_at')
            ->first();
        if (! $employee) return view('modules.hris-biodata-empty');
        $root = $employee;
        $visited = [];
        while ($root->manager && ! isset($visited[$root->getKey()])) {
            $visited[$root->getKey()] = true;
            $root = $root->manager;
        }

        $buildTree = function (Employee $node, int $level = 0) use (&$buildTree, $employee): array {
            $children = $node->subordinates()
                ->where('status', '!=', 'archived')
                ->orderBy('full_name')
                ->get()
                ->map(fn (Employee $child): array => $buildTree($child, $level + 1))
                ->all();
            $isCurrent = (string) $node->getKey() === (string) $employee->getKey();

            return [
                'employee' => $node->loadMissing('company'),
                'children' => $children,
                'is_current' => $isCurrent,
                'contains_current' => $isCurrent || collect($children)->contains(fn (array $child): bool => $child['contains_current']),
                'level' => $level,
            ];
        };

        return view('modules.hris-biodata-tree', [
            'employee' => $employee,
            'organizationTree' => $buildTree($root),
            'provinces' => Region::query()->where('level', 'province')->where('is_active', true)->orderBy('name')->get(['code', 'name']),
            'cities' => Region::query()->where('level', 'city')->where('parent_code', $employee->province_code)->where('is_active', true)->orderBy('name')->get(['code', 'name']),
            'districts' => Region::query()->where('level', 'district')->where('parent_code', $employee->city_code)->where('is_active', true)->orderBy('name')->get(['code', 'name']),
            'villages' => Region::query()->where('level', 'village')->where('parent_code', $employee->district_code)->where('is_active', true)->orderBy('name')->get(['code', 'name']),
            'postalCodes' => RegionPostalCode::query()->where('region_code', $employee->village_code)->orderBy('postal_code')->get(['postal_code']),
        ]);
    }

    public function updateBiodata(Request $request, AuditLogger $audit): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        $employee = Employee::query()->withoutGlobalScopes()->where('user_id', $user->getKey())->whereNull('deleted_at')->firstOrFail();
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:14', 'regex:/^08[0-9]{8,12}$/'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150', 'required_with:emergency_contact_phone,emergency_contact_relationship'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:14', 'regex:/^08[0-9]{8,12}$/', 'required_with:emergency_contact_name,emergency_contact_relationship'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:80', 'required_with:emergency_contact_name,emergency_contact_phone'],
            'address_line' => ['nullable', 'string', 'max:2000', 'required_with:province_code,city_code,district_code,village_code'],
            'province_code' => ['nullable', 'string', 'max:20', 'required_with:city_code,district_code,village_code,address_line'],
            'city_code' => ['nullable', 'string', 'max:20', 'required_with:district_code,village_code,address_line'],
            'district_code' => ['nullable', 'string', 'max:20', 'required_with:village_code,address_line'],
            'village_code' => ['nullable', 'string', 'max:20', 'required_with:address_line'],
            'postal_code' => ['nullable', 'string', 'regex:/^\\d{5}$/'],
        ], [
            'phone.regex' => 'Nomor HP harus diawali 08 dan terdiri dari 10–14 digit angka.',
            'phone.max' => 'Nomor HP maksimal 14 digit.',
            'emergency_contact_phone.regex' => 'Nomor HP kontak darurat harus diawali 08 dan terdiri dari 10–14 digit angka.',
            'emergency_contact_phone.max' => 'Nomor HP kontak darurat maksimal 14 digit.',
        ]);
        foreach (['phone', 'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relationship', 'address_line'] as $field) {
            $data[$field] = isset($data[$field]) ? trim($data[$field]) : null;
            if ($data[$field] === '') $data[$field] = null;
        }
        if (! empty($data['province_code'])) {
            $province = Region::query()->whereKey($data['province_code'])->where('level', 'province')->where('is_active', true)->first();
            $city = Region::query()->whereKey($data['city_code'] ?? '')->where('level', 'city')->where('parent_code', $province?->code)->where('is_active', true)->first();
            $district = Region::query()->whereKey($data['district_code'] ?? '')->where('level', 'district')->where('parent_code', $city?->code)->where('is_active', true)->first();
            $village = Region::query()->whereKey($data['village_code'] ?? '')->where('level', 'village')->where('parent_code', $district?->code)->where('is_active', true)->first();
            if (! $province || ! $city || ! $district || ! $village) {
                throw \Illuminate\Validation\ValidationException::withMessages(['village_code' => 'Pilihan alamat harus mengikuti hierarki provinsi, kabupaten/kota, kecamatan, dan desa/kelurahan.']);
            }
            if (! empty($data['postal_code']) && ! RegionPostalCode::query()->where('region_code', $village->code)->where('postal_code', $data['postal_code'])->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['postal_code' => 'Kode pos tidak terdaftar untuk desa/kelurahan yang dipilih.']);
            }
        } elseif (array_filter([$data['city_code'] ?? null, $data['district_code'] ?? null, $data['village_code'] ?? null, $data['postal_code'] ?? null])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['province_code' => 'Pilih wilayah secara berurutan mulai dari provinsi.']);
        }

        $employee->fill($data)->save();
        $audit->record('hris.employee.self_biodata.updated', $employee, null, [], null, ['changed_fields' => array_values(array_keys($data))]);
        return redirect()->route('workspace.hris.biodata')->with('status', 'Data pribadi berhasil diperbarui.');
    }

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasRole('super_admin') || $user->can('access_hris'), 403);

        $canViewEmployees = $user->hasRole('super_admin') || $user->can('view_any_employee');
        $canCreateEmployees = $user->hasRole('super_admin') || $user->can('create_employee');
        $canCreateLeave = $user->hasRole('super_admin') || $user->can('create_leave_request');
        $canViewLeave = $user->hasRole('super_admin') || $user->can('view_any_leave_request');
        $canViewApprovals = $user->hasRole('super_admin') || $user->can('view_hris_approvals');
        $approvalRows = $this->approvalRows($user);
        $personalStats = null;

        {
            $canCreateOvertime = $user->hasRole('super_admin') || $user->can('create_overtime');
            $canCreateClaim = $user->hasRole('super_admin') || $user->can('create_claim');
            $activeYear = (int) HrisSetting::resolve(null, 'hris.active_year', now()->year);
            $monthStart = now()->startOfMonth();
            $monthEnd = now()->endOfMonth();
            $employee = Employee::query()->where('user_id', $user->getKey())->first();

            $personalLeave = LeaveRequest::query()->where(function ($query) use ($user): void {
                $query->where('created_by', $user->getKey())
                    ->orWhere('requester_user_id', $user->getKey())
                    ->orWhereHas('employee', fn ($employee) => $employee->where('user_id', $user->getKey()));
            });
            $personalOvertime = OvertimeRequest::query()->where(function ($query) use ($user): void {
                $query->where('created_by', $user->getKey())
                    ->orWhere('requester_user_id', $user->getKey())
                    ->orWhereHas('employee', fn ($employee) => $employee->where('user_id', $user->getKey()));
            });
            $personalClaims = Claim::query()->where(function ($query) use ($user): void {
                $query->where('created_by', $user->getKey())
                    ->orWhere('requester_user_id', $user->getKey())
                    ->orWhereHas('employee', fn ($employee) => $employee->where('user_id', $user->getKey()));
            });

            $annualLeaveRequestQuery = (clone $personalLeave)->where('status', '!=', 'draft')->whereHas('dates', fn ($dates) => $dates->whereYear('leave_date', $activeYear));
            $approvedLeave = (clone $personalLeave)->where('type', 'leave')->where('status', 'approved')->whereHas('dates', fn ($dates) => $dates->whereYear('leave_date', $activeYear))->with(['dates' => fn ($dates) => $dates->whereYear('leave_date', $activeYear)])->get();
            $approvedSick = (clone $personalLeave)->where('type', 'sick')->where('status', 'approved')->whereHas('dates', fn ($dates) => $dates->whereYear('leave_date', $activeYear))->with(['dates' => fn ($dates) => $dates->whereYear('leave_date', $activeYear)])->get();
            $approvedLeaveDays = (int) $approvedLeave->sum(fn (LeaveRequest $item) => $item->dates->count());
            $approvedSickDays = (int) $approvedSick->sum(fn (LeaveRequest $item) => $item->dates->count());
            $leaveQuota = $employee
                ? max(0, (int) HrisSetting::resolveForYear((int) $employee->company_id, 'hris.annual_leave_quota', $activeYear, 12) - HrisHoliday::collectiveDaysForCompany((int) $employee->company_id, $activeYear))
                : 0;
            $remainingLeave = max(0, $leaveQuota - $approvedLeaveDays);

            $monthlyOvertime = (clone $personalOvertime)
                ->where('status', '!=', 'draft')
                ->whereHas('entries', fn ($entries) => $entries->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()]));
            $monthlyApprovedOvertime = (clone $personalOvertime)
                ->where('status', 'approved')
                ->whereHas('entries', fn ($entries) => $entries->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()]));
            $approvedOvertimeMinutes = (int) OvertimeRequestEntry::query()
                ->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->whereHas('overtimeRequest', function ($overtime) use ($user): void {
                    $overtime->where('status', 'approved')->where(function ($owner) use ($user): void {
                        $owner->where('created_by', $user->getKey())->orWhere('requester_user_id', $user->getKey())->orWhereHas('employee', fn ($employee) => $employee->where('user_id', $user->getKey()));
                    });
                })->sum('duration_minutes');

            $monthlyClaims = (clone $personalClaims)->where('type', 'reimbursement')->where('status', '!=', 'draft')->whereBetween('created_at', [$monthStart, $monthEnd]);
            $monthlyApprovedClaims = (clone $monthlyClaims)->where('status', 'approved');

            $personalStats = [
                    ['label' => 'Cuti & sakit', 'value' => $annualLeaveRequestQuery->count(), 'period' => "Tahun {$activeYear}", 'details' => ["Cuti disetujui: {$approvedLeaveDays} hari", "Sakit disetujui: {$approvedSickDays} hari", 'Sisa kuota cuti: '.($employee ? "{$remainingLeave} hari" : 'belum tersedia')], 'view_url' => $user->hasRole('super_admin') || $user->can('access_hris') ? route('workspace.hris.leave-requests', ['year' => $activeYear]) : null, 'create_url' => $canCreateLeave ? route('workspace.hris.leave-requests.create') : null],
                    ['label' => 'Lembur', 'value' => $monthlyOvertime->count(), 'period' => now()->translatedFormat('F Y'), 'details' => ['Disetujui: '.$monthlyApprovedOvertime->count().' pengajuan', 'Durasi disetujui: '.intdiv($approvedOvertimeMinutes, 60).' jam '.($approvedOvertimeMinutes % 60).' menit'], 'view_url' => $user->hasRole('super_admin') || $user->can('view_any_overtime') ? route('workspace.hris.overtime', ['date_from' => $monthStart->toDateString(), 'date_to' => now()->toDateString()]) : null, 'create_url' => $canCreateOvertime ? route('workspace.hris.overtime.create') : null],
                    ['label' => 'Reimbursement', 'value' => $monthlyClaims->count(), 'period' => now()->translatedFormat('F Y'), 'details' => ['Disetujui: '.$monthlyApprovedClaims->count().' pengajuan', 'Total disetujui: Rp '.number_format((float) $monthlyApprovedClaims->sum('amount'), 0, ',', '.')], 'view_url' => $user->hasRole('super_admin') || $user->can('view_any_claim') ? route('workspace.hris.claims', ['type' => 'reimbursement', 'from' => $monthStart->toDateString(), 'to' => now()->toDateString()]) : null, 'create_url' => $canCreateClaim ? route('workspace.hris.claims.create', ['type' => 'reimbursement']) : null],
            ];
        }
        $employees = $canViewEmployees ? Employee::query()->visibleTo($user) : null;
        $leave = $canViewEmployees && $canViewLeave
            ? LeaveRequest::query()->when(! $user->hasRole('super_admin'), fn ($q) => $q->whereIn('company_id', $user->companies()->pluck('companies.id')))
            : null;

        $stats = [];
        if ($employees) {
            $stats[] = ['label' => 'Karyawan aktif', 'value' => (clone $employees)->where('status', 'active')->count()];
        }
        if ($leave) {
            $stats[] = ['label' => 'Pengajuan menunggu', 'value' => (clone $leave)->whereIn('status', ['pending_manager', 'pending_hr'])->count()];
            $stats[] = ['label' => 'Cuti disetujui tahun ini', 'value' => (clone $leave)->where('type', 'leave')->where('status', 'approved')->whereHas('dates', fn ($q) => $q->whereYear('leave_date', now()->year))->sum('total_days')];
        }

        return view('modules.hris-dashboard', [
            'canCreateEmployees' => $canCreateEmployees,
            'canCreateLeave' => $canCreateLeave,
            'canViewApprovals' => $canViewApprovals,
            'approvalRows' => $approvalRows,
            'canViewEmployees' => $canViewEmployees,
            'personalStats' => $personalStats,
            'stats' => $stats,
            'employees' => $employees ? $employees->with(['company', 'manager'])->latest()->limit(5)->get() : collect(),
        ]);
    }

    private function approvalRows($user): Collection
    {
        if (! $user->hasRole('super_admin') && ! $user->can('view_hris_approvals')) return collect();

        $manager = Employee::query()->where('user_id', $user->getKey())->first();
        $subordinateIds = $manager ? Employee::query()->where('manager_id', $manager->getKey())->pluck('id') : collect();
        $hrCompanyIds = HrisWorkflowApprover::query()->where('workflow_key', 'leave_sick')->where('step', 'hr')->where('user_id', $user->getKey())->where('is_active', true)->pluck('company_id');
        $financeCompanyIds = HrisWorkflowApprover::query()->where('workflow_key', 'claim')->where('step', 'finance')->where('user_id', $user->getKey())->where('is_active', true)->pluck('company_id');
        $finalCompanyIds = HrisWorkflowApprover::query()->where('workflow_key', 'claim')->where('step', 'final')->where('user_id', $user->getKey())->where('is_active', true)->pluck('company_id');

        return collect()
            ->concat(LeaveRequest::query()->with(['employee', 'dates'])->whereIn('employee_id', $subordinateIds)->where('status', 'pending_manager')->latest()->get()->map(fn ($item) => ['item' => $item, 'type' => 'leave', 'step' => 'manager', 'stage' => 'Atasan', 'label' => $item->type === 'sick' ? 'Sakit' : 'Cuti']))
            ->concat(OvertimeRequest::query()->with('employee')->whereIn('employee_id', $subordinateIds)->where('status', 'pending_manager')->latest()->get()->map(fn ($item) => ['item' => $item, 'type' => 'overtime', 'step' => 'manager', 'stage' => 'Atasan', 'label' => 'Lembur']))
            ->concat(Claim::query()->with('employee')->whereIn('employee_id', $subordinateIds)->where('status', 'pending_manager')->latest()->get()->map(fn ($item) => ['item' => $item, 'type' => 'claim', 'step' => 'manager', 'stage' => 'Atasan', 'label' => $item->type === 'cash_advance' ? 'Cash advance' : 'Reimbursement']))
            ->concat(LeaveRequest::query()->with(['employee', 'dates'])->whereIn('company_id', $hrCompanyIds)->where('status', 'pending_hr')->latest()->get()->map(fn ($item) => ['item' => $item, 'type' => 'leave', 'step' => 'hr', 'stage' => 'HR', 'label' => $item->type === 'sick' ? 'Sakit' : 'Cuti']))
            ->concat(OvertimeRequest::query()->with(['employee', 'entries'])->whereIn('company_id', $hrCompanyIds)->where('status', 'pending_hr')->latest()->get()->map(fn ($item) => ['item' => $item, 'type' => 'overtime', 'step' => 'hr', 'stage' => 'HR', 'label' => 'Lembur']))
            ->concat(Claim::query()->with('employee')->whereIn('company_id', $financeCompanyIds)->where('status', 'pending_finance')->latest()->get()->map(fn ($item) => ['item' => $item, 'type' => 'claim', 'step' => 'finance', 'stage' => 'Finance', 'label' => $item->type === 'cash_advance' ? 'Cash advance' : 'Reimbursement']))
            ->concat(Claim::query()->with('employee')->whereIn('company_id', $finalCompanyIds)->where('status', 'pending_final')->latest()->get()->map(fn ($item) => ['item' => $item, 'type' => 'claim', 'step' => 'final', 'stage' => 'Approver final', 'label' => $item->type === 'cash_advance' ? 'Cash advance' : 'Reimbursement']))
            ->sortByDesc(fn (array $row) => $row['item']->created_at?->timestamp ?? 0)
            ->values();
    }
}

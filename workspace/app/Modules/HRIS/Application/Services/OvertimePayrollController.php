<?php

namespace App\Modules\HRIS\Application\Services;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use App\Modules\HRIS\Domain\Models\Employee;
use App\Modules\HRIS\Domain\Models\PayrollOvertimeEntry;
use App\Modules\HRIS\Domain\Models\PayrollPeriod;
use App\Modules\HRIS\Domain\Models\OvertimeRequest;
use Core\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OvertimePayrollController extends Controller
{
    public function index(Request $request, OvertimePayrollService $service): View|RedirectResponse|JsonResponse
    {
        $this->authorizeView($request);
        if ($request->filled('period') && ! $request->attributes->get('payroll_detail_page')) {
            return redirect()->route('workspace.hris.payroll.periods.show', $request->query('period'));
        }
        $perPage = in_array($request->integer('limit'), [10, 25, 50, 100], true) ? $request->integer('limit') : 10;
        $filters = $request->validate([
            'period' => ['nullable', 'string', 'size:26', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i'],
            'period_q' => ['nullable', 'string', 'max:120'],
            'period_company' => ['nullable', 'integer', 'min:1'],
            'period_status' => ['nullable', 'in:open,closed'],
            'period_sort' => ['nullable', 'in:name,company_id,start_date,status'],
            'period_direction' => ['nullable', 'in:asc,desc'],
            'period_page' => ['nullable', 'integer', 'min:1'],
            'partial' => ['nullable', 'in:1'],
            'table' => ['nullable', 'in:eligible,recorded'],
            'eligible_page' => ['nullable', 'integer', 'min:1'],
            'recorded_page' => ['nullable', 'integer', 'min:1'],
            'eligible_q' => ['nullable', 'string', 'max:120'],
            'eligible_sort' => ['nullable', 'in:employee,request_number,work_date,hr_approved_at,duration_minutes'],
            'eligible_direction' => ['nullable', 'in:asc,desc'],
            'recorded_q' => ['nullable', 'string', 'max:120'],
            'recorded_sort' => ['nullable', 'in:employee,request_number,work_date,duration_minutes,recorded_at'],
            'recorded_direction' => ['nullable', 'in:asc,desc'],
        ]);
        $user = $request->user();
        $companyScope = Company::query()->operationalFor($user);
        $companies = $companyScope->orderBy('name')->get(['id', 'name', 'code']);

        $periodSort = $filters['period_sort'] ?? 'start_date';
        $periodDirection = $filters['period_direction'] ?? 'desc';
        $periodsQuery = $service->visiblePeriods($user)
            ->when(filled($filters['period_q'] ?? null), fn ($query) => $query->where('name', 'ilike', '%'.trim($filters['period_q']).'%'))
            ->when(filled($filters['period_company'] ?? null), fn ($query) => $query->where('company_id', $filters['period_company']))
            ->when(filled($filters['period_status'] ?? null), fn ($query) => $query->where('status', $filters['period_status']))
            ->orderBy($periodSort, $periodDirection)
            ->orderByDesc('created_at');
        $periods = $periodsQuery
            ->paginate($perPage, ['*'], 'period_page')
            ->appends($request->except('partial'));
        $periodCompanyNames = Company::query()
            ->whereIn('id', $periods->getCollection()->pluck('company_id')->unique())
            ->pluck('name', 'id');

        $detailPage = (bool) $request->attributes->get('payroll_detail_page');
        if ($request->boolean('partial') && ! $detailPage) {
            return response()->json([
                'html' => view('modules.partials.hris-payroll-period-table', compact(
                    'periods', 'periodCompanyNames', 'periodSort', 'periodDirection',
                ))->render(),
            ]);
        }

        $selectedPeriod = null;
        $selectedCompany = null;
        $eligibleEntries = null;
        $recordedEntries = null;
        $recordedCount = 0;
        $eligibleMinutes = 0;
        $recordedMinutes = 0;
        $eligibleSort = $filters['eligible_sort'] ?? 'work_date';
        $eligibleDirection = $filters['eligible_direction'] ?? 'asc';
        $recordedSort = $filters['recorded_sort'] ?? 'work_date';
        $recordedDirection = $filters['recorded_direction'] ?? 'asc';

        if ($request->filled('period')) {
            $selectedPeriod = $service->visiblePeriods($user)->whereKey($request->query('period'))->firstOrFail();
            $selectedCompany = $companies->firstWhere('id', $selectedPeriod->company_id);
            $eligibleQuery = $service->eligibleRequests($selectedPeriod);
            if (filled($filters['eligible_q'] ?? null)) {
                $search = '%'.trim($filters['eligible_q']).'%';
                $eligibleQuery->where(function ($query) use ($search): void {
                    $query->where('request_number', 'ilike', $search)
                        ->orWhereHas('employee', fn ($employeeQuery) => $employeeQuery->where('full_name', 'ilike', $search)->orWhere('employee_number', 'ilike', $search))
                        ->orWhereHas('entries', fn ($entries) => $entries->whereNotIn('id', PayrollOvertimeEntry::query()->select('overtime_request_entry_id'))->where('work_description', 'ilike', $search));
                });
            }
            if ($eligibleSort === 'employee') {
                $eligibleQuery->orderBy(Employee::query()->select('full_name')->whereColumn('employees.id', 'overtime_requests.employee_id')->limit(1), $eligibleDirection);
            } elseif ($eligibleSort === 'request_number') {
                $eligibleQuery->orderBy('request_number', $eligibleDirection);
            } elseif ($eligibleSort === 'hr_approved_at') {
                $eligibleQuery->orderBy('hr_approved_at', $eligibleDirection);
            } elseif ($eligibleSort === 'duration_minutes') {
                $eligibleQuery->orderBy(\App\Modules\HRIS\Domain\Models\OvertimeRequestEntry::query()
                    ->selectRaw('coalesce(sum(duration_minutes), 0)')
                    ->whereColumn('overtime_request_id', 'overtime_requests.id')
                    ->whereNotIn('id', PayrollOvertimeEntry::query()->select('overtime_request_entry_id')), $eligibleDirection);
            } else {
                $eligibleQuery->orderBy(\App\Modules\HRIS\Domain\Models\OvertimeRequestEntry::query()
                    ->select('work_date')->whereColumn('overtime_request_id', 'overtime_requests.id')
                    ->whereNotIn('id', PayrollOvertimeEntry::query()->select('overtime_request_entry_id'))
                    ->orderBy('work_date')->limit(1), $eligibleDirection);
            }
            $eligibleRequestIds = (clone $eligibleQuery)->reorder()->select('overtime_requests.id');
            $eligibleMinutes = (int) $service->eligibleEntries($selectedPeriod)
                ->whereIn('overtime_request_id', $eligibleRequestIds)
                ->sum('duration_minutes');
            $eligibleEntries = $eligibleQuery
                ->paginate($perPage, ['*'], 'eligible_page')
                ->withQueryString();

            $recordedPayrollEntries = PayrollOvertimeEntry::query()
                ->where('payroll_period_id', $selectedPeriod->getKey());
            $recordedQuery = OvertimeRequest::query()
                ->whereIn('id', (clone $recordedPayrollEntries)->select('overtime_request_id'))
                ->with(['employee.company', 'payrollEntries' => fn ($query) => $query
                    ->where('payroll_period_id', $selectedPeriod->getKey())
                    ->with('overtimeEntry')
                    ->orderBy('work_date')->orderBy('recorded_at')]);
            if (filled($filters['recorded_q'] ?? null)) {
                $search = '%'.trim($filters['recorded_q']).'%';
                $recordedQuery->where(function ($query) use ($search, $selectedPeriod): void {
                    $query->where('request_number', 'ilike', $search)
                        ->orWhereHas('employee', fn ($employeeQuery) => $employeeQuery->where('full_name', 'ilike', $search)->orWhere('employee_number', 'ilike', $search))
                        ->orWhereHas('payrollEntries', fn ($payrollQuery) => $payrollQuery
                            ->where('payroll_period_id', $selectedPeriod->getKey())
                            ->whereHas('overtimeEntry', fn ($entryQuery) => $entryQuery->where('work_description', 'ilike', $search)));
                });
            }
            if ($recordedSort === 'employee') {
                $recordedQuery->orderBy(Employee::query()->select('full_name')->whereColumn('employees.id', 'overtime_requests.employee_id')->limit(1), $recordedDirection);
            } elseif ($recordedSort === 'request_number') {
                $recordedQuery->orderBy('request_number', $recordedDirection);
            } elseif ($recordedSort === 'duration_minutes') {
                $recordedQuery->orderBy(PayrollOvertimeEntry::query()->selectRaw('coalesce(sum(duration_minutes), 0)')->whereColumn('overtime_request_id', 'overtime_requests.id')->where('payroll_period_id', $selectedPeriod->getKey()), $recordedDirection);
            } elseif ($recordedSort === 'recorded_at') {
                $recordedQuery->orderBy(PayrollOvertimeEntry::query()->select('recorded_at')->whereColumn('overtime_request_id', 'overtime_requests.id')->where('payroll_period_id', $selectedPeriod->getKey())->orderBy('recorded_at')->limit(1), $recordedDirection);
            } else {
                $recordedQuery->orderBy(PayrollOvertimeEntry::query()->select('work_date')->whereColumn('overtime_request_id', 'overtime_requests.id')->where('payroll_period_id', $selectedPeriod->getKey())->orderBy('work_date')->limit(1), $recordedDirection);
            }
            $recordedRequestIds = (clone $recordedQuery)->reorder()->select('overtime_requests.id');
            $recordedCount = (int) (clone $recordedPayrollEntries)->whereIn('overtime_request_id', $recordedRequestIds)->count();
            $recordedMinutes = (int) (clone $recordedPayrollEntries)->whereIn('overtime_request_id', $recordedRequestIds)->sum('duration_minutes');
            $recordedEntries = $recordedQuery
                ->paginate($perPage, ['*'], 'recorded_page')
                ->withQueryString();
        }

        if ($request->boolean('partial') && $detailPage && $selectedPeriod) {
            $table = $filters['table'] ?? 'eligible';
            $view = $table === 'recorded'
                ? 'modules.partials.hris-payroll-recorded-table-v3'
                : 'modules.partials.hris-payroll-eligible-table-v2';

            return response()->json(['html' => view($view, [
                'selectedPeriod' => $selectedPeriod,
                'eligibleRequests' => $eligibleEntries,
                'recordedEntries' => $recordedEntries,
                'canManagePayroll' => $request->user()->hasRole('super_admin') || $request->user()->can('manage_hris_payroll'),
            ])->render(), 'eligible_count' => $eligibleEntries?->total() ?? 0, 'eligible_minutes' => $eligibleMinutes,
                'recorded_count' => $recordedCount, 'recorded_minutes' => $recordedMinutes]);
        }

        return view($detailPage ? 'modules.hris-overtime-payroll' : 'modules.hris-overtime-payroll-periods', compact(
            'companies', 'periods', 'periodCompanyNames', 'selectedPeriod', 'selectedCompany', 'eligibleEntries',
            'recordedEntries', 'eligibleMinutes', 'recordedMinutes', 'recordedCount', 'perPage', 'filters',
            'periodSort', 'periodDirection', 'eligibleSort', 'eligibleDirection', 'recordedSort', 'recordedDirection',
            'detailPage',
        ));
    }

    public function show(Request $request, PayrollPeriod $period, OvertimePayrollService $service): View|JsonResponse
    {
        $this->authorizeView($request);
        abort_unless($service->visiblePeriods($request->user())->whereKey($period->getKey())->exists(), 404);
        $request->query->set('period', $period->getKey());
        $request->attributes->set('payroll_detail_page', true);

        return $this->index($request, $service);
    }

    public function auditEvents(Request $request, PayrollPeriod $period, OvertimePayrollService $service): JsonResponse
    {
        $this->authorizeView($request);
        $events = $service->periodAuditEvents($request->user(), $period);

        return response()->json([
            'html' => view('modules.partials.hris-payroll-period-audit-events', compact('events'))->render(),
        ]);
    }

    public function print(Request $request, PayrollPeriod $period, OvertimePayrollService $service, AuditLogger $audit): View
    {
        $this->authorizePrint($request);
        $period = $service->visiblePeriods($request->user())->whereKey($period->getKey())->firstOrFail();
        $audit->record('hris.payroll_period.printed', $period, (int) $period->company_id);
        $requests = OvertimeRequest::query()
            ->whereIn('id', PayrollOvertimeEntry::query()
                ->where('payroll_period_id', $period->getKey())
                ->select('overtime_request_id'))
            ->with([
                'employee',
                'payrollEntries' => fn ($query) => $query
                    ->where('payroll_period_id', $period->getKey())
                    ->with('overtimeEntry')
                    ->orderBy('work_date')->orderBy('recorded_at'),
            ])
            ->orderBy('employee_id')
            ->orderBy('request_number')
            ->get();
        $employeeGroups = $requests->groupBy('employee_id')->map(function ($employeeRequests) {
            $details = $employeeRequests->flatMap(fn ($overtimeRequest) => $overtimeRequest->payrollEntries->map(fn ($record) => [
                'record' => $record,
                'request_number' => $overtimeRequest->request_number,
                'day_type' => $record->overtimeEntry?->day_type,
                'work_description' => $record->overtimeEntry?->work_description,
                'start_time' => $record->overtimeEntry?->start_time,
                'end_time' => $record->overtimeEntry?->end_time,
                'end_date' => ($record->overtimeEntry?->end_date ?? $record->work_date)?->format('d/m/Y'),
            ]))->sortBy(fn ($detail) => ($detail['record']->work_date?->format('Y-m-d') ?? '').' '.($detail['start_time'] ?? ''))->values();
            $workdayMinutes = $details->where('day_type', '!=', 'holiday')->sum(fn ($detail) => $detail['record']->duration_minutes);
            $holidayMinutes = $details->where('day_type', 'holiday')->sum(fn ($detail) => $detail['record']->duration_minutes);

            return [
                'employee' => $employeeRequests->first()->employee,
                'details' => $details,
                'workday_minutes' => $workdayMinutes,
                'holiday_minutes' => $holidayMinutes,
                'total_minutes' => $workdayMinutes + $holidayMinutes,
            ];
        })->sortBy(fn ($group) => mb_strtolower($group['employee']?->full_name ?? ''))->values();
        $totals = [
            'employees' => $employeeGroups->count(),
            'entries' => $employeeGroups->sum(fn ($group) => $group['details']->count()),
            'workday_minutes' => $employeeGroups->sum('workday_minutes'),
            'holiday_minutes' => $employeeGroups->sum('holiday_minutes'),
            'total_minutes' => $employeeGroups->sum('total_minutes'),
        ];
        $company = Company::query()->find($period->company_id);
        $printedBy = (string) ($request->user()->name ?? 'Pengguna Workspace');
        $printedAt = now(config('app.timezone'));

        return view('modules.hris-overtime-payroll-print', compact(
            'period', 'company', 'employeeGroups', 'totals', 'printedBy', 'printedAt',
        ));
    }

    public function storePeriod(OvertimePayrollPeriodRequest $request, OvertimePayrollService $service)
    {
        $data = $request->validated();
        abort_unless(Company::query()->operationalFor($request->user())->whereKey($data['company_id'])->exists(), 403);

        $period = $service->createPeriod($data, $request->user()->getKey());

        $redirect = route('workspace.hris.payroll.periods.show', $period);
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Periode penggajian berhasil dibuat.', 'redirect' => $redirect], 201);
        }

        return redirect($redirect)->with('status', 'Periode penggajian berhasil dibuat. Rincian lembur yang sesuai sudah ditarik untuk ditinjau.');
    }

    public function updatePeriod(OvertimePayrollPeriodRequest $request, PayrollPeriod $period, OvertimePayrollService $service): RedirectResponse|JsonResponse
    {
        $this->authorizePeriod($request, $service, $period);
        $service->updatePeriod($period, $request->validated(), $request->user()->getKey());

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Periode penggajian berhasil diperbarui.']);
        }

        return redirect()->route('workspace.hris.payroll')->with('status', 'Periode penggajian berhasil diperbarui.');
    }

    public function recordEntries(OvertimePayrollEntriesRequest $request, PayrollPeriod $period, OvertimePayrollService $service): RedirectResponse|JsonResponse
    {
        $this->authorizePeriod($request, $service, $period);
        $count = $service->recordRequests($period, $request->validated('request_ids'), $request->user()->getKey());

        if ($request->expectsJson()) {
            return response()->json(['message' => "{$count} rincian lembur berhasil dicatat."]);
        }

        return redirect()->route('workspace.hris.payroll.periods.show', $period)
            ->with('status', "{$count} rincian lembur berhasil dicatat ke periode penggajian.");
    }

    public function recordAllEligible(Request $request, PayrollPeriod $period, OvertimePayrollService $service): RedirectResponse|JsonResponse
    {
        $this->authorizePeriod($request, $service, $period);
        $count = $service->recordAllEligibleRequests($period, $request->user()->getKey());
        $message = $count > 0
            ? "{$count} rincian lembur disetujui berhasil ditarik dan dicatat ke periode penggajian."
            : 'Tidak ada rincian lembur disetujui yang belum dicatat pada periode ini.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return redirect()->route('workspace.hris.payroll.periods.show', $period)->with('status', $message);
    }

    public function cancelEntry(Request $request, PayrollPeriod $period, PayrollOvertimeEntry $payrollEntry, OvertimePayrollService $service): RedirectResponse|JsonResponse
    {
        $this->authorizePeriod($request, $service, $period);
        $service->cancelRecordedEntry($period, $payrollEntry, $request->user()->getKey());

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Pencatatan rincian lembur berhasil dibatalkan.']);
        }

        return redirect()->route('workspace.hris.payroll.periods.show', $period)->with('status', 'Pencatatan rincian lembur berhasil dibatalkan.');
    }

    public function cancelRequest(Request $request, PayrollPeriod $period, OvertimeRequest $overtimeRequest, OvertimePayrollService $service): RedirectResponse|JsonResponse
    {
        $this->authorizePeriod($request, $service, $period);
        $count = $service->cancelRecordedRequest($period, $overtimeRequest, $request->user()->getKey());

        if ($request->expectsJson()) {
            return response()->json(['message' => "{$count} rincian pada pengajuan berhasil dibatalkan."]);
        }

        return redirect()->route('workspace.hris.payroll.periods.show', $period)
            ->with('status', "{$count} rincian pada pengajuan berhasil dibatalkan.");
    }

    public function cancelRequests(OvertimePayrollEntriesRequest $request, PayrollPeriod $period, OvertimePayrollService $service): RedirectResponse|JsonResponse
    {
        $this->authorizePeriod($request, $service, $period);
        $result = $service->cancelRecordedRequests($period, $request->validated('request_ids'), $request->user()->getKey());
        $message = "Pencatatan {$result['request_count']} pengajuan ({$result['entry_count']} rincian) berhasil dibatalkan.";

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return redirect()->route('workspace.hris.payroll.periods.show', $period)->with('status', $message);
    }

    public function closePeriod(Request $request, PayrollPeriod $period, OvertimePayrollService $service): RedirectResponse
    {
        $this->authorizePeriod($request, $service, $period);
        $service->closePeriod($period, $request->user()->getKey());

        return redirect()->route('workspace.hris.payroll.periods.show', $period)
            ->with('status', 'Periode penggajian ditutup. Rincian yang belum dicatat tetap mengikuti tanggal persetujuan final HR dalam periode ini.');
    }

    public function reopenPeriod(OvertimePayrollReopenRequest $request, PayrollPeriod $period, OvertimePayrollService $service): RedirectResponse
    {
        $this->authorizePeriod($request, $service, $period);
        $service->reopenPeriod($period, $request->validated('reason'), $request->user()->getKey());

        return redirect()->route('workspace.hris.payroll.periods.show', $period)
            ->with('status', 'Periode penggajian dibuka kembali. Rincian lembur dengan tanggal persetujuan final HR dalam rentang periode dapat ditinjau dan dicatat.');
    }

    private function authorizeView(Request $request): void
    {
        abort_unless(
            $request->user()->hasRole('super_admin')
                || $request->user()->can('view_hris_payroll')
                || $request->user()->can('manage_hris_payroll'),
            403,
        );
    }

    private function authorizePrint(Request $request): void
    {
        abort_unless(
            $request->user()->hasRole('super_admin')
                || $request->user()->can('print_hris_overtime'),
            403,
        );
        $this->authorizeView($request);
    }

    private function authorizePeriod(Request $request, OvertimePayrollService $service, PayrollPeriod $period): void
    {
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->can('manage_hris_payroll'), 403);
        abort_unless($service->visiblePeriods($request->user())->whereKey($period->getKey())->exists(), 404);
    }
}

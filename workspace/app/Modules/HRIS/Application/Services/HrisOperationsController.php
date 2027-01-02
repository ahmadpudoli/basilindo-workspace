<?php

namespace App\Modules\HRIS\Application\Services;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use App\Modules\HRIS\Domain\Models\Claim;
use App\Modules\HRIS\Domain\Models\ClaimExpenseItem;
use App\Modules\HRIS\Domain\Models\ClaimExpenseAttachment;
use App\Modules\HRIS\Domain\Models\ApprovalEvent;
use App\Modules\HRIS\Domain\Models\Employee;
use App\Modules\HRIS\Domain\Models\LeaveRequest;
use App\Modules\HRIS\Domain\Models\HrisHoliday;
use App\Modules\HRIS\Domain\Models\OvertimeRequest;
use App\Modules\HRIS\Domain\Models\OvertimeRequestEntry;
use App\Modules\HRIS\Domain\Models\HrisWorkflowApprover;
use App\Modules\HRIS\Domain\Models\HrisExpenseCategory;
use Core\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class HrisOperationsController extends Controller
{
    public function approvals(Request $request): View|JsonResponse
    {
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->can('view_hris_approvals'), 403);
        $searchInput = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $search = trim((string) ($searchInput['q'] ?? ''));
        $typeFilter = in_array($request->string('type')->toString(), ['leave', 'overtime', 'claim'], true) ? $request->string('type')->toString() : '';
        $stepFilter = in_array($request->string('step')->toString(), ['manager', 'hr', 'finance', 'final'], true) ? $request->string('step')->toString() : '';
        $perPage = in_array($request->integer('limit'), [10, 25, 50, 100], true) ? $request->integer('limit') : 10;
        $sort = in_array($request->string('sort')->toString(), ['type', 'employee', 'created_at'], true) ? $request->string('sort')->toString() : 'created_at';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';
        $filterEmployee = static function ($query) use ($search): void {
            if ($search !== '') {
                $query->whereHas('employee', fn ($employee) => $employee->where('full_name', 'ilike', '%'.$search.'%')->orWhere('employee_number', 'ilike', '%'.$search.'%'));
            }
        };
        $manager = Employee::query()->where('user_id', $request->user()->getKey())->first();
        $subordinateIds = $manager ? Employee::query()->where('manager_id', $manager->getKey())->pluck('id') : collect();
        $leaveApprovals = LeaveRequest::query()->with(['employee', 'dates'])->whereIn('employee_id', $subordinateIds)->where('status', 'pending_manager')->when($search !== '', $filterEmployee)->when($typeFilter === '' || $typeFilter === 'leave', fn ($query) => $query)->when($typeFilter === 'overtime' || $typeFilter === 'claim' || $stepFilter === 'hr', fn ($query) => $query->whereRaw('1 = 0'))->latest()->get();
        $overtimeApprovals = OvertimeRequest::query()->with(['employee', 'entries'])->whereIn('employee_id', $subordinateIds)->where('status', 'pending_manager')->when($search !== '', $filterEmployee)->when($typeFilter === '' || $typeFilter === 'overtime', fn ($query) => $query)->when($typeFilter === 'leave' || $typeFilter === 'claim' || $stepFilter === 'hr', fn ($query) => $query->whereRaw('1 = 0'))->latest()->get();
        $claimApprovals = Claim::query()->with(['employee', 'expenseItems'])->whereIn('employee_id', $subordinateIds)->where('status', 'pending_manager')->when($search !== '', $filterEmployee)->when($typeFilter === '' || $typeFilter === 'claim', fn ($query) => $query)->when($typeFilter === 'leave' || $typeFilter === 'overtime' || $stepFilter === 'hr', fn ($query) => $query->whereRaw('1 = 0'))->latest()->get();
        $hrCompanyIds = HrisWorkflowApprover::query()->where('workflow_key', 'leave_sick')->where('step', 'hr')->where('user_id', $request->user()->getKey())->where('is_active', true)->pluck('company_id');
        $overtimeHrCompanyIds = $hrCompanyIds;
        $financeCompanyIds = HrisWorkflowApprover::query()->where('workflow_key', 'claim')->where('step', 'finance')->where('user_id', $request->user()->getKey())->where('is_active', true)->pluck('company_id');
        $finalCompanyIds = HrisWorkflowApprover::query()->where('workflow_key', 'claim')->where('step', 'final')->where('user_id', $request->user()->getKey())->where('is_active', true)->pluck('company_id');
        $leaveHrApprovals = LeaveRequest::query()->with(['employee', 'dates'])->whereIn('company_id', $hrCompanyIds)->where('status', 'pending_hr')->when($search !== '', $filterEmployee)->when($typeFilter === '' || $typeFilter === 'leave', fn ($query) => $query)->when($typeFilter === 'overtime' || $typeFilter === 'claim' || $stepFilter === 'manager', fn ($query) => $query->whereRaw('1 = 0'))->latest()->get();
        $overtimeHrApprovals = OvertimeRequest::query()->with(['employee', 'entries'])->whereIn('company_id', $overtimeHrCompanyIds)->where('status', 'pending_hr')->when($search !== '', $filterEmployee)->when($typeFilter === '' || $typeFilter === 'overtime', fn ($query) => $query)->when($typeFilter === 'leave' || $typeFilter === 'claim' || $stepFilter === 'manager', fn ($query) => $query->whereRaw('1 = 0'))->latest()->get();
        $financeApprovals = Claim::query()->with(['employee', 'expenseItems'])->whereIn('company_id', $financeCompanyIds)->where('status', 'pending_finance')->when($search !== '', $filterEmployee)->when($typeFilter === '' || $typeFilter === 'claim', fn ($query) => $query)->when($typeFilter === 'leave' || $typeFilter === 'overtime' || $stepFilter === 'manager', fn ($query) => $query->whereRaw('1 = 0'))->latest()->get();
        $finalApprovals = Claim::query()->with(['employee', 'expenseItems'])->whereIn('company_id', $finalCompanyIds)->where('status', 'pending_final')->when($search !== '', $filterEmployee)->when($typeFilter === '' || $typeFilter === 'claim', fn ($query) => $query)->when($typeFilter === 'leave' || $typeFilter === 'overtime' || $stepFilter === 'manager', fn ($query) => $query->whereRaw('1 = 0'))->latest()->get();
        $approvalRows = collect()
            ->concat($leaveApprovals->map(fn ($item) => ['item' => $item, 'type' => 'leave', 'step' => 'manager', 'stage' => 'Atasan']))
            ->concat($overtimeApprovals->map(fn ($item) => ['item' => $item, 'type' => 'overtime', 'step' => 'manager', 'stage' => 'Atasan']))
            ->concat($claimApprovals->map(fn ($item) => ['item' => $item, 'type' => 'claim', 'step' => 'manager', 'stage' => 'Atasan']))
            ->concat($leaveHrApprovals->map(fn ($item) => ['item' => $item, 'type' => 'leave', 'step' => 'hr', 'stage' => 'HR']))
            ->concat($overtimeHrApprovals->map(fn ($item) => ['item' => $item, 'type' => 'overtime', 'step' => 'hr', 'stage' => 'HR']))
            ->concat($financeApprovals->map(fn ($item) => ['item' => $item, 'type' => 'claim', 'step' => 'finance', 'stage' => 'Finance']))
            ->concat($finalApprovals->map(fn ($item) => ['item' => $item, 'type' => 'claim', 'step' => 'final', 'stage' => 'Approver final']))
            ->values();
        if ($stepFilter !== '') $approvalRows = $approvalRows->filter(fn (array $row): bool => $row['step'] === $stepFilter)->values();
        $supportingDisk = Storage::disk(config('filesystems.default', 's3'));
        $approvalRows = $approvalRows->map(function (array $row) use ($supportingDisk): array {
            $objectKey = $row['item']->supporting_document_id;
            $row['has_supporting_document'] = filled($objectKey) && $supportingDisk->exists((string) $objectKey);
            $row['supporting_mime_type'] = $row['has_supporting_document'] ? ($supportingDisk->mimeType((string) $objectKey) ?: 'application/octet-stream') : null;
            $row['can_preview_supporting_document'] = $row['supporting_mime_type'] === 'application/pdf' || str_starts_with((string) $row['supporting_mime_type'], 'image/');

            return $row;
        });

        $approvalRows = $approvalRows->sortBy(fn (array $row) => match ($sort) {
            'type' => $row['type'],
            'employee' => mb_strtolower((string) ($row['item']->employee?->full_name ?? '')),
            default => $row['item']->created_at?->timestamp ?? 0,
        }, SORT_NATURAL, $direction !== 'asc')->values();
        $page = LengthAwarePaginator::resolveCurrentPage('page');
        $approvalRows = new LengthAwarePaginator($approvalRows->forPage($page, $perPage)->values(), $approvalRows->count(), $perPage, $page, ['path' => $request->url(), 'query' => $request->query()]);

        $viewData = compact('approvalRows', 'search', 'typeFilter', 'stepFilter', 'perPage', 'sort', 'direction');
        if ($request->boolean('partial')) {
            $rendered = view('modules.hris-approvals-table', $viewData)->render();
            $document = new \DOMDocument('1.0', 'UTF-8');
            $previous = libxml_use_internal_errors(true);
            $document->loadHTML('<?xml encoding="utf-8" ?>'.$rendered);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $table = (new \DOMXPath($document))->query('//*[@data-workspace-ajax-table-container="" or @data-table-owner="hris-approvals"]')->item(0);
            abort_if(! $table, 500, 'Tabel approval tidak dapat dirender.');
            $html = '';
            foreach ($table->childNodes as $child) $html .= $document->saveHTML($child);
            return response()->json(['html' => $html]);
        }
        return view('modules.hris-approvals-table', $viewData);
    }

    public function approvalDetail(Request $request, string $type, string $id, string $step): View
    {
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->can('view_hris_approvals'), 403);

        $model = match ($type) {
            'leave' => LeaveRequest::query()->with(['employee.company', 'employee.manager', 'dates', 'approvalEvents.actor'])->findOrFail($id),
            'overtime' => OvertimeRequest::query()->with(['employee.company', 'employee.manager', 'entries', 'approvalEvents.actor', 'project.clients', 'opportunity.project', 'opportunity.account', 'opportunity.contact', 'opportunity.pipelineStage', 'opportunity.closingStatus'])->findOrFail($id),
            'claim' => Claim::query()->with(['employee.company', 'employee.manager', 'expenseItems.attachments', 'project'])->findOrFail($id),
            default => abort(404),
        };

        $expectedStatus = match ($step) { 'manager' => 'pending_manager', 'hr' => 'pending_hr', 'finance' => 'pending_finance', 'final' => 'pending_final', default => null };
        $isHistoryOnly = $request->boolean('history');
        if ($isHistoryOnly) {
            abort_unless($this->hasApprovalHistoryAccess($request, $type, $model->getKey(), (int) $model->company_id, $step), 403);
            $canAct = false;
        } else {
            abort_unless($request->user()->hasRole('super_admin') || $request->user()->companies()->whereKey($model->company_id)->exists(), 403);
            if ($step === 'manager') {
                abort_unless($request->user()->hasRole('super_admin') || (int) $model->employee?->manager?->user_id === (int) $request->user()->getKey(), 403);
            } else {
                $workflowKey = in_array($type, ['leave', 'overtime'], true) ? 'leave_sick' : $type;
                abort_unless($request->user()->hasRole('super_admin') || in_array((int) $request->user()->getKey(), HrisWorkflowApprover::approverIds((int) $model->company_id, $workflowKey, $step), true), 403);
            }
            abort_unless($model->status === $expectedStatus, 404);
            $canAct = true;
        }
        $holidayWorkdayDates = collect();
        if ($type === 'leave' && $model->holiday_workday_exception) {
            $requestedDateStrings = $model->dates
                ->map(fn ($date) => $date->leave_date?->toDateString())
                ->filter()
                ->unique()
                ->values();
            if ($requestedDateStrings->isNotEmpty()) {
                $holidayWorkdayDates = HrisHoliday::query()
                    ->where('is_active', true)
                    ->forCompany((int) $model->company_id)
                    ->whereIn('holiday_date', $requestedDateStrings)
                    ->get(['holiday_date', 'name'])
                    ->keyBy(fn (HrisHoliday $holiday) => $holiday->holiday_date?->toDateString());
            }
        }
        $backUrl = route('workspace.hris.approvals');
        $returnUrl = $request->query('return');
        $returnPath = is_string($returnUrl) ? parse_url($returnUrl, PHP_URL_PATH) : null;
        $myApprovalsPath = parse_url(route('workspace.hris.my-approvals'), PHP_URL_PATH);
        $returnHost = is_string($returnUrl) ? parse_url($returnUrl, PHP_URL_HOST) : null;
        if ($returnPath === $myApprovalsPath && ($returnHost === null || hash_equals((string) $request->getHost(), $returnHost))) {
            $backUrl = $returnUrl;
        }
        $supportingDisk = Storage::disk(config('filesystems.default', 's3'));
        $hasSupportingDocument = $type !== 'claim' && filled($model->supporting_document_id) && $supportingDisk->exists((string) $model->supporting_document_id);
        $supportingMimeType = $hasSupportingDocument ? ($supportingDisk->mimeType((string) $model->supporting_document_id) ?: 'application/octet-stream') : null;
        if ($hasSupportingDocument && strtolower(pathinfo((string) $model->supporting_document_id, PATHINFO_EXTENSION)) === 'pdf') {
            $supportingMimeType = 'application/pdf';
        }
        $canPreviewSupportingDocument = $supportingMimeType === 'application/pdf' || str_starts_with((string) $supportingMimeType, 'image/');
        $approvalTimeline = collect();
        if ($type === 'claim') {
            $model->load('approvalEvents.actor');
            $approvalTimeline->push([
                'action' => 'submitted', 'label' => 'Pengajuan dibuat', 'step' => 'Pemohon',
                'actor' => $model->employee?->full_name ?? 'Pemohon',
                'at' => $model->submitted_at ?: $model->created_at, 'comment' => null, 'state' => 'is-done',
            ]);
            foreach ($model->approvalEvents as $event) {
                $stepLabel = match ($event->step) {
                    'manager' => 'Atasan', 'finance' => 'Finance', 'final' => 'Approver final',
                    'requester' => 'Pemohon', 'payment' => 'Pembayaran', default => ucfirst((string) $event->step),
                };
                [$actionLabel, $state] = match ($event->action) {
                    'approve' => ['Menyetujui pengajuan', 'is-done'],
                    'reject' => ['Menolak pengajuan', 'is-danger'],
                    'request_revision' => ['Meminta revisi', 'is-warning'],
                    'resubmitted' => ['Pengajuan dikirim ulang', 'is-warning'],
                    default => [ucfirst(str_replace('_', ' ', (string) $event->action)), 'is-done'],
                };
                $approvalTimeline->push([
                    'action' => $event->action, 'label' => $actionLabel, 'step' => $stepLabel,
                    'actor' => $event->actor?->name ?? 'Pengguna', 'at' => $event->created_at,
                    'comment' => $event->comment, 'state' => $state,
                ]);
            }
            $approvalTimeline = $approvalTimeline->sortBy('at')->values();
        }
        $typeLabel = match ($type) {
            'leave' => $model->type === 'sick' ? 'Sakit' : 'Cuti',
            'overtime' => 'Lembur',
            default => $model->type === 'cash_advance' ? 'Cash advance' : 'Reimbursement',
        };
        $stage = match ($step) { 'manager' => 'Atasan', 'hr' => 'HR', 'finance' => 'Finance', 'final' => 'Approver final', default => ucfirst($step) };

        return view('modules.hris-approval-detail', compact('model', 'type', 'step', 'stage', 'typeLabel', 'hasSupportingDocument', 'supportingMimeType', 'canPreviewSupportingDocument', 'approvalTimeline', 'backUrl', 'isHistoryOnly', 'canAct', 'holidayWorkdayDates'));
    }

    public function overtime(Request $request): View
    {
        $summaryView = $request->string('view')->toString() === 'summary';
        if ($summaryView) {
            abort_unless($request->user()->hasRole('super_admin') || $request->user()->can('view_hris_overtime_summary'), 403);
        } else {
            Gate::authorize('viewAny', OvertimeRequest::class);
        }

        $items = OvertimeRequest::query()
            ->when($summaryView && ! $request->user()->hasRole('super_admin'), fn ($query) => $query->whereIn('company_id', $request->user()->companies()->pluck('companies.id')))
            ->when(! $summaryView, fn ($query) => $query->visibleTo($request->user()))
            ->with(['employee', 'entries'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('modules.hris-overtime', compact('items', 'summaryView'));
    }

    public function overtimeSummary(Request $request): View|JsonResponse
    {
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->can('view_hris_overtime_summary'), 403);
        $companyScope = $request->user()->hasRole('super_admin') ? null : $request->user()->companies()->pluck('companies.id');
        $companies = Company::query()->operationalFor($request->user())->orderBy('name')->get(['id', 'name', 'code']);
        $statusOptions = ['draft' => 'Draft', 'pending_manager' => 'Menunggu atasan', 'pending_hr' => 'Menunggu HR', 'needs_revision' => 'Perlu revisi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
        $normalizeIds = static fn (mixed $values): array => collect(is_array($values) ? $values : [])->filter(fn ($value) => is_scalar($value) && ctype_digit((string) $value))->map(fn ($value) => (int) $value)->unique()->values()->all();
        $selectedCompanyIds = $normalizeIds($request->query('companies', []));
        if ($companyScope !== null) $selectedCompanyIds = array_values(array_intersect($selectedCompanyIds, $companyScope->map(fn ($id) => (int) $id)->all()));
        $selectedStatuses = collect(is_array($request->query('statuses')) ? $request->query('statuses') : [])->filter(fn ($value) => is_string($value) && array_key_exists($value, $statusOptions))->unique()->values()->all();
        $approvalByMe = $request->query('approved_by_me');
        $approvalByMe = in_array($approvalByMe, ['approved', 'rejected'], true)
            ? $approvalByMe
            : ($request->boolean('approved_by_me') ? 'approved' : '');
        $searchKeyword = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? ''));
        $isValidDate = static function ($value): bool { if (! is_string($value) || ! preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $value)) return false; [$year, $month, $day] = array_map('intval', explode('-', $value)); return checkdate($month, $day, $year); };
        $viewMode = $request->query('view') === 'employees' ? 'employees' : 'requests';
        $defaultPeriodFrom = $viewMode === 'employees' ? now()->startOfMonth()->toDateString() : now()->startOfYear()->toDateString();
        $periodFrom = $isValidDate($request->query('from')) ? $request->query('from') : $defaultPeriodFrom;
        $periodTo = $isValidDate($request->query('to')) ? $request->query('to') : now()->toDateString();
        if ($periodFrom > $periodTo) [$periodFrom, $periodTo] = [$periodTo, $periodFrom];
        $period = in_array($request->query('period'), ['today', 'yesterday', 'last_7_days', 'last_30_days', 'month', 'last_month', 'year', 'last_year', 'custom'], true) ? $request->query('period') : 'custom';
        $perPage = in_array($request->integer('limit'), [10, 25, 50, 100], true) ? $request->integer('limit') : 10;
        $allowedSorts = $viewMode === 'employees' ? ['employee', 'requests_count', 'approved_minutes'] : ['request_number', 'work_date', 'duration_minutes', 'status', 'created_at'];
        $sort = in_array($request->string('sort')->toString(), $allowedSorts, true) ? $request->string('sort')->toString() : ($viewMode === 'employees' ? 'employee' : 'created_at');
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';
        $filteredQuery = OvertimeRequest::query()
            ->when($companyScope !== null, fn ($query) => $query->whereIn('company_id', $companyScope))
            ->when($selectedCompanyIds !== [], fn ($query) => $query->whereIn('company_id', $selectedCompanyIds))
            ->whereHas('entries', fn ($entries) => $entries->whereDate('work_date', '>=', $periodFrom)->whereDate('work_date', '<=', $periodTo))
            ->when($selectedStatuses !== [], fn ($query) => $query->whereIn('status', $selectedStatuses))
            ->when($approvalByMe !== '', fn ($query) => $query->whereHas('approvalEvents', fn ($events) => $events->where('actor_id', $request->user()->getKey())->where('action', $approvalByMe === 'approved' ? 'approve' : 'reject')))
            ->when($searchKeyword !== '', function ($query) use ($searchKeyword): void { $pattern = '%'.$searchKeyword.'%'; $query->where(function ($search) use ($pattern): void { $search->where('request_number', 'ilike', $pattern)->orWhereHas('employee', fn ($employee) => $employee->where('full_name', 'ilike', $pattern)->orWhere('employee_number', 'ilike', $pattern)); }); });
        if ($viewMode === 'employees') {
            $overtimeModel = new OvertimeRequest;
            $overtimeConnection = $overtimeModel->getConnection();
            $overtimeTable = $overtimeConnection->getQueryGrammar()->wrapTable($overtimeModel->getTable());
            $periodAlias = $overtimeConnection->getTablePrefix().'overtime_period_entries';
            $periodEntryMinutes = OvertimeRequestEntry::query()
                ->select('overtime_request_id')
                ->selectRaw('SUM(duration_minutes) as period_minutes')
                ->whereDate('work_date', '>=', $periodFrom)
                ->whereDate('work_date', '<=', $periodTo)
                ->groupBy('overtime_request_id');
            $itemsQuery = (clone $filteredQuery)
                ->leftJoinSub($periodEntryMinutes, 'overtime_period_entries', fn ($join) => $join->on('overtime_period_entries.overtime_request_id', '=', 'overtime_requests.id'))
                ->select('overtime_requests.employee_id', 'overtime_requests.company_id')
                ->selectRaw("COUNT(*) as requests_count, SUM(CASE WHEN {$overtimeTable}.status = 'approved' THEN 1 ELSE 0 END) as approved_count, SUM(CASE WHEN {$overtimeTable}.status = 'approved' THEN COALESCE({$periodAlias}.period_minutes, 0) ELSE 0 END) as approved_minutes")
                ->with('employee.company')
                ->groupBy('overtime_requests.employee_id', 'overtime_requests.company_id');
            if ($sort === 'employee') {
                $itemsQuery->orderBy(Employee::query()->select('full_name')->whereColumn('employees.id', 'overtime_requests.employee_id')->limit(1), $direction);
            } else {
                $itemsQuery->orderBy($sort, $direction);
            }
            $items = $itemsQuery->paginate($perPage)->withQueryString();
            $employeeIds = $items->getCollection()->pluck('employee_id')->all();
            $detailsByEmployee = $employeeIds === [] ? collect() : (clone $filteredQuery)
                ->whereIn('employee_id', $employeeIds)
                ->with(['entries' => fn ($entries) => $entries->whereDate('work_date', '>=', $periodFrom)->whereDate('work_date', '<=', $periodTo)->orderBy('sort_order'), 'payrollEntries.period', 'approvalEvents'])
                ->withCount('entries')
                ->orderBy(OvertimeRequestEntry::query()->select('work_date')->whereColumn('overtime_request_id', 'overtime_requests.id')->orderBy('work_date')->limit(1))
                ->get()
                ->groupBy('employee_id');
            $items->getCollection()->each(function ($group) use ($detailsByEmployee): void {
                $group->details = $detailsByEmployee->get($group->employee_id, collect());
                $this->attachOvertimePayrollStatus($group->details);
            });
        } else {
            $itemsQuery = (clone $filteredQuery)->with(['employee.company', 'entries.payrollRecords.period', 'approvalEvents']);
            if ($sort === 'work_date') {
                $itemsQuery->orderBy(OvertimeRequestEntry::query()->select('work_date')->whereColumn('overtime_request_id', 'overtime_requests.id')->orderBy('work_date')->limit(1), $direction);
            } else {
                $itemsQuery->orderBy($sort, $direction);
            }
            $items = $itemsQuery->paginate($perPage)->withQueryString();
            $this->attachOvertimePayrollStatus($items->getCollection());
        }
        $metricsQuery = clone $filteredQuery;
        $periodEntries = fn ($query) => $query
            ->whereDate('work_date', '>=', $periodFrom)
            ->whereDate('work_date', '<=', $periodTo)
            ->whereIn('overtime_request_id', (clone $metricsQuery)->select('id'));
        $pendingStatuses = ['pending_manager', 'pending_hr'];
        $metrics = [
            'total' => (clone $metricsQuery)->count(),
            'total_minutes' => (int) $periodEntries(OvertimeRequestEntry::query())->sum('duration_minutes'),
            'pending' => (clone $metricsQuery)->whereIn('status', $pendingStatuses)->count(),
            'pending_minutes' => (int) $periodEntries(OvertimeRequestEntry::query()->whereIn('overtime_request_id', (clone $metricsQuery)->whereIn('status', $pendingStatuses)->select('id')))->sum('duration_minutes'),
            'approved' => (clone $metricsQuery)->where('status', 'approved')->count(),
            'approved_minutes' => (int) OvertimeRequestEntry::query()
                ->whereDate('work_date', '>=', $periodFrom)
                ->whereDate('work_date', '<=', $periodTo)
                ->whereIn('overtime_request_id', (clone $metricsQuery)->where('status', 'approved')->select('id'))
                ->sum('duration_minutes'),
            'rejected' => (clone $metricsQuery)->where('status', 'rejected')->count(),
            'rejected_minutes' => (int) OvertimeRequestEntry::query()
                ->whereDate('work_date', '>=', $periodFrom)
                ->whereDate('work_date', '<=', $periodTo)
                ->whereIn('overtime_request_id', (clone $metricsQuery)->where('status', 'rejected')->select('id'))
                ->sum('duration_minutes'),
        ];

        $viewData = compact('items', 'metrics', 'companies', 'statusOptions', 'selectedCompanyIds', 'selectedStatuses', 'approvalByMe', 'searchKeyword', 'period', 'periodFrom', 'periodTo', 'perPage', 'sort', 'direction', 'viewMode');
        if ($request->boolean('partial')) {
            $page = view('modules.hris-overtime-summary', $viewData)->render();
            $document = new \DOMDocument('1.0', 'UTF-8');
            $previous = libxml_use_internal_errors(true);
            $document->loadHTML('<?xml encoding="UTF-8">'.$page);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $table = (new \DOMXPath($document))->query('//*[@data-table-owner="hris-overtime-summary"]')->item(0);
            $html = '';
            if ($table !== null) {
                foreach ($table->childNodes as $child) {
                    $html .= $document->saveHTML($child);
                }
            }

            return response()->json([
                'html' => $html,
                'summary_html' => view('modules.partials.hris-overtime-summary-overview', $viewData)->render(),
            ]);
        }

        return view('modules.hris-overtime-summary', $viewData);
    }

    private function attachOvertimePayrollStatus(\Illuminate\Support\Collection $requests): void
    {
        foreach ($requests as $overtimeRequest) {
            $records = $overtimeRequest->relationLoaded('payrollEntries')
                ? $overtimeRequest->payrollEntries
                : $overtimeRequest->entries->flatMap(fn ($entry) => $entry->payrollRecords);
            $recordedCount = $records->pluck('overtime_request_entry_id')->unique()->count();
            $totalCount = (int) ($overtimeRequest->entries_count ?? $overtimeRequest->entries->count());

            $overtimeRequest->setAttribute('payroll_status_label', $recordedCount === 0
                ? 'Belum dicatat'
                : ($recordedCount >= $totalCount ? 'Sudah dicatat' : 'Sebagian dicatat'));
            $overtimeRequest->setAttribute('payroll_period_names', $records->pluck('period.name')->filter()->unique()->values());
            $overtimeRequest->setAttribute('payroll_recorded_at', $records->pluck('recorded_at')->filter()->sort()->last());
        }
    }
    public function overtimeCreate(Request $request): View { Gate::authorize('create', OvertimeRequest::class); $requestNumber = OvertimeRequest::generateRequestNumber(); $request->session()->put('hris.request_number.overtime', $requestNumber); return view('modules.hris-overtime-form', ['employees' => Employee::query()->visibleTo($request->user())->where('status', 'active')->orderBy('full_name')->get(), 'requestNumber' => $requestNumber]); }
    public function overtimeStore(OvertimeRequestForm $request, OvertimeService $service): RedirectResponse { Gate::authorize('create', OvertimeRequest::class); $employee = Employee::query()->visibleTo($request->user())->findOrFail($request->validated('employee_id')); $data = $request->validated(); $data['request_number'] = $request->session()->pull('hris.request_number.overtime', null); $service->submit($employee, $data, $request->user()->id); return redirect()->route('workspace.hris.overtime')->with('status', 'Pengajuan lembur berhasil dikirim.'); }

    public function claims(Request $request): View|JsonResponse
    {
        $type = in_array($request->string('type')->toString(), ['reimbursement', 'cash_advance'], true) ? $request->string('type')->toString() : null;
        $summaryView = $request->string('view')->toString() === 'summary';
        if ($summaryView) {
            abort_unless($type !== null, 404);
            $permission = $type === 'reimbursement' ? 'view_hris_reimbursement_summary' : 'view_hris_cash_advance_summary';
            abort_unless($request->user()->hasRole('super_admin') || $request->user()->can($permission), 403);
        } else {
            Gate::authorize('viewAny', Claim::class);
        }
        $statusOptions = [
            'draft' => 'Draft', 'submitted' => 'Diajukan', 'pending_manager' => 'Menunggu persetujuan atasan',
            'pending_finance' => 'Menunggu persetujuan Finance', 'pending_final' => 'Menunggu persetujuan final',
            'awaiting_accountability' => 'Menunggu pertanggungjawaban',
            'needs_revision' => 'Perlu revisi', 'approved' => 'Disetujui',
            'completed' => 'Selesai', 'rejected' => 'Ditolak',
        ];
        $paymentStatusOptions = ['not_started' => 'Belum ada', 'pending_payment' => 'Menunggu pembayaran', 'paid' => 'Dibayar'];
        if ($summaryView) unset($statusOptions['draft']);
        $typeOptions = ['reimbursement' => 'Reimbursement', 'cash_advance' => 'Cash Advance'];
        $selectedTypes = is_array($request->query('types'))
            ? array_values(array_unique(array_filter($request->query('types'), fn ($value) => is_string($value) && array_key_exists($value, $typeOptions))))
            : [];
        if ($summaryView) {
            $selectedTypes = [$type];
        } elseif ($selectedTypes === [] && $type !== null) {
            $selectedTypes = [$type];
        }
        $activeTabType = ! $summaryView && count($selectedTypes) === 1 ? $selectedTypes[0] : ($summaryView ? $type : null);
        // Accountability is a claim status; payment lifecycle is filtered separately below.
        if ($activeTabType === 'reimbursement') {
            unset($statusOptions['awaiting_accountability'], $statusOptions['completed']);
        } elseif ($activeTabType === 'cash_advance') {
            unset($paymentStatusOptions['pending_payment'], $paymentStatusOptions['paid']);
        }
        $selectedStatuses = is_array($request->query('statuses'))
            ? array_values(array_unique(array_filter($request->query('statuses'), fn ($value) => is_string($value) && array_key_exists($value, $statusOptions))))
            : [];
        $selectedPaymentStatuses = is_array($request->query('payment_statuses'))
            ? array_values(array_unique(array_filter($request->query('payment_statuses'), fn ($value) => is_string($value) && array_key_exists($value, $paymentStatusOptions))))
            : [];
        $isValidDate = static function ($value): bool {
            if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return false;
            [$year, $month, $day] = array_map('intval', explode('-', $value));
            return checkdate($month, $day, $year);
        };
        $defaultPeriodFrom = now()->startOfMonth()->toDateString();
        $defaultPeriodTo = now()->toDateString();
        $periodFrom = $isValidDate($request->query('from')) ? $request->query('from') : $defaultPeriodFrom;
        $periodTo = $isValidDate($request->query('to')) ? $request->query('to') : $defaultPeriodTo;
        if ($periodFrom > $periodTo) [$periodFrom, $periodTo] = [$periodTo, $periodFrom];
        $allowedPeriods = ['today', 'yesterday', 'last_7_days', 'last_30_days', 'month', 'last_month', 'year', 'last_year', 'custom'];
        $period = in_array($request->query('period'), $allowedPeriods, true)
            ? $request->query('period')
            : (($periodFrom === $defaultPeriodFrom && $periodTo === $defaultPeriodTo) ? 'month' : 'custom');
        $perPage = in_array($request->integer('limit'), [10, 25, 50, 100], true) ? $request->integer('limit') : 10;
        $sort = in_array($request->string('sort')->toString(), ['type', 'amount', 'status', 'created_at', 'submission_date'], true) ? $request->string('sort')->toString() : 'submission_date';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';
        $visibleClaims = Claim::query()
            ->when($summaryView && ! $request->user()->hasRole('super_admin'), fn ($query) => $query->whereIn('company_id', $request->user()->companies()->pluck('companies.id')))
            ->when($summaryView, fn ($query) => $query->where('status', '!=', 'draft'))
            ->when($summaryView, fn ($query) => $query->where('type', $type))
            ->when(! $summaryView, fn ($query) => $query->where(function ($ownerQuery) use ($request): void {
                $userId = $request->user()->getKey();
                $ownerQuery->where('requester_user_id', $userId)
                    ->orWhereHas('employee', fn ($employeeQuery) => $employeeQuery->where('user_id', $userId))
                    ->orWhere(fn ($draftQuery) => $draftQuery->where('status', 'draft')->where('created_by', $userId));
            }));
        $categoryOptions = ClaimExpenseItem::query()
            ->whereHas('claim', fn ($query) => $query->whereIn('id', (clone $visibleClaims)->select('id')))
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->all();
        $selectedCategories = is_array($request->query('categories'))
            ? array_values(array_unique(array_filter($request->query('categories'), fn ($value) => is_string($value) && in_array($value, $categoryOptions, true))))
            : [];
        $summaryCompanies = $summaryView ? Company::query()->operationalFor($request->user())->orderBy('name')->get(['id', 'name', 'code']) : collect();
        $allowedSummaryCompanyIds = $summaryCompanies->pluck('id')->map(fn ($id) => (string) $id)->all();
        $selectedCompanyIds = is_array($request->query('companies'))
            ? array_values(array_unique(array_map('intval', array_filter($request->query('companies'), fn ($id) => (is_string($id) || is_int($id)) && in_array((string) $id, $allowedSummaryCompanyIds, true)))))
            : [];
        $summaryFilterInput = $summaryView ? $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'min_amount' => ['nullable', 'numeric', 'min:0'],
            'max_amount' => ['nullable', 'numeric', 'min:0'],
            'decision_by_me' => ['nullable', 'in:approved,rejected'],
        ]) : [];
        $decisionByMe = $summaryFilterInput['decision_by_me'] ?? '';
        $listFilterInput = $summaryView ? [] : $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $searchKeyword = trim((string) (($summaryFilterInput['q'] ?? null) ?? ($listFilterInput['q'] ?? '')));
        $minimumAmount = isset($summaryFilterInput['min_amount']) ? (float) $summaryFilterInput['min_amount'] : null;
        $maximumAmount = isset($summaryFilterInput['max_amount']) ? (float) $summaryFilterInput['max_amount'] : null;
        if ($minimumAmount !== null && $maximumAmount !== null && $minimumAmount > $maximumAmount) {
            [$minimumAmount, $maximumAmount] = [$maximumAmount, $minimumAmount];
        }
        $filteredClaims = (clone $visibleClaims)
            ->with(['expenseItems', 'approvalEvents' => fn ($events) => $events->where('action', 'reject')])
            ->whereRaw('DATE(COALESCE(revision_submitted_at, submitted_at, created_at)) >= ?', [$periodFrom])
            ->whereRaw('DATE(COALESCE(revision_submitted_at, submitted_at, created_at)) <= ?', [$periodTo])
            ->when($selectedTypes !== [], fn ($q) => $q->whereIn('type', $selectedTypes))
            ->when($selectedStatuses !== [], fn ($q) => $q->whereIn('status', $selectedStatuses))
            ->when($decisionByMe !== '', fn ($q) => $q->whereHas('approvalEvents', fn ($events) => $events->where('actor_id', $request->user()->getKey())->where('action', $decisionByMe === 'approved' ? 'approve' : 'reject')))
            ->when($selectedPaymentStatuses !== [], function ($q) use ($selectedPaymentStatuses): void {
                $paymentStates = array_values(array_intersect($selectedPaymentStatuses, ['pending_payment', 'paid']));
                $q->where('type', 'reimbursement')->where(function ($paymentQuery) use ($selectedPaymentStatuses, $paymentStates): void {
                    if (in_array('not_started', $selectedPaymentStatuses, true)) $paymentQuery->whereNull('payment_status');
                    if ($paymentStates !== []) {
                        if (in_array('not_started', $selectedPaymentStatuses, true)) $paymentQuery->orWhereIn('payment_status', $paymentStates);
                        else $paymentQuery->whereIn('payment_status', $paymentStates);
                    }
                });
            })
            ->when($selectedCompanyIds !== [], fn ($q) => $q->whereIn('company_id', $selectedCompanyIds))
            ->when($selectedCategories !== [], fn ($q) => $q->whereHas('expenseItems', fn ($detail) => $detail->whereIn('category', $selectedCategories)))
            ->when($searchKeyword !== '', function ($query) use ($searchKeyword, $statusOptions, $paymentStatusOptions, $summaryView): void {
                $pattern = '%'.$searchKeyword.'%';
                if (! $summaryView) {
                    $query->where(function ($search) use ($pattern): void {
                        $search->whereHas('employee', fn ($employee) => $employee->where('full_name', 'ilike', $pattern))
                            ->orWhere('request_number', 'ilike', $pattern);
                    });
                    return;
                }
                $matchingStatuses = collect($statusOptions)->filter(fn ($label) => mb_stripos($label, $searchKeyword) !== false)->keys()->all();
                $matchingPaymentStatuses = collect($paymentStatusOptions)->filter(fn ($label) => mb_stripos($label, $searchKeyword) !== false)->keys()->reject(fn ($key) => $key === 'not_started')->values()->all();
                $query->where(function ($search) use ($pattern, $matchingStatuses, $matchingPaymentStatuses): void {
                    $search->whereHas('employee', fn ($employee) => $employee->where('full_name', 'ilike', $pattern))
                        ->orWhere('request_number', 'ilike', $pattern)
                        ->orWhere('status', 'ilike', $pattern)
                        ->orWhereHas('expenseItems', fn ($detail) => $detail->where('category', 'ilike', $pattern));
                    if ($matchingStatuses !== []) $search->orWhereIn('status', $matchingStatuses);
                    if ($matchingPaymentStatuses !== []) $search->orWhereIn('payment_status', $matchingPaymentStatuses);
                });
            })
            ->when($minimumAmount !== null, fn ($q) => $q->where('amount', '>=', $minimumAmount))
            ->when($maximumAmount !== null, fn ($q) => $q->where('amount', '<=', $maximumAmount));
        $claimListMetrics = null;
        if (! $summaryView && $activeTabType === 'reimbursement') {
            $statusCounts = (clone $filteredClaims)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');
            $approvedStatuses = ['approved'];
            $inProgressStatuses = ['submitted', 'pending_manager', 'pending_finance', 'pending_final', 'needs_revision'];
            $amountsForStatuses = fn (array $statuses) => (clone $filteredClaims)
                ->whereIn('status', $statuses)
                ->selectRaw('currency, SUM(amount) as total')
                ->groupBy('currency')
                ->orderBy('currency')
                ->get();
            $claimListMetrics = [
                'total' => (int) $statusCounts->sum(),
                'total_amounts' => (clone $filteredClaims)->selectRaw('currency, SUM(amount) as total')->groupBy('currency')->orderBy('currency')->get(),
                'approved' => (int) $statusCounts->only($approvedStatuses)->sum(),
                'approved_amounts' => $amountsForStatuses($approvedStatuses),
                'in_progress' => (int) $statusCounts->only($inProgressStatuses)->sum(),
                'in_progress_amounts' => $amountsForStatuses($inProgressStatuses),
                'rejected' => (int) ($statusCounts['rejected'] ?? 0),
                'rejected_amounts' => $amountsForStatuses(['rejected']),
                'draft' => (int) ($statusCounts['draft'] ?? 0),
                'pending_payment' => (clone $filteredClaims)->where('payment_status', 'pending_payment')->count(),
                'pending_payment_amounts' => (clone $filteredClaims)->where('payment_status', 'pending_payment')->selectRaw('currency, SUM(amount) as total')->groupBy('currency')->orderBy('currency')->get(),
                'paid' => (clone $filteredClaims)->where('payment_status', 'paid')->count(),
                'paid_amounts' => (clone $filteredClaims)->where('payment_status', 'paid')->selectRaw('currency, SUM(paid_amount) as total')->groupBy('currency')->orderBy('currency')->get(),
            ];
        }
        $summaryMetrics = null;
        if ($summaryView) {
            $inProgressStatuses = ['submitted', 'pending_manager', 'pending_finance', 'pending_final', 'needs_revision'];
            $completedStatuses = [$type === 'reimbursement' ? 'approved' : 'completed'];
            $amountsForStatuses = fn (array $statuses) => (clone $filteredClaims)
                ->whereIn('status', $statuses)
                ->selectRaw('currency, SUM(amount) as total')
                ->groupBy('currency')
                ->orderBy('currency')
                ->get();
            $summaryMetrics = [
                'count' => (clone $filteredClaims)->count(),
                'total_amounts' => (clone $filteredClaims)->selectRaw('currency, SUM(amount) as total')->groupBy('currency')->orderBy('currency')->get(),
                'in_progress' => (clone $filteredClaims)->whereIn('status', $inProgressStatuses)->count(),
                'in_progress_amounts' => $amountsForStatuses($inProgressStatuses),
                'completed' => (clone $filteredClaims)->whereIn('status', $completedStatuses)->count(),
                'completed_amounts' => $amountsForStatuses($completedStatuses),
                'rejected' => (clone $filteredClaims)->where('status', 'rejected')->count(),
                'rejected_amounts' => $amountsForStatuses(['rejected']),
            ];
            if ($type === 'reimbursement') {
                $summaryMetrics['pending_payment'] = (clone $filteredClaims)->where('payment_status', 'pending_payment')->count();
                $summaryMetrics['pending_payment_amounts'] = (clone $filteredClaims)
                    ->where('payment_status', 'pending_payment')
                    ->selectRaw('currency, SUM(amount) as total')
                    ->groupBy('currency')
                    ->orderBy('currency')
                    ->get();
                $summaryMetrics['paid'] = (clone $filteredClaims)->where('payment_status', 'paid')->count();
                $summaryMetrics['paid_amounts'] = (clone $filteredClaims)
                    ->where('payment_status', 'paid')
                    ->selectRaw('currency, SUM(paid_amount) as total')
                    ->groupBy('currency')
                    ->orderBy('currency')
                    ->get();
            }
        }
        $itemsQuery = $filteredClaims
            ->with(['employee.company', 'employee.paymentAccounts' => fn ($accounts) => $accounts->where('account_type', 'reimbursement')->where('is_current', true), 'project']);
        if ($sort === 'submission_date') {
            $itemsQuery->orderByRaw("COALESCE(revision_submitted_at, submitted_at, created_at) {$direction}");
        } else {
            $itemsQuery->orderBy($sort, $direction);
        }
        $items = $itemsQuery
            ->paginate($perPage)
            ->appends(['from' => $periodFrom, 'to' => $periodTo, 'limit' => $perPage, 'sort' => $sort, 'direction' => $direction])
            ->withQueryString();
        $viewData = compact('items', 'activeTabType', 'selectedStatuses', 'statusOptions', 'selectedPaymentStatuses', 'paymentStatusOptions', 'selectedTypes', 'typeOptions', 'selectedCategories', 'categoryOptions', 'period', 'periodFrom', 'periodTo', 'defaultPeriodFrom', 'defaultPeriodTo', 'perPage', 'sort', 'direction', 'summaryView', 'summaryMetrics', 'claimListMetrics', 'summaryCompanies', 'selectedCompanyIds', 'searchKeyword', 'minimumAmount', 'maximumAmount', 'decisionByMe');
        if ($request->boolean('partial')) {
            $payload = ['html' => view($summaryView ? 'modules.partials.hris-claim-summary-list' : 'modules.partials.hris-claims-table', $viewData)->render()];
            if ($summaryView) {
                $payload['summary_kpi_html'] = view('modules.partials.hris-claim-summary-kpis', $viewData)->render();
            }
            if ($claimListMetrics !== null) {
                $payload['kpi_html'] = view('modules.partials.hris-claims-list-kpis-v2', compact('claimListMetrics'))->render();
            }
            return response()->json($payload);
        }
        return view('modules.hris-claims-enhanced', $viewData);
    }
    public function claimCreate(Request $request): View
    {
        Gate::authorize('create', Claim::class);
        $type = $request->query('type', 'reimbursement');
        abort_unless(in_array($type, ['reimbursement', 'cash_advance'], true), 404);
        $employee = Employee::query()->visibleTo($request->user())->where('user_id', $request->user()->getKey())->where('status', 'active')->with(['company', 'manager', 'organizationUnit'])->firstOrFail();
        if ($type === 'cash_advance') return view('modules.hris-cash-advance-coming-soon');
        $requestNumber = 'Nomor dibuat saat dikirim';
        $financeApprovers = HrisWorkflowApprover::query()->with('user')->forWorkflow((int) $employee->company_id, 'claim', 'finance')->get();
        $finalApprovers = HrisWorkflowApprover::query()->with('user')->forWorkflow((int) $employee->company_id, 'claim', 'final')->get();
        $expenseCategories = HrisExpenseCategory::query()->active()->orderBy('sort_order')->orderBy('name')->get();
        $projects = app(OvertimeProjectService::class)->available($employee, $request->user(), ignoreCompanyScope: true)->with('clients')->orderBy('name')->get();
        $opportunities = app(OvertimeWorkReferenceService::class)->availableOpportunities($employee, $request->user(), ignoreCompanyScope: true)->with(['account', 'contact'])->latest()->get();
        $referenceDetails = $this->claimReferenceDetails($projects, $opportunities);
        return view('modules.hris-claim-form-layout', compact('employee', 'financeApprovers', 'finalApprovers', 'projects', 'opportunities', 'referenceDetails', 'expenseCategories') + ['employees' => collect([$employee]), 'selectedType' => 'reimbursement', 'requestNumber' => $requestNumber, 'isDraft' => false, 'claimData' => [], 'draftItems' => [], 'claimAction' => route('workspace.hris.claims.store')]);
    }

    public function claimStore(ClaimRequestForm $request, ClaimService $service): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Claim::class);
        $employee = Employee::query()->visibleTo($request->user())->where('user_id', $request->user()->getKey())->where('status', 'active')->firstOrFail();
        $data = $request->validated();
        if ($request->input('action') === 'draft') {
            $claim = $service->saveDraft($employee, $data, (int) $request->user()->getKey());
            $message = 'Draft pengajuan reimbursement berhasil disimpan.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'redirect_url' => route('workspace.hris.claims.edit', $claim)]);
            }
            return redirect()->route('workspace.hris.claims.edit', $claim)->with('status', $message);
        }
        $data['request_number'] = $request->session()->pull('hris.request_number.claim', null);
        $service->submit($employee, $data, $request->user()->id);
        $message = $this->claimSubmissionMessage((string) ($data['type'] ?? 'reimbursement'));
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect_url' => route('workspace.hris.claims')]);
        }
        return redirect()->route('workspace.hris.claims')->with('status', $message);
    }

    public function claimEdit(Request $request, Claim $claim): View
    {
        Gate::authorize('update', $claim);
        $claim->load(['employee.company', 'employee.manager', 'employee.organizationUnit', 'expenseItems.attachments']);
        $employee = $claim->employee;
        $financeApprovers = HrisWorkflowApprover::query()->with('user')->forWorkflow((int) $employee->company_id, 'claim', 'finance')->get();
        $finalApprovers = HrisWorkflowApprover::query()->with('user')->forWorkflow((int) $employee->company_id, 'claim', 'final')->get();
        $expenseCategories = HrisExpenseCategory::query()->where(fn ($query) => $query->active()->orWhereIn('id', $claim->expenseItems->pluck('expense_category_id')->filter()))->orderBy('sort_order')->orderBy('name')->get();
        $projects = app(OvertimeProjectService::class)->available($employee, $request->user(), ignoreCompanyScope: true)->with('clients')->orderBy('name')->get();
        $opportunities = app(OvertimeWorkReferenceService::class)->availableOpportunities($employee, $request->user(), ignoreCompanyScope: true)->with(['account', 'contact'])->latest()->get();
        $referenceDetails = $this->claimReferenceDetails($projects, $opportunities);
        $storedPurpose = trim((string) ($claim->purpose ?? ''));
        $firstExpenseDescription = trim((string) ($claim->expenseItems->first()?->description ?? ''));
        $purpose = $storedPurpose !== '' && $storedPurpose === $firstExpenseDescription ? null : $claim->purpose;
        $claimData = ['expense_scope' => $claim->expense_scope, 'work_reference_type' => $claim->work_reference_type, 'opportunity_id' => $claim->opportunity_id, 'department' => $claim->department, 'project_id' => $claim->project_id, 'po_number' => $claim->po_number, 'purpose' => $purpose, 'type' => $claim->type];
        $draftItems = $claim->expenseItems->map(fn ($item): array => ['id' => $item->getKey(), 'receipt_date' => $item->receipt_date?->format('Y-m-d'), 'activity_date' => $item->activity_date?->format('Y-m-d'), 'expense_category_id' => $item->expense_category_id, 'category' => $item->category, 'description' => $item->description, 'currency' => $item->currency, 'amount' => $item->amount, 'attachment_reference' => $item->attachment_reference, 'attachment_object_key' => $item->attachments->first()?->object_key ?? $item->attachment_object_key, 'attachments' => $item->attachments->map(fn ($attachment): array => ['id' => $attachment->getKey(), 'object_key' => $attachment->object_key, 'thumbnail_object_key' => $attachment->thumbnail_object_key, 'original_name' => $attachment->original_name, 'mime_type' => $attachment->mime_type])->all()])->values()->all();
        $isRevision = $claim->status === 'needs_revision';
        return view('modules.hris-claim-form-layout', compact('claim', 'employee', 'financeApprovers', 'finalApprovers', 'projects', 'opportunities', 'referenceDetails', 'expenseCategories', 'isRevision') + ['employees' => collect([$employee]), 'selectedType' => $claim->type, 'requestNumber' => $claim->request_number, 'isDraft' => true, 'claimData' => $claimData, 'draftItems' => $draftItems, 'claimAction' => route('workspace.hris.claims.update', $claim)]);
    }

    public function claimShow(Request $request, Claim $claim, AuditLogger $audit): View
    {
        Gate::authorize($request->routeIs('workspace.hris.claims.summary.show') ? 'viewFromSummary' : 'view', $claim);
        $audit->record('hris.claim.viewed', $claim, (int) $claim->company_id, ['view' => 'detail']);
        $claim->load(['employee.company', 'project.clients', 'opportunity.account', 'opportunity.contact', 'expenseItems.attachments']);
        $canViewPaymentDetails = $request->routeIs('workspace.hris.claims.summary.show')
            && $claim->type === 'reimbursement'
            && $claim->payment_status === 'paid'
            && ($request->user()->hasRole('super_admin') || $request->user()->can('process_hris_payment'));
        $canViewAuditTrail = Gate::allows('viewAuditTrail', $claim);
        $statusTimeline = collect();
        if ($claim->status !== 'draft') {
            $statusTimeline->push(['label' => 'Pengajuan dikirim', 'state' => 'done', 'at' => $claim->submitted_at ?: $claim->created_at]);
            $managerState = $claim->status === 'needs_revision' && $claim->revision_requested_role === 'manager'
                ? 'revision'
                : ($claim->manager_approved_at || in_array($claim->status, ['pending_finance', 'pending_final', 'approved', 'completed', 'awaiting_accountability'], true) ? 'done' : ($claim->status === 'pending_manager' ? 'current' : 'upcoming'));
            $statusTimeline->push(['label' => 'Pemeriksaan Atasan', 'state' => $managerState, 'at' => $claim->manager_approved_at ?: ($managerState === 'revision' ? $claim->revision_requested_at : null)]);
            $financeState = $claim->status === 'needs_revision' && $claim->revision_requested_role === 'finance'
                ? 'revision'
                : ($claim->finance_approved_at || in_array($claim->status, ['pending_final', 'approved', 'completed', 'awaiting_accountability'], true) ? 'done' : ($claim->status === 'pending_finance' ? 'current' : 'upcoming'));
            $statusTimeline->push(['label' => 'Pemeriksaan Finance', 'state' => $financeState, 'at' => $claim->finance_approved_at ?: ($financeState === 'revision' ? $claim->revision_requested_at : null)]);
            if ($claim->status === 'pending_final' || $claim->final_approved_at || ($claim->status === 'needs_revision' && $claim->revision_requested_role === 'final')) {
                $finalState = $claim->status === 'needs_revision' && $claim->revision_requested_role === 'final' ? 'revision' : ($claim->final_approved_at ? 'done' : 'current');
                $statusTimeline->push(['label' => 'Persetujuan akhir', 'state' => $finalState, 'at' => $claim->final_approved_at ?: ($finalState === 'revision' ? $claim->revision_requested_at : null)]);
            }
            if ($claim->status === 'rejected') {
                $statusTimeline->push(['label' => 'Pengajuan ditolak', 'state' => 'rejected', 'at' => $claim->updated_at]);
            }
        }
        $timelineEntries = collect();
        if ($claim->status !== 'draft' && filled($claim->request_number)) {
            $timelineEntries->push([
                'kind' => 'event', 'action' => 'submitted', 'step' => 'requester',
                'actor' => $claim->employee?->full_name ?? 'Pemohon',
                'at' => $claim->submitted_at ?: $claim->created_at, 'comment' => null,
            ]);
        }
        $claim->load($canViewAuditTrail ? 'approvalEvents.actor' : 'approvalEvents');
        foreach ($claim->approvalEvents as $event) {
            $timelineEntries->push([
                'kind' => 'event', 'action' => $event->action, 'step' => $event->step,
                'actor' => $canViewAuditTrail ? ($event->actor?->name ?? 'Pengguna') : null,
                'at' => $event->created_at, 'comment' => $canViewAuditTrail ? $event->comment : null,
            ]);
        }
        if ($canViewAuditTrail) {
            $snapshots = DB::connection('hris')->table('claim_revision_snapshots')->where('claim_id', $claim->getKey())->get();
            foreach ($snapshots as $snapshot) {
                $timelineEntries->push([
                    'kind' => 'snapshot', 'revision_number' => $snapshot->revision_number,
                    'revision_type' => $snapshot->revision_type, 'requested_role' => $snapshot->requested_role,
                    'reason' => $snapshot->revision_reason, 'item_count' => count(json_decode($snapshot->expense_items_snapshot, true) ?: []),
                    'at' => \Illuminate\Support\Carbon::parse($snapshot->created_at),
                ]);
            }
            $timelineEntries = $timelineEntries->sortBy('at')->values();
        }

        $backUrl = request()->routeIs('workspace.hris.claims.summary.show')
            ? route('workspace.hris.claims', array_merge($request->query(), ['view' => 'summary', 'type' => $claim->type]))
            : route('workspace.hris.claims');

        return view('modules.hris-claim-detail', compact('claim', 'statusTimeline', 'timelineEntries', 'canViewAuditTrail', 'canViewPaymentDetails', 'backUrl'));
    }

    public function claimPrint(Request $request, Claim $claim, AuditLogger $audit): View
    {
        Gate::authorize('print', $claim);
        abort_unless(
            $claim->type === 'reimbursement'
                && $claim->finance_approved_at !== null
                && $claim->status === 'approved',
            404,
        );
        $audit->record('hris.claim.printed', $claim, (int) $claim->company_id, ['document_count' => $claim->expenseItems()->count()]);

        $claim->load(['employee.company', 'project.clients', 'opportunity.account', 'opportunity.contact', 'expenseItems.attachments', 'managerApprover', 'financeApprover', 'finalApprover']);
        $printedBy = (string) ($request->user()->name ?? 'Pengguna Workspace');
        $printedAt = now(config('app.timezone'));
        $canViewPaymentDetails = $claim->payment_status === 'paid'
            && ($request->user()->hasRole('super_admin') || $request->user()->can('process_hris_payment'));
        $paymentProof = null;
        $attachmentDisk = Storage::disk((string) config('hris.claim_attachment_disk', 's3'));
        $printAttachments = $claim->expenseItems
            ->flatMap(function (ClaimExpenseItem $item) use ($claim, $attachmentDisk): array {
                $attachments = $item->attachments;
                return $attachments->map(function ($attachment) use ($item, $claim, $attachmentDisk): array {
                try {
                    $mimeType = $attachment->mime_type ?: ($attachmentDisk->mimeType((string) $attachment->object_key) ?: 'application/octet-stream');
                } catch (\Throwable) {
                    $mimeType = 'application/octet-stream';
                }

                return [
                    'item' => $item,
                    'attachment' => $attachment,
                    'mime_type' => $mimeType,
                    'url' => $attachment->id
                        ? route('workspace.hris.claims.expense-items.attachments.show', ['claim' => $claim, 'item' => $item, 'attachment' => $attachment, 'preview' => 1])
                        : route('workspace.hris.claims.expense-items.attachment', ['claim' => $claim, 'item' => $item, 'preview' => 1]),
                ];
                })->all();
            })
            ->values();

        if ($canViewPaymentDetails && filled($claim->payment_proof_object_key)) {
            $paymentProofKey = (string) $claim->payment_proof_object_key;
            try {
                $paymentProofMimeType = $attachmentDisk->mimeType($paymentProofKey) ?: 'application/octet-stream';
                if ($attachmentDisk->exists($paymentProofKey) && in_array($paymentProofMimeType, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
                    $paymentProof = [
                        'mime_type' => $paymentProofMimeType,
                        'url' => route('workspace.hris.claims.payment-proof', ['claim' => $claim, 'preview' => 1]),
                    ];
                }
            } catch (\Throwable) {
                $paymentProof = null;
            }
        }

        $attachmentPages = [];
        foreach ($printAttachments as $attachment) {
            $pageType = str_starts_with($attachment['mime_type'], 'image/') ? 'images' : ($attachment['mime_type'] === 'application/pdf' ? 'pdf' : 'unsupported');
            $lastPageIndex = array_key_last($attachmentPages);

            if ($pageType === 'images' && $lastPageIndex !== null && $attachmentPages[$lastPageIndex]['type'] === 'images') {
                $attachmentPages[$lastPageIndex]['attachments'][] = $attachment;
                continue;
            }

            $attachmentPages[] = ['type' => $pageType, 'attachments' => [$attachment]];
        }

        return view('modules.hris-claim-print', compact('claim', 'printAttachments', 'attachmentPages', 'canViewPaymentDetails', 'paymentProof', 'printedBy', 'printedAt'));
    }

    public function claimUpdate(ClaimRequestForm $request, Claim $claim, ClaimService $service): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $claim);
        $employee = $claim->employee()->where('user_id', $request->user()->getKey())->where('status', 'active')->firstOrFail();
        $data = $request->validated();
        if ($claim->status === 'needs_revision') {
            if ($request->input('action') === 'draft') {
                $service->saveRevisionDraft($claim, $employee, $data, (int) $request->user()->getKey());
                $message = 'Perubahan revisi berhasil disimpan. Anda dapat melanjutkan dan mengirimnya nanti.';
                if ($request->expectsJson()) {
                    return response()->json(['message' => $message, 'redirect_url' => route('workspace.hris.claims.edit', $claim)]);
                }
                return redirect()->route('workspace.hris.claims.edit', $claim)->with('status', $message);
            }
            abort_unless($request->input('action') === 'submit', 422, 'Aksi revisi tidak valid.');
            $service->resubmit($claim, $employee, $data, (int) $request->user()->getKey());
            $message = $this->claimSubmissionMessage((string) $claim->type, true);
            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'redirect_url' => route('workspace.hris.claims')]);
            }
            return redirect()->route('workspace.hris.claims')->with('status', $message);
        }
        if ($request->input('action') === 'draft') {
            $updatedClaim = $service->updateDraft($claim, $employee, $data, (int) $request->user()->getKey());
            $message = 'Draft berhasil diperbarui.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'redirect_url' => route('workspace.hris.claims.edit', $updatedClaim)]);
            }
            return redirect()->route('workspace.hris.claims.edit', $updatedClaim)->with('status', $message);
        }

        $service->submitDraft($claim, $employee, $data, (int) $request->user()->getKey());
        $message = $this->claimSubmissionMessage((string) ($data['type'] ?? $claim->type));
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect_url' => route('workspace.hris.claims')]);
        }
        return redirect()->route('workspace.hris.claims')->with('status', $message);
    }

    public function claimDestroy(Request $request, Claim $claim): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $claim);
        abort_unless($claim->status === 'draft', 404);
        $claim->delete();
        $message = 'Draft pengajuan reimbursement berhasil dihapus.';
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect_url' => route('workspace.hris.claims')]);
        }

        return redirect()->route('workspace.hris.claims')->with('status', $message);
    }

    public function claimExpenseAttachment(Request $request, Claim $claim, ClaimExpenseItem $item, AuditLogger $audit): StreamedResponse
    {
        abort_unless((string) $item->claim_id === (string) $claim->getKey(), 404);
        $user = $request->user();
        $isOwner = (int) $claim->created_by === (int) $user->getKey() || (int) $claim->employee?->user_id === (int) $user->getKey();
        $isCompanyViewer = $user->can('view_any_claim') && $user->companies()->whereKey($claim->company_id)->exists();
        $isManager = $claim->status === 'pending_manager' && (int) $claim->employee?->manager?->user_id === (int) $user->getKey();
        $isFinanceApprover = $claim->status === 'pending_finance' && in_array((int) $user->getKey(), HrisWorkflowApprover::approverIds((int) $claim->company_id, 'claim', 'finance'), true);
        $isFinalApprover = $claim->status === 'pending_final' && in_array((int) $user->getKey(), HrisWorkflowApprover::approverIds((int) $claim->company_id, 'claim', 'final'), true);
        $isHistoricalParticipant = $request->boolean('history') && $this->hasApprovalHistoryAccess($request, 'claim', $claim->getKey(), (int) $claim->company_id);
        $isAuthorizedPrintPreview = $request->boolean('preview')
            && $claim->type === 'reimbursement'
            && $claim->finance_approved_at !== null
            && $claim->status === 'approved'
            && $user->can('print', $claim);
        abort_unless($user->hasRole('super_admin') || $isOwner || $isCompanyViewer || $isManager || $isFinanceApprover || $isFinalApprover || $isHistoricalParticipant || $isAuthorizedPrintPreview, 403);

        $objectKey = (string) $item->attachment_object_key;
        $disk = Storage::disk((string) config('hris.claim_attachment_disk', 's3'));
        abort_unless($objectKey !== '' && $disk->exists($objectKey), 404);
        $stream = $disk->readStream($objectKey);
        abort_unless(is_resource($stream), 404);

        $mimeType = $disk->mimeType($objectKey) ?: 'application/octet-stream';
        $disposition = $request->boolean('preview') ? 'inline' : 'attachment';
        $audit->record($request->boolean('preview') ? 'hris.claim_attachment.previewed' : 'hris.claim_attachment.downloaded', $claim, (int) $claim->company_id, [
            'expense_item_id' => $item->getKey(),
            'preview' => $request->boolean('preview'),
        ]);

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $disposition.'; filename="bukti-nota-'.$item->line_number.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function claimExpenseAttachmentFile(Request $request, Claim $claim, ClaimExpenseItem $item, ClaimExpenseAttachment $attachment, AuditLogger $audit): StreamedResponse
    {
        abort_unless((string) $item->claim_id === (string) $claim->getKey() && (string) $attachment->claim_expense_item_id === (string) $item->getKey() && $attachment->is_active, 404);
        $user = $request->user();
        $isOwner = (int) $claim->created_by === (int) $user->getKey() || (int) $claim->employee?->user_id === (int) $user->getKey();
        $isCompanyViewer = $user->can('view_any_claim') && $user->companies()->whereKey($claim->company_id)->exists();
        $isManager = $claim->status === 'pending_manager' && (int) $claim->employee?->manager?->user_id === (int) $user->getKey();
        $isFinanceApprover = $claim->status === 'pending_finance' && in_array((int) $user->getKey(), HrisWorkflowApprover::approverIds((int) $claim->company_id, 'claim', 'finance'), true);
        $isFinalApprover = $claim->status === 'pending_final' && in_array((int) $user->getKey(), HrisWorkflowApprover::approverIds((int) $claim->company_id, 'claim', 'final'), true);
        $isHistoricalParticipant = $request->boolean('history') && $this->hasApprovalHistoryAccess($request, 'claim', $claim->getKey(), (int) $claim->company_id);
        $isAuthorizedPrintPreview = $request->boolean('preview') && $claim->type === 'reimbursement' && $claim->finance_approved_at !== null && $claim->status === 'approved' && $user->can('print', $claim);
        abort_unless($user->hasRole('super_admin') || $isOwner || $isCompanyViewer || $isManager || $isFinanceApprover || $isFinalApprover || $isHistoricalParticipant || $isAuthorizedPrintPreview, 403);

        $disk = Storage::disk((string) config('hris.claim_attachment_disk', 's3'));
        $thumbnail = $request->boolean('thumbnail');
        $objectKey = $thumbnail ? (string) $attachment->thumbnail_object_key : (string) $attachment->object_key;
        if ($thumbnail && ($objectKey === '' || ! $disk->exists($objectKey))) {
            return response()->stream(static fn () => null, 204, ['Cache-Control' => 'private, no-store']);
        }
        abort_unless($objectKey !== '' && $disk->exists($objectKey), 404);
        $stream = $disk->readStream($objectKey);
        abort_unless(is_resource($stream), 404);
        $mimeType = $thumbnail ? 'image/jpeg' : ($attachment->mime_type ?: ($disk->mimeType($objectKey) ?: 'application/octet-stream'));
        $originalName = (string) ($attachment->original_name ?: 'lampiran-'.$item->line_number);
        $originalName = preg_replace('/^bukti-nota(?=$|[-_.])/i', 'lampiran', $originalName) ?: 'lampiran';
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName) ?: 'lampiran';
        $audit->record($request->boolean('preview') ? 'hris.claim_attachment.previewed' : 'hris.claim_attachment.downloaded', $claim, (int) $claim->company_id, [
            'expense_item_id' => $item->getKey(),
            'attachment_id' => $attachment->getKey(),
            'thumbnail' => $thumbnail,
            'preview' => $request->boolean('preview'),
        ]);

        return response()->stream(function () use ($stream): void { fpassthru($stream); fclose($stream); }, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => ($request->boolean('preview') ? 'inline' : 'attachment').'; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function storeClaimExpenseAttachmentThumbnail(Request $request, Claim $claim, ClaimExpenseItem $item, ClaimExpenseAttachment $attachment): JsonResponse
    {
        abort_unless((string) $item->claim_id === (string) $claim->getKey() && (string) $attachment->claim_expense_item_id === (string) $item->getKey() && $attachment->is_active, 404);
        $user = $request->user();
        $isOwner = (int) $claim->created_by === (int) $user->getKey() || (int) $claim->employee?->user_id === (int) $user->getKey();
        $isCompanyViewer = $user->can('view_any_claim') && $user->companies()->whereKey($claim->company_id)->exists();
        $isManager = $claim->status === 'pending_manager' && (int) $claim->employee?->manager?->user_id === (int) $user->getKey();
        $isFinanceApprover = $claim->status === 'pending_finance' && in_array((int) $user->getKey(), HrisWorkflowApprover::approverIds((int) $claim->company_id, 'claim', 'finance'), true);
        $isFinalApprover = $claim->status === 'pending_final' && in_array((int) $user->getKey(), HrisWorkflowApprover::approverIds((int) $claim->company_id, 'claim', 'final'), true);
        $isHistoricalParticipant = $request->boolean('history') && $this->hasApprovalHistoryAccess($request, 'claim', $claim->getKey(), (int) $claim->company_id);
        $isAuthorizedPrintPreview = $request->boolean('preview') && $claim->type === 'reimbursement' && $claim->finance_approved_at !== null && $claim->status === 'approved' && $user->can('print', $claim);
        abort_unless($user->hasRole('super_admin') || $isOwner || $isCompanyViewer || $isManager || $isFinanceApprover || $isFinalApprover || $isHistoricalParticipant || $isAuthorizedPrintPreview, 403);

        $validated = $request->validate(['thumbnail' => ['required', 'image', 'mimes:jpg,jpeg', 'max:512']]);
        $disk = Storage::disk((string) config('hris.claim_attachment_disk', 's3'));
        $mimeType = $attachment->mime_type ?: $disk->mimeType($attachment->object_key);
        abort_unless($mimeType === 'application/pdf', 415);
        $thumbnailKey = filled($attachment->thumbnail_object_key) ? $attachment->thumbnail_object_key : $attachment->object_key.'.preview.jpg';
        $stored = $disk->putFileAs(dirname($thumbnailKey), $validated['thumbnail'], basename($thumbnailKey), ['visibility' => 'private', 'ContentType' => 'image/jpeg']);
        abort_unless($stored, 500, 'Thumbnail PDF gagal disimpan.');
        if (blank($attachment->thumbnail_object_key)) $attachment->forceFill(['thumbnail_object_key' => $thumbnailKey])->save();

        return response()->json([
            'thumbnail_url' => route('workspace.hris.claims.expense-items.attachments.show', ['claim' => $claim, 'item' => $item, 'attachment' => $attachment, 'preview' => 1, 'thumbnail' => 1, 'history' => $request->boolean('history') ? 1 : null]),
        ]);
    }

    public function claimPaymentStore(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $this->authorizePayment($request);
        $claim = Claim::query()->findOrFail($id);
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->companies()->whereKey($claim->company_id)->exists(), 403);
        abort_unless($claim->type === 'reimbursement' && $claim->status === 'approved' && $claim->payment_status === 'pending_payment', 422, 'Pembayaran baru dapat dicatat setelah approval selesai.');
        $data = $request->validate([
            'payment_method' => ['required', 'in:transfer,cash,petty_cash'],
            'petty_cash_source' => ['nullable', 'string', 'max:150', 'required_if:payment_method,petty_cash'],
            'paid_amount' => ['required', 'numeric', 'min:0.01'],
            'amount_difference_confirmed' => ['nullable', 'boolean'],
            'paid_at' => ['required', 'date'],
            'payment_reference' => ['nullable', 'string', 'max:150'],
            'payment_proof_id' => ['nullable', 'string', 'max:255'],
            'payment_proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);
        if (round((float) $data['paid_amount'] * 100) !== round((float) $claim->amount * 100)) {
            abort_unless(($data['amount_difference_confirmed'] ?? false) === true || ($data['amount_difference_confirmed'] ?? null) === '1', 422, 'Konfirmasi diperlukan karena nominal pembayaran berbeda dari total pengajuan.');
        }
        $employee = $claim->employee()->firstOrFail();
        if ($data['payment_method'] === 'transfer') {
            $activeAccount = $employee->paymentAccounts()
                ->where('company_id', $claim->company_id)
                ->where('account_type', 'reimbursement')
                ->where('is_current', true)
                ->first();
            abort_unless($activeAccount, 422, 'Karyawan belum memiliki rekening reimbursement aktif. Lengkapi data rekening sebelum mencatat pembayaran transfer.');
            $data['paid_to'] = (string) $activeAccount->account_holder;
            $data['bank_name'] = (string) $activeAccount->bank_name;
            $data['bank_account'] = (string) $activeAccount->account_number;
            $data['petty_cash_source'] = null;
        } else {
            $data['paid_to'] = (string) $employee->full_name;
            $data['bank_name'] = null;
            $data['bank_account'] = null;
            if ($data['payment_method'] !== 'petty_cash') $data['petty_cash_source'] = null;
            else $data['petty_cash_source'] = trim((string) $data['petty_cash_source']);
        }
        $proofObjectKey = null;
        $proofFile = $request->file('payment_proof_file');
        if ($proofFile) {
            $extension = strtolower($proofFile->extension() ?: 'bin');
            $proofObjectKey = 'hris/claim-payment-proofs/'.$claim->getKey().'/'.(string) \Illuminate\Support\Str::uuid().'.'.$extension;
            $disk = Storage::disk((string) config('hris.claim_attachment_disk', 's3'));
            abort_unless($disk->putFileAs(dirname($proofObjectKey), $proofFile, basename($proofObjectKey), ['visibility' => 'private']), 500, 'Bukti pembayaran gagal disimpan.');
        }
        try {
            DB::connection('hris')->transaction(function () use ($claim, $data, $request, $proofObjectKey): void {
                $lockedClaim = Claim::query()->whereKey($claim->getKey())->lockForUpdate()->firstOrFail();
                abort_unless($lockedClaim->type === 'reimbursement' && $lockedClaim->status === 'approved' && $lockedClaim->payment_status === 'pending_payment', 422, 'Pembayaran klaim ini sudah dicatat atau belum dapat diproses.');
                unset($data['payment_proof_file']);
                $lockedClaim->update($data + ['payment_proof_object_key' => $proofObjectKey, 'paid_by' => $request->user()->getKey(), 'payment_status' => 'paid']);
                ApprovalEvent::create(['request_type' => 'claim', 'request_id' => $lockedClaim->getKey(), 'step' => 'payment', 'action' => 'paid', 'actor_id' => $request->user()->getKey(), 'comment' => null, 'created_at' => now('UTC')]);
            });
        } catch (\Throwable $exception) {
            if ($proofObjectKey) Storage::disk((string) config('hris.claim_attachment_disk', 's3'))->delete($proofObjectKey);
            throw $exception;
        }
        $claim->refresh();
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pembayaran reimbursement berhasil dicatat.',
                'payment_status' => $claim->payment_status,
                'payment_status_label' => $claim->payment_status_label,
                'paid_at' => $claim->paid_at?->format('d/m/Y'),
            ]);
        }
        return redirect()->route('workspace.hris.claims')->with('status', 'Pembayaran reimbursement berhasil dicatat.');
    }

    public function claimPaymentProof(Request $request, Claim $claim, AuditLogger $audit): StreamedResponse
    {
        $this->authorizePayment($request);
        abort_unless($claim->type === 'reimbursement' && $claim->payment_status === 'paid', 404);
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->companies()->whereKey($claim->company_id)->exists(), 403);

        $objectKey = (string) $claim->payment_proof_object_key;
        $disk = Storage::disk((string) config('hris.claim_attachment_disk', 's3'));
        abort_unless($objectKey !== '' && $disk->exists($objectKey), 404, 'File bukti pembayaran tidak ditemukan.');
        $stream = $disk->readStream($objectKey);
        abort_unless(is_resource($stream), 404, 'File bukti pembayaran tidak dapat dibaca.');

        $mimeType = $disk->mimeType($objectKey) ?: 'application/octet-stream';
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true), 415);
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';
        $audit->record($request->boolean('download') ? 'hris.claim_payment_proof.downloaded' : 'hris.claim_payment_proof.previewed', $claim, (int) $claim->company_id, ['preview' => ! $request->boolean('download')]);

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $disposition.'; filename="bukti-pembayaran-'.(string) $claim->getKey().'.'.strtolower(pathinfo($objectKey, PATHINFO_EXTENSION)).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function authorizePayment(Request $request): void
    {
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->can('process_hris_payment'), 403);
    }

    public function approve(Request $request, string $type, string $id, string $step): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->can('approve_hris_request'), 403);
        $model = match ($type) { 'leave' => LeaveRequest::findOrFail($id), 'overtime' => OvertimeRequest::findOrFail($id), 'claim' => Claim::findOrFail($id), default => abort(404) };
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->companies()->whereKey($model->company_id)->exists(), 403);
        $action = $request->input('action', 'approve');
        if ($step === 'manager') {
            $managerUserId = $model->employee?->manager?->user_id;
            abort_unless($request->user()->hasRole('super_admin') || (int) $managerUserId === (int) $request->user()->getKey(), 403);
        }
        try {
            $request->validate([
                'action' => ['required', 'in:approve,reject,request_revision'],
                'comment' => ['nullable', 'string', 'max:2000', 'required_if:action,request_revision,reject'],
                'revision_type' => ['nullable', 'in:substantive,administrative', 'required_if:action,request_revision'],
            ], [
                'comment.required_if' => $action === 'reject' ? 'Alasan penolakan wajib diisi.' : 'Catatan revisi wajib diisi.',
                'revision_type.required_if' => 'Jenis revisi wajib dipilih.',
            ]);
            $decidedRequest = app(HrisWorkflowService::class)->decide($model, $type, $step, $action, $request->user(), $request->input('comment'), $request->input('revision_type'));
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first() ?? 'Keputusan tidak dapat disimpan. Periksa kembali data dan tahap persetujuan.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'errors' => $exception->errors()], 422);
            }

            return redirect()->route('workspace.hris.approvals', $request->query())->with('error', $message);
        } catch (Throwable $exception) {
            report($exception);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Keputusan tidak berhasil disimpan karena terjadi kendala. Silakan coba lagi atau hubungi administrator.'], 500);
            }

            return redirect()->route('workspace.hris.approvals', $request->query())->with('error', 'Keputusan tidak berhasil disimpan karena terjadi kendala. Silakan coba lagi atau hubungi administrator.');
        }

        $message = $this->workflowDecisionMessage($decidedRequest, $type, $step, $action, $request->input('revision_type'));
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect_url' => route('workspace.hris.approvals', $request->query())]);
        }

        return redirect()->route('workspace.hris.approvals', $request->query())->with('status', $message);
    }

    private function workflowDecisionMessage(object $request, string $type, string $step, string $action, ?string $revisionType): string
    {
        $requestLabel = match ($type) {
            'leave' => $request->type === 'sick' ? 'Pengajuan sakit' : 'Pengajuan cuti',
            'overtime' => 'Pengajuan lembur',
            'claim' => $request->type === 'cash_advance' ? 'Pengajuan cash advance' : 'Pengajuan reimbursement',
            default => 'Pengajuan HRIS',
        };
        if (filled($request->request_number ?? null)) $requestLabel .= ' '.$request->request_number;

        $stepLabel = match ($step) {
            'manager' => 'Atasan',
            'hr' => 'HR',
            'finance' => 'Finance',
            'final' => 'Approver final',
            default => ucfirst($step),
        };

        if ($action === 'request_revision') {
            $revisionLabel = $revisionType === 'administrative' ? 'administrasi' : 'substansi';
            return "{$requestLabel} dikembalikan oleh {$stepLabel} untuk revisi {$revisionLabel}. Pengajuan menunggu perbaikan dari pemohon.";
        }

        if ($action === 'reject') {
            return "{$requestLabel} ditolak oleh {$stepLabel}.";
        }

        return match ($request->status) {
            'pending_hr' => "{$requestLabel} disetujui oleh {$stepLabel} dan diteruskan ke tahap persetujuan HR.",
            'pending_finance' => "{$requestLabel} disetujui oleh {$stepLabel} dan diteruskan ke tahap persetujuan Finance.",
            'pending_final' => "{$requestLabel} disetujui oleh {$stepLabel} dan diteruskan ke persetujuan akhir oleh Approver final.",
            'awaiting_accountability' => "{$requestLabel} disetujui oleh {$stepLabel} dan kini menunggu pertanggungjawaban.",
            'approved' => "{$requestLabel} disetujui oleh {$stepLabel} sebagai persetujuan akhir.",
            default => "{$requestLabel} disetujui oleh {$stepLabel}.",
        };
    }

    public function supportingDocument(Request $request, string $type, string $id, string $step, AuditLogger $audit): StreamedResponse
    {
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->can('view_hris_approvals'), 403);

        $model = match ($type) {
            'leave' => LeaveRequest::query()->with('employee')->findOrFail($id),
            'overtime' => OvertimeRequest::query()->with('employee')->findOrFail($id),
            'claim' => Claim::query()->with('employee')->findOrFail($id),
            default => abort(404),
        };
        abort_unless(filled($model->supporting_document_id), 404);
        if ($request->boolean('history')) {
            abort_unless($this->hasApprovalHistoryAccess($request, $type, $model->getKey(), (int) $model->company_id, $step), 403);
        } else {
            abort_unless($request->user()->hasRole('super_admin') || $request->user()->companies()->whereKey($model->company_id)->exists(), 403);
            if ($step === 'manager') {
                $managerUserId = $model->employee?->manager?->user_id;
                abort_unless($request->user()->hasRole('super_admin') || (int) $managerUserId === (int) $request->user()->getKey(), 403);
            } else {
                $workflowKey = in_array($type, ['leave', 'overtime'], true) ? 'leave_sick' : $type;
                abort_unless($request->user()->hasRole('super_admin') || in_array((int) $request->user()->getKey(), HrisWorkflowApprover::approverIds((int) $model->company_id, $workflowKey, $step), true), 403);
            }
        }

        $disk = Storage::disk(config('filesystems.default', 's3'));
        $objectKey = (string) $model->supporting_document_id;
        abort_unless($disk->exists($objectKey), 404);
        $stream = $disk->readStream($objectKey);
        abort_unless(is_resource($stream), 404);

        $audit->record('hris.supporting_document.accessed', $model, (int) $model->company_id, [
            'request_type' => $type,
            'approval_step' => $step,
            'preview' => $request->boolean('preview'),
        ]);

        $mimeType = $disk->mimeType($objectKey) ?: 'application/octet-stream';
        $filename = basename($objectKey);
        $headers = [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $request->boolean('preview') ? 'inline; filename="'.addslashes($filename).'"' : 'attachment; filename="'.addslashes($filename).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, $headers);
    }

    public function accountability(Request $request, string $id): RedirectResponse
    {
        $claim = Claim::query()->findOrFail($id); abort_unless($claim->type === 'cash_advance', 404);
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->companies()->whereKey($claim->company_id)->exists(), 403);
        $request->validate(['accountability_document_id' => ['required', 'string', 'max:100']]);
        $claim->update(['accountability_document_id' => $request->string('accountability_document_id')->toString(), 'status' => 'pending_finance_accountability']);
        return back()->with('status', 'Laporan pertanggungjawaban berhasil dikirim.');
    }

    private function claimSubmissionMessage(string $type, bool $revision = false): string
    {
        $label = $type === 'cash_advance' ? 'Cash Advance' : 'Reimbursement';

        return $revision
            ? "Revisi pengajuan {$label} berhasil dikirim untuk pemeriksaan ulang."
            : "Pengajuan {$label} berhasil dikirim.";
    }

    private function hasApprovalHistoryAccess(Request $request, string $type, string $id, int $companyId, ?string $step = null): bool
    {
        $user = $request->user();
        if (! $user->hasRole('super_admin') && ! $user->can('view_hris_approvals')) return false;
        if (! $user->companies()->whereKey($companyId)->exists()) return false;

        return ApprovalEvent::query()
            ->where('request_type', $type)
            ->where('request_id', $id)
            ->where('actor_id', $user->getKey())
            ->whereIn('action', ['approve', 'reject', 'request_revision'])
            ->when($step !== null, fn ($events) => $events->where('step', $step))
            ->whereIn('step', $type === 'claim' ? ['manager', 'finance', 'final'] : ['manager', 'hr'])
            ->exists();
    }

    private function claimReferenceDetails($projects, $opportunities): array
    {
        $details = [];
        foreach ($projects as $project) {
            $details[(string) $project->id] = [
                'company' => $project->company?->name ?: '—',
                'client' => $project->clients->first()?->name ?: '—',
                'status' => 'Aktif',
            ];
        }
        foreach ($opportunities as $opportunity) {
            $status = app(OvertimeWorkReferenceService::class)->statusParts($opportunity);
            $details[(string) $opportunity->id] = [
                'company' => $opportunity->company?->name ?: '—',
                'client' => $opportunity->account?->name ?: '—',
                'contact' => $opportunity->contact?->name ?: ($opportunity->email ?: '—'),
                'kind' => 'opportunity',
                'classification' => $status['classification'],
                'stage' => $status['stage'],
                'closing' => $status['closing'],
                'status' => $status['classification'],
            ];
        }
        return $details;
    }
}

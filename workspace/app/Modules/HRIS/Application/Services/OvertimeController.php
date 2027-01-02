<?php

namespace App\Modules\HRIS\Application\Services;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use App\Modules\HRIS\Domain\Models\Employee;
use App\Modules\HRIS\Domain\Models\OvertimeRequest;
use App\Modules\HRIS\Domain\Models\OvertimeRequestEntry;
use App\Modules\HRIS\Domain\Models\HrisSetting;
use App\Modules\HRIS\Domain\Models\HrisWorkflowApprover;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OvertimeController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', OvertimeRequest::class);
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
        $perPage = in_array($request->integer('limit'), [10, 25, 50, 100], true) ? $request->integer('limit') : 10;
        $sort = in_array($request->string('sort')->toString(), ['request_number', 'work_date', 'duration_minutes', 'status', 'created_at'], true) ? $request->string('sort')->toString() : 'created_at';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';
        $allowedStatuses = ['draft', 'pending_manager', 'pending_hr', 'needs_revision', 'approved', 'rejected'];
        $status = collect($request->input('status', []))->when(is_string($request->input('status')), fn ($values) => collect([$request->input('status')]))->filter(fn ($value) => in_array($value, $allowedStatuses, true))->values()->all();
        $defaultDateFrom = now()->startOfMonth()->toDateString();
        $defaultDateTo = now()->endOfMonth()->toDateString();
        $dateFrom = $validated['date_from'] ?? $defaultDateFrom;
        $dateTo = $validated['date_to'] ?? $defaultDateTo;
        $searchKeyword = trim((string) ($validated['q'] ?? ''));
        $userId = $request->user()->getKey();
        $itemsQuery = OvertimeRequest::query()
            ->where(fn ($owner) => $owner->where('requester_user_id', $userId)->orWhereHas('employee', fn ($employee) => $employee->where('user_id', $userId)))
            ->where(fn ($query) => $query->where('status', '!=', 'draft')->orWhere('created_by', $userId))
            ->with(['employee.organizationUnit', 'entries.payrollRecords.period', 'approvalEvents'])
            ->when($searchKeyword !== '', fn ($query) => $query->where(fn ($nested) => $nested->where('request_number', 'ilike', '%'.$searchKeyword.'%')->orWhereHas('employee', fn ($employee) => $employee->where('full_name', 'ilike', '%'.$searchKeyword.'%'))))
            ->when($status !== [], fn ($query) => $query->whereIn('status', $status))
            ->whereHas('entries', fn ($entries) => $entries->whereDate('work_date', '>=', $dateFrom)->whereDate('work_date', '<=', $dateTo));
        $summaryByStatus = (clone $itemsQuery)
            ->selectRaw('status, count(*) as request_count, coalesce(sum(duration_minutes), 0) as total_minutes')
            ->groupBy('status')
            ->get()
            ->keyBy('status');
        $summarizeStatuses = static function (array $statuses) use ($summaryByStatus): array {
            $rows = collect($statuses)->map(fn (string $status) => $summaryByStatus->get($status))->filter();
            return ['count' => (int) $rows->sum('request_count'), 'minutes' => (int) $rows->sum('total_minutes')];
        };
        $summary = [
            'total' => ['count' => (clone $itemsQuery)->count(), 'minutes' => (int) (clone $itemsQuery)->sum('duration_minutes')],
            'approved' => $summarizeStatuses(['approved']),
            'pending' => $summarizeStatuses(['pending_manager', 'pending_hr', 'needs_revision']),
            'rejected' => $summarizeStatuses(['rejected']),
            'draft' => $summarizeStatuses(['draft']),
        ];
        $items = (clone $itemsQuery)
            ->when($sort === 'work_date', fn ($query) => $query->orderBy(OvertimeRequestEntry::query()->select('work_date')->whereColumn('overtime_request_id', 'overtime_requests.id')->orderBy('work_date')->limit(1), $direction))
            ->when($sort !== 'work_date', fn ($query) => $query->orderBy($sort, $direction))
            ->paginate($perPage)->withQueryString();
        $this->attachPayrollRecordingStatus($items->getCollection());
        $viewData = compact('items', 'perPage', 'sort', 'direction', 'status', 'dateFrom', 'dateTo', 'defaultDateFrom', 'defaultDateTo', 'summary', 'searchKeyword');
        if ($request->boolean('partial')) {
            $renderedPage = view('modules.hris-overtime-index', $viewData)->render();
            $previousLibxmlState = libxml_use_internal_errors(true);
            $document = new \DOMDocument('1.0', 'UTF-8');
            $document->loadHTML($renderedPage, LIBXML_NONET);
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlState);
            $xpath = new \DOMXPath($document);
            $tableContainer = $xpath->query('//*[@data-table-owner="hris-overtime"]')->item(0);
            $summaryPanel = $xpath->query('//*[@id="overtime-summary-panel"]')->item(0);
            if (! $tableContainer || ! $summaryPanel) {
                return response()->json(['message' => 'Daftar lembur tidak dapat disiapkan.'], 500);
            }
            $renderChildren = static function ($node) use ($document): string {
                if (! $node) return '';
                $html = '';
                foreach ($node->childNodes as $child) $html .= $document->saveHTML($child);
                return $html;
            };

            return response()->json([
                'html' => $renderChildren($tableContainer),
                'summary_html' => $renderChildren($summaryPanel),
            ]);
        }

        return view('modules.hris-overtime-index', $viewData);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', OvertimeRequest::class);
        $employee = Employee::query()->visibleTo($request->user())->where('user_id', $request->user()->getKey())->where('status', 'active')->with(['company', 'manager', 'organizationUnit'])->firstOrFail();
        $requestNumber = 'Nomor dibuat saat dikirim';
        return $this->form($request, new OvertimeRequest, $requestNumber, $employee);
    }

    public function store(OvertimeRequestForm $request, OvertimeService $service): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', OvertimeRequest::class);
        $employee = Employee::query()->visibleTo($request->user())->where('user_id', $request->user()->getKey())->where('status', 'active')->firstOrFail();
        $data = $request->validated();
        if ($request->input('action') === 'draft') {
            $overtimeRequest = $service->saveDraft($employee, $data, (int) $request->user()->getKey());
            return $this->mutationResponse($request, route('workspace.hris.overtime.edit', $overtimeRequest), 'Draft pengajuan lembur berhasil disimpan.');
        }
        $data['request_number'] = $request->session()->pull('hris.request_number.overtime', null);
        $service->submit($employee, $data, (int) $request->user()->getKey());
        return $this->mutationResponse($request, route('workspace.hris.overtime'), 'Pengajuan lembur berhasil dikirim ke Atasan.');
    }

    public function show(Request $request, OvertimeRequest $overtimeRequest): View
    {
        $isSummaryDetail = $request->routeIs('workspace.hris.overtime-summary.show');
        Gate::authorize($isSummaryDetail ? 'view' : 'viewOwner', $overtimeRequest);
        $backUrl = route($isSummaryDetail ? 'workspace.hris.overtime-summary' : 'workspace.hris.overtime');
        if ($isSummaryDetail) {
            $returnUrl = $request->query('return');
            $returnPath = is_string($returnUrl) ? parse_url($returnUrl, PHP_URL_PATH) : null;
            $summaryPath = parse_url(route('workspace.hris.overtime-summary'), PHP_URL_PATH);
            $returnHost = is_string($returnUrl) ? parse_url($returnUrl, PHP_URL_HOST) : null;
            $appHost = parse_url($request->root(), PHP_URL_HOST);
            if (is_string($returnUrl) && $returnPath === $summaryPath && ($returnHost === null || hash_equals((string) $appHost, $returnHost))) {
                $backUrl = $returnUrl;
            }
        }
        $overtimeRequest->load([
            'employee.company',
            'employee.manager',
            'employee.organizationUnit',
            'entries',
            'entries.payrollRecords.period',
            'approvalEvents.actor',
            'project.company',
            'project.clients',
            'opportunity.company',
            'opportunity.account',
        ]);
        $this->attachPayrollRecordingStatus(collect([$overtimeRequest]));
        $referenceType = $overtimeRequest->work_reference_type
            ?: ($overtimeRequest->opportunity_id ? 'opportunity' : ($overtimeRequest->project_id ? 'project' : 'none'));
        $referenceProject = $referenceType === 'project' ? $overtimeRequest->project : null;
        $referenceOpportunity = $referenceType === 'opportunity' ? $overtimeRequest->opportunity : null;
        $referenceClientNames = $referenceProject?->clients?->pluck('name')->filter()->unique()->values();
        $referenceClient = $referenceType === 'project'
            ? ($referenceClientNames?->isNotEmpty() ? $referenceClientNames->join(', ') : 'Belum ditentukan')
            : ($referenceOpportunity?->account?->name ?? 'Belum ditentukan');
        $referenceOwner = $referenceType === 'project'
            ? ($referenceProject?->company?->name ?? 'Informasi perusahaan tidak tersedia')
            : ($referenceOpportunity?->company?->name ?? 'Informasi perusahaan tidak tersedia');

        return view('modules.hris-overtime-show', [
            'item' => $overtimeRequest,
            'referenceType' => $referenceType,
            'referenceProject' => $referenceProject,
            'referenceOpportunity' => $referenceOpportunity,
            'referenceClient' => $referenceClient,
            'referenceOwner' => $referenceOwner,
            'backUrl' => $backUrl,
        ]);
    }

    public function print(Request $request, OvertimeRequest $overtimeRequest, AuditLogger $audit): View
    {
        Gate::authorize('print', $overtimeRequest);
        abort_unless($overtimeRequest->status === 'approved', 404);
        $overtimeRequest->load([
            'employee.company',
            'employee.organizationUnit',
            'entries',
            'entries.payrollRecords.period',
            'approvalEvents.actor',
            'project.company',
            'project.clients',
            'opportunity.company',
            'opportunity.account',
        ]);
        $audit->record('hris.overtime.printed', $overtimeRequest, (int) $overtimeRequest->company_id, ['entry_count' => $overtimeRequest->entries->count()]);

        return view('modules.hris-overtime-print', [
            'item' => $overtimeRequest,
            'printedBy' => $request->user()->name ?? 'Pengguna Workspace',
            'printedAt' => now(config('app.timezone')),
            'approvalEvents' => $overtimeRequest->approvalEvents->where('action', 'approve'),
            'returnUrl' => $request->query('return'),
        ]);
    }

    public function edit(Request $request, OvertimeRequest $overtimeRequest): View
    {
        Gate::authorize('update', $overtimeRequest);
        $overtimeRequest->load('entries');
        return $this->form($request, $overtimeRequest, $overtimeRequest->request_number ?: 'Nomor dibuat saat dikirim');
    }

    public function resubmit(OvertimeRequestForm $request, OvertimeRequest $overtimeRequest, OvertimeService $service): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $overtimeRequest);
        $employee = $overtimeRequest->employee()->where('status', 'active')->firstOrFail();
        $data = $request->validated();
        $wasDraft = $overtimeRequest->status === 'draft';
        $action = $request->input('action');
        if ($overtimeRequest->status === 'draft') {
            if ($action === 'draft') $service->updateDraft($overtimeRequest, $employee, $data, (int) $request->user()->getKey());
            else $service->submitDraft($overtimeRequest, $employee, $data, (int) $request->user()->getKey());
        } elseif ($action === 'draft') {
            $service->saveRevisionDraft($overtimeRequest, $employee, $data, (int) $request->user()->getKey());
        } else {
            $service->resubmit($overtimeRequest, $employee, $data, (int) $request->user()->getKey());
        }
        if ($action === 'draft') {
            $message = $wasDraft
                ? 'Draft pengajuan lembur berhasil diperbarui.'
                : 'Perubahan revisi lembur berhasil disimpan sebagai draft.';
            return $this->mutationResponse($request, route('workspace.hris.overtime.edit', $overtimeRequest), $message);
        }
        if ($wasDraft) return $this->mutationResponse($request, route('workspace.hris.overtime'), 'Pengajuan lembur berhasil dikirim ke Atasan.');
        return $this->mutationResponse($request, route('workspace.hris.overtime.show', $overtimeRequest), 'Revisi lembur berhasil dikirim ulang.');
    }

    public function destroy(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        Gate::authorize('update', $overtimeRequest);
        abort_unless($overtimeRequest->status === 'draft', 404);
        $overtimeRequest->delete();
        return redirect()->route('workspace.hris.overtime')->with('status', 'Draft pengajuan lembur berhasil dihapus.');
    }

    private function form(Request $request, OvertimeRequest $overtimeRequest, string $requestNumber, ?Employee $employee = null): View
    {
        $employee ??= $overtimeRequest->employee()->with(['company', 'manager', 'organizationUnit'])->firstOrFail();
        $projects = app(OvertimeProjectService::class)->available($employee, $request->user(), ignoreCompanyScope: true)->with('clients')->orderBy('name')->get(['id', 'company_id', 'name', 'end_date']);
        $opportunities = app(OvertimeWorkReferenceService::class)->availableOpportunities($employee, $request->user(), ignoreCompanyScope: true)->with(['account', 'contact'])->orderBy('name')->get();
        $hrApprovers = HrisWorkflowApprover::query()->with('user')->forWorkflow((int) $employee->company_id, 'leave_sick', 'hr')->get();
        $overtimeRounding = HrisSetting::resolve($employee->company_id, 'hris.overtime_rounding', ['mode' => 'down', 'interval_minutes' => 30]);
        return view('modules.hris-overtime-form', compact('employee', 'requestNumber', 'overtimeRequest', 'projects', 'opportunities', 'hrApprovers', 'overtimeRounding'));
    }

    private function mutationResponse(Request $request, string $redirectUrl, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect_url' => $redirectUrl]);
        }

        return redirect()->to($redirectUrl)->with('status', $message);
    }

    private function attachPayrollRecordingStatus(\Illuminate\Support\Collection $requests): void
    {
        foreach ($requests as $overtimeRequest) {
            if ($overtimeRequest->status !== 'approved') {
                continue;
            }

            $records = $overtimeRequest->entries->flatMap(fn ($entry) => $entry->payrollRecords);
            $recordedEntryIds = $records->pluck('overtime_request_entry_id')->unique();
            $recordedCount = $recordedEntryIds->count();
            $totalCount = $overtimeRequest->entries->count();
            $overtimeRequest->setAttribute('payroll_recorded_count', $recordedCount);
            $overtimeRequest->setAttribute('payroll_status_label', $recordedCount === 0
                ? 'Belum dicatat'
                : ($recordedCount >= $totalCount ? 'Sudah dicatat' : 'Sebagian dicatat'));
            $overtimeRequest->setAttribute('payroll_period_names', $records->pluck('period.name')->filter()->unique()->values());
            $overtimeRequest->setAttribute('payroll_recorded_at', $records->max('recorded_at'));
        }
    }
}

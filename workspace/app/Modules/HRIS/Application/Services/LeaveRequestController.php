<?php

namespace App\Modules\HRIS\Application\Services;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use App\Modules\HRIS\Application\Services\LeaveRequestService;
use App\Modules\HRIS\Domain\Exceptions\OverlappingLeaveRequest;
use App\Modules\HRIS\Domain\Models\Employee;
use App\Modules\HRIS\Domain\Models\LeaveRequest as LeaveRequestModel;
use App\Modules\HRIS\Domain\Models\LeaveRequestDate;
use App\Modules\HRIS\Domain\Models\HrisSetting;
use App\Modules\HRIS\Domain\Models\HrisHoliday;
use App\Modules\HRIS\Domain\Models\HrisWorkflowApprover;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeaveRequestController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', LeaveRequestModel::class);
        $user = $request->user();
        $summaryView = $request->string('view')->toString() === 'summary';
        $canViewAll = $user->hasRole('super_admin') || ($summaryView && $user->can('view_hris_leave_summary'));
        $allowedTypes = ['leave', 'sick'];
        $type = collect($request->input('type', []))->when(is_string($request->input('type')), fn ($values) => collect([$request->input('type')]))->filter(fn ($value) => in_array($value, $allowedTypes, true))->values()->all();
        $allowedStatuses = ['draft', 'pending_manager', 'pending_hr', 'needs_revision', 'approved', 'rejected'];
        $status = collect($request->input('status', []))->when(is_string($request->input('status')), fn ($values) => collect([$request->input('status')]))->filter(fn ($value) => in_array($value, $allowedStatuses, true))->values()->all();
        $yearInput = $request->string('year')->toString();
        $activeYear = (int) HrisSetting::resolve(null, 'hris.active_year', now()->year);
        $year = $yearInput === 'all' ? null : ($request->integer('year') ?: $activeYear);
        $month = in_array($request->integer('month'), range(1, 12), true) ? $request->integer('month') : null;
        if ($year === null) $month = null;
        $searchKeyword = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? ''));
        $perPage = in_array($request->integer('limit'), [10, 25, 50, 100], true) ? $request->integer('limit') : 10;
        $sort = in_array($request->string('sort')->toString(), ['request_number', 'leave_date', 'start_date', 'status', 'created_at'], true) ? $request->string('sort')->toString() : 'created_at';
        if ($sort === 'start_date') $sort = 'leave_date';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';
        $query = LeaveRequestModel::query()->with(['employee', 'dates', 'approvalEvents']);
        if ($canViewAll) {
            $query->when(! $user->hasRole('super_admin'), fn ($q) => $q->whereIn('company_id', $user->companies()->pluck('companies.id')));
        } else {
            $query->where(function (Builder $q) use ($user): void {
                $q->where('created_by', $user->getKey())->orWhereHas('employee', fn (Builder $employee) => $employee->where('user_id', $user->getKey()));
            });
        }
        $query->when($type !== [], fn ($q) => $q->whereIn('type', $type))->when($status !== [], fn ($q) => $q->whereIn('status', $status))->when($year !== null, fn ($q) => $q->whereHas('dates', fn ($dateQuery) => $dateQuery->whereYear('leave_date', $year)->when($month, fn ($dateQuery) => $dateQuery->whereMonth('leave_date', $month))));
        $query->when($searchKeyword !== '', function (Builder $q) use ($searchKeyword): void {
            $pattern = '%'.$searchKeyword.'%';
            $q->where(function (Builder $search) use ($pattern): void {
                $search->where('request_number', 'ilike', $pattern)
                    ->orWhereHas('employee', fn (Builder $employee) => $employee->where('full_name', 'ilike', $pattern)->orWhere('employee_number', 'ilike', $pattern));
            });
        });
        if ($sort === 'leave_date') {
            $query->orderBy(LeaveRequestDate::query()->select('leave_date')->whereColumn('leave_request_id', 'leave_requests.id')->orderBy('leave_date')->limit(1), $direction);
        } else {
            $query->orderBy($sort, $direction);
        }
        $requests = $query->paginate($perPage)->withQueryString();
        if ($request->boolean('partial')) {
            $metricYear = $year ?? $activeYear;
            $baseQuota = $collectiveDays = $quota = $usedLeave = $remainingLeave = $sickDays = 0;
            $collectiveHolidays = $usedLeaveRequests = $sickRequests = collect();
            $canCreate = $user->hasRole('super_admin') || $user->can('create_leave_request');
            $viewData = compact('requests', 'type', 'status', 'year', 'month', 'activeYear', 'metricYear', 'perPage', 'sort', 'direction', 'baseQuota', 'collectiveHolidays', 'collectiveDays', 'quota', 'usedLeaveRequests', 'usedLeave', 'remainingLeave', 'sickRequests', 'sickDays', 'canViewAll', 'canCreate', 'summaryView', 'searchKeyword');
            $page = view('modules.hris-leave-requests-enhanced', $viewData)->render();
            $start = strpos($page, '<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0 workspace-leave-request-table">');
            $end = strpos($page, '<div class="modal fade" id="leave-kpi-modal"', $start === false ? 0 : $start);

            return response()->json(['html' => $start !== false && $end !== false ? trim(substr($page, $start, $end - $start)) : '']);
        }
        $employee = Employee::query()->where('user_id', $user->getKey())->first();
        $metricYear = $year ?? $activeYear;
        $metricEmployees = $canViewAll
            ? Employee::query()->where('status', 'active')->when(! $user->hasRole('super_admin'), fn ($employeeQuery) => $employeeQuery->whereIn('company_id', $user->companies()->pluck('companies.id')))->get(['id', 'company_id'])
            : ($employee ? collect([$employee]) : collect());
        $metricEmployeeIds = $metricEmployees->pluck('id')->values();
        $metricCompanyIds = $metricEmployees->pluck('company_id')->unique()->values();
        $baseQuota = (int) $metricEmployees->sum(fn (Employee $metricEmployee): int => (int) HrisSetting::resolveForYear($metricEmployee->company_id, 'hris.annual_leave_quota', $metricYear, 12));
        $collectiveHolidays = collect();
        $collectiveDays = 0;
        foreach ($metricCompanyIds as $companyId) {
            $companyCollectiveHolidays = HrisHoliday::query()->where('is_active', true)->where('type', 'collective_leave')->forCompany((int) $companyId)->whereYear('holiday_date', $metricYear)->when($month, fn ($query) => $query->whereMonth('holiday_date', $month))->orderBy('holiday_date')->get(['holiday_date', 'name']);
            $collectiveDays += $companyCollectiveHolidays->unique(fn (HrisHoliday $holiday): string => $holiday->holiday_date->toDateString())->count();
            $collectiveHolidays = $collectiveHolidays->merge($companyCollectiveHolidays);
        }
        $collectiveHolidays = $collectiveHolidays->unique(fn (HrisHoliday $holiday): string => $holiday->holiday_date->toDateString())->sortBy('holiday_date')->values();
        $quota = max(0, $baseQuota);
        $usedLeaveRequests = $metricEmployeeIds->isNotEmpty() ? LeaveRequestModel::query()->with(['dates' => fn ($query) => $query->whereYear('leave_date', $metricYear)->when($month, fn ($query) => $query->whereMonth('leave_date', $month))])->whereIn('employee_id', $metricEmployeeIds)->where('type', 'leave')->where('status', 'approved')->whereHas('dates', fn ($query) => $query->whereYear('leave_date', $metricYear)->when($month, fn ($query) => $query->whereMonth('leave_date', $month)))->orderByDesc('created_at')->get(['id', 'request_number', 'reason']) : collect();
        $usedLeave = (int) $usedLeaveRequests->sum(fn (LeaveRequestModel $leaveRequest): int => $leaveRequest->dates->count());
        $sickRequests = $metricEmployeeIds->isNotEmpty() ? LeaveRequestModel::query()->with(['dates' => fn ($query) => $query->whereYear('leave_date', $metricYear)->when($month, fn ($query) => $query->whereMonth('leave_date', $month))])->whereIn('employee_id', $metricEmployeeIds)->where('type', 'sick')->where('status', 'approved')->whereHas('dates', fn ($query) => $query->whereYear('leave_date', $metricYear)->when($month, fn ($query) => $query->whereMonth('leave_date', $month)))->orderByDesc('created_at')->get(['id', 'request_number', 'reason']) : collect();
        $sickDays = (int) $sickRequests->sum(fn (LeaveRequestModel $leaveRequest): int => $leaveRequest->dates->count());
        $canCreate = $user->hasRole('super_admin') || $user->can('create_leave_request');
        $remainingLeave = max(0, $quota - $usedLeave);
        $viewData = compact('requests', 'type', 'status', 'year', 'month', 'activeYear', 'metricYear', 'perPage', 'sort', 'direction', 'baseQuota', 'collectiveHolidays', 'collectiveDays', 'quota', 'usedLeaveRequests', 'usedLeave', 'remainingLeave', 'sickRequests', 'sickDays', 'canViewAll', 'canCreate', 'summaryView', 'searchKeyword');
        return view('modules.hris-leave-requests-enhanced', $viewData);
    }

    public function show(Request $request, LeaveRequestModel $leaveRequest, AuditLogger $audit): View
    {
        Gate::authorize('viewOwner', $leaveRequest);
        $audit->record('hris.leave_request.viewed', $leaveRequest, (int) $leaveRequest->company_id, ['view' => 'detail']);
        $leaveRequest->load(['employee.company', 'approvalEvents', 'dates']);
        $requestedDates = $leaveRequest->dates
            ->map(fn (LeaveRequestDate $date): ?string => $date->leave_date?->toDateString())
            ->filter()
            ->values();
        $holidayDates = $requestedDates->isEmpty()
            ? collect()
            : HrisHoliday::query()
                ->where('is_active', true)
                ->forCompany((int) $leaveRequest->company_id)
                ->whereIn('holiday_date', $requestedDates)
                ->get(['holiday_date', 'name'])
                ->keyBy(fn (HrisHoliday $holiday): string => $holiday->holiday_date->toDateString());
        $detailContext = in_array($request->string('from')->toString(), ['summary', 'leave-requests', 'notification'], true)
            ? $request->string('from')->toString()
            : 'default';
        $showRequesterActions = $detailContext !== 'summary';
        $disk = Storage::disk(config('filesystems.default', 's3'));
        $hasSupportingDocument = filled($leaveRequest->supporting_document_id) && $disk->exists((string) $leaveRequest->supporting_document_id);
        $supportingMimeType = $hasSupportingDocument ? ($disk->mimeType((string) $leaveRequest->supporting_document_id) ?: 'application/octet-stream') : null;
        if ($hasSupportingDocument && strtolower(pathinfo((string) $leaveRequest->supporting_document_id, PATHINFO_EXTENSION)) === 'pdf') {
            $supportingMimeType = 'application/pdf';
        }
        $canPreviewSupportingDocument = $supportingMimeType === 'application/pdf' || str_starts_with((string) $supportingMimeType, 'image/');
        return view('modules.hris-leave-show-detail', compact('leaveRequest', 'holidayDates', 'hasSupportingDocument', 'supportingMimeType', 'canPreviewSupportingDocument', 'detailContext', 'showRequesterActions'));
    }

    public function print(Request $request, LeaveRequestModel $leaveRequest, AuditLogger $audit): View
    {
        Gate::authorize('print', $leaveRequest);
        abort_unless($leaveRequest->status === 'approved', 404);
        $leaveRequest->load(['employee.company', 'dates', 'approvalEvents.actor']);
        $requestedDates = $leaveRequest->dates
            ->map(fn (LeaveRequestDate $date): ?string => $date->leave_date?->toDateString())
            ->filter()
            ->values();
        $holidayDates = $requestedDates->isEmpty()
            ? collect()
            : HrisHoliday::query()
                ->where('is_active', true)
                ->forCompany((int) $leaveRequest->company_id)
                ->whereIn('holiday_date', $requestedDates)
                ->get(['holiday_date', 'name'])
                ->keyBy(fn (HrisHoliday $holiday): string => $holiday->holiday_date->toDateString());
        $audit->record('hris.leave_request.printed', $leaveRequest, (int) $leaveRequest->company_id, ['date_count' => $leaveRequest->dates->count()]);
        $disk = Storage::disk(config('filesystems.default', 's3'));
        $attachment = null;
        $objectKey = (string) $leaveRequest->supporting_document_id;
        if (filled($objectKey) && $disk->exists($objectKey)) {
            $mimeType = strtolower((string) ($disk->mimeType($objectKey) ?: 'application/octet-stream'));
            if (strtolower(pathinfo($objectKey, PATHINFO_EXTENSION)) === 'pdf') $mimeType = 'application/pdf';
            if (in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
                $attachment = [
                    'mime_type' => $mimeType,
                    'url' => route('workspace.hris.leave-requests.supporting-document', [
                        'leaveRequest' => $leaveRequest,
                        'preview' => 1,
                        'print' => 1,
                    ]),
                ];
            }
        }

        return view('modules.hris-leave-print', [
            'leaveRequest' => $leaveRequest,
            'printedBy' => $request->user()->name,
            'printedAt' => now()->timezone(config('app.timezone')),
            'approvalEvents' => $leaveRequest->approvalEvents->where('action', 'approve'),
            'attachment' => $attachment,
            'holidayDates' => $holidayDates,
        ]);
    }

    public function supportingDocument(Request $request, LeaveRequestModel $leaveRequest, AuditLogger $audit): StreamedResponse
    {
        Gate::authorize($request->boolean('print') ? 'print' : 'view', $leaveRequest);
        abort_unless(filled($leaveRequest->supporting_document_id), 404);

        $disk = Storage::disk(config('filesystems.default', 's3'));
        $objectKey = (string) $leaveRequest->supporting_document_id;
        abort_unless($disk->exists($objectKey), 404);
        if ($request->boolean('print')) {
            $mimeType = strtolower((string) ($disk->mimeType($objectKey) ?: 'application/octet-stream'));
            if (strtolower(pathinfo($objectKey, PATHINFO_EXTENSION)) === 'pdf') $mimeType = 'application/pdf';
            abort_unless(in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true), 404);
        }
        $stream = $disk->readStream($objectKey);
        abort_unless(is_resource($stream), 404);
        $audit->record($request->boolean('print') ? 'hris.leave_supporting_document.print_previewed' : ($request->boolean('preview') ? 'hris.leave_supporting_document.previewed' : 'hris.leave_supporting_document.downloaded'), $leaveRequest, (int) $leaveRequest->company_id, ['preview' => $request->boolean('preview'), 'print' => $request->boolean('print')]);

        $extension = pathinfo($objectKey, PATHINFO_EXTENSION) ?: 'bin';
        $headers = [
            'Content-Type' => $disk->mimeType($objectKey) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];
        if (! $request->boolean('preview')) $headers['Content-Disposition'] = 'attachment; filename="'.($leaveRequest->request_number ?: $leaveRequest->getKey()).'.'.$extension.'"';

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, $headers);
    }

    public function summary(Request $request): View|JsonResponse
    {
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->can('view_hris_leave_summary'), 403);

        $typeOptions = ['leave' => 'Cuti', 'sick' => 'Sakit'];
        $statusOptions = ['pending_manager' => 'Menunggu atasan', 'pending_hr' => 'Menunggu HR', 'needs_revision' => 'Revisi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
        $normalizeSelections = static function (mixed $values, array $options): array {
            $values = is_array($values) ? $values : (is_string($values) && $values !== '' ? [$values] : []);
            return collect($values)->filter(fn ($value) => is_string($value) && array_key_exists($value, $options))->unique()->values()->all();
        };
        $selectedTypes = $normalizeSelections($request->input('type', []), $typeOptions);
        $selectedStatuses = $normalizeSelections($request->input('status', []), $statusOptions);
        $decisionByMe = in_array($request->query('decision_by_me'), ['approved', 'rejected'], true)
            ? $request->query('decision_by_me')
            : ($request->boolean('approved_by_me') ? 'approved' : null);
        $myDecisionAction = match ($decisionByMe) { 'approved' => 'approve', 'rejected' => 'reject', default => null };
        $approverId = (int) $request->user()->getKey();
        $yearInput = $request->string('year')->toString();
        $year = $yearInput === 'all' ? null : ($request->integer('year') ?: now()->year);
        $searchKeyword = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? ''));
        $perPage = in_array($request->integer('limit'), [10, 25, 50, 100], true) ? $request->integer('limit') : 10;
        $sort = in_array($request->string('sort')->toString(), ['start_date', 'status', 'created_at'], true) ? $request->string('sort')->toString() : 'created_at';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';
        $companyScope = $request->user()->hasRole('super_admin') ? null : $request->user()->companies()->pluck('companies.id');

        $query = LeaveRequestModel::query()->with(['employee.company', 'dates', 'approvalEvents'])
            ->when($companyScope !== null, fn ($q) => $q->whereIn('company_id', $companyScope))
            ->where('status', '!=', 'draft')
            ->when($selectedTypes !== [], fn ($q) => $q->whereIn('type', $selectedTypes))
            ->when($selectedStatuses !== [], fn ($q) => $q->whereIn('status', $selectedStatuses))
            ->when($myDecisionAction !== null, fn ($q) => $q->whereHas('approvalEvents', fn ($events) => $events->where('actor_id', $approverId)->where('action', $myDecisionAction)))
            ->when($year !== null, fn ($q) => $q->whereHas('dates', fn ($dateQuery) => $dateQuery->whereYear('leave_date', $year)))
            ->when($searchKeyword !== '', function (Builder $q) use ($searchKeyword): void {
                $pattern = '%'.$searchKeyword.'%';
                $q->where(function (Builder $search) use ($pattern): void {
                    $search->where('request_number', 'ilike', $pattern)
                        ->orWhereHas('employee', fn (Builder $employee) => $employee
                            ->where('full_name', 'ilike', $pattern)
                            ->orWhere('employee_number', 'ilike', $pattern));
                });
            });
        if ($sort === 'start_date') {
            $query->orderBy(LeaveRequestDate::query()->select('leave_date')->whereColumn('leave_request_id', 'leave_requests.id')->orderBy('leave_date')->limit(1), $direction);
        } else {
            $query->orderBy($sort, $direction);
        }

        $requests = $query->paginate($perPage)->withQueryString();
        $metricsQuery = LeaveRequestModel::query()->when($companyScope !== null, fn ($q) => $q->whereIn('company_id', $companyScope))->where('status', '!=', 'draft')->when($year !== null, fn ($q) => $q->whereHas('dates', fn ($dateQuery) => $dateQuery->whereYear('leave_date', $year)))->when($selectedTypes !== [], fn ($q) => $q->whereIn('type', $selectedTypes))->when($selectedStatuses !== [], fn ($q) => $q->whereIn('status', $selectedStatuses))->when($myDecisionAction !== null, fn ($q) => $q->whereHas('approvalEvents', fn ($events) => $events->where('actor_id', $approverId)->where('action', $myDecisionAction)));
        $metrics = [
            'total' => (clone $metricsQuery)->count(),
            'pending' => (clone $metricsQuery)->whereIn('status', ['pending_manager', 'pending_hr'])->count(),
            'rejected' => (clone $metricsQuery)->where('status', 'rejected')->count(),
            'approved' => $decisionByMe === 'rejected' || ($selectedStatuses !== [] && ! in_array('approved', $selectedStatuses, true)) ? 0 : (clone $metricsQuery)->where('status', 'approved')->count(),
            'approved_days' => $decisionByMe === 'rejected' || ($selectedStatuses !== [] && ! in_array('approved', $selectedStatuses, true)) ? 0 : (int) LeaveRequestDate::query()->whereHas('leaveRequest', fn ($q) => $q->when($companyScope !== null, fn ($nested) => $nested->whereIn('company_id', $companyScope))->where('status', 'approved')->when($selectedTypes !== [], fn ($nested) => $nested->whereIn('type', $selectedTypes))->when($myDecisionAction !== null, fn ($nested) => $nested->whereHas('approvalEvents', fn ($events) => $events->where('actor_id', $approverId)->where('action', $myDecisionAction))))->when($year !== null, fn ($q) => $q->whereYear('leave_date', $year))->count(),
        ];

        $viewData = compact('requests', 'typeOptions', 'statusOptions', 'selectedTypes', 'selectedStatuses', 'decisionByMe', 'year', 'perPage', 'sort', 'direction', 'metrics', 'searchKeyword');
        if ($request->boolean('partial')) {
            $page = view('modules.hris-leave-summary', $viewData)->render();
            $document = new \DOMDocument('1.0', 'UTF-8');
            $previous = libxml_use_internal_errors(true);
            $document->loadHTML('<?xml encoding="UTF-8">'.$page);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $xpath = new \DOMXPath($document);
            $container = $xpath->query('//*[@data-table-owner="leave-summary"]')->item(0);
            $html = '';
            if ($container !== null) {
                foreach ($container->childNodes as $child) {
                    $html .= $document->saveHTML($child);
                }
            }

            return response()->json([
                'html' => $html,
                'kpi_html' => view('modules.partials.hris-leave-summary-kpi', ['metrics' => $metrics, 'year' => $year])->render(),
            ]);
        }

        return view('modules.hris-leave-summary', $viewData);
    }

    public function edit(Request $request, LeaveRequestModel $leaveRequest): View
    {
        Gate::authorize('update', $leaveRequest);
        $leaveRequest->load(['employee.company', 'employee.manager', 'dates']);
        $employee = $leaveRequest->employee;
        if ($leaveRequest->status === 'draft') {
            $year = now()->year;
            $baseQuota = (int) HrisSetting::resolveForYear($employee->company_id, 'hris.annual_leave_quota', $year, 12);
            $collectiveHolidays = HrisHoliday::query()->where('is_active', true)->where('type', 'collective_leave')->forCompany((int) $employee->company_id)->whereYear('holiday_date', $year)->orderBy('holiday_date')->get();
            $blockedHolidays = HrisHoliday::query()->where('is_active', true)->forCompany((int) $employee->company_id)->whereYear('holiday_date', $year)->orderBy('holiday_date')->get(['holiday_date', 'name', 'type']);
            $quota = max(0, $baseQuota);
            $usedLeave = (int) LeaveRequestDate::query()->whereYear('leave_date', $year)->whereHas('leaveRequest', fn ($q) => $q->where('employee_id', $employee->getKey())->where('type', 'leave')->where('status', 'approved'))->count();
            $sickDays = (int) LeaveRequestDate::query()->whereYear('leave_date', $year)->whereHas('leaveRequest', fn ($q) => $q->where('employee_id', $employee->getKey())->where('type', 'sick')->where('status', 'approved'))->count();
            $hrApprovers = HrisWorkflowApprover::query()->with('user')->forWorkflow((int) $employee->company_id, 'leave_sick', 'hr')->get();
            $disk = Storage::disk(config('filesystems.default', 's3'));
            $hasSupportingDocumentReference = filled($leaveRequest->supporting_document_id);
            $hasSupportingDocument = $hasSupportingDocumentReference && $disk->exists((string) $leaveRequest->supporting_document_id);
            $supportingDocumentMissing = $hasSupportingDocumentReference && !$hasSupportingDocument;
            $supportingMimeType = $hasSupportingDocument ? ($disk->mimeType((string) $leaveRequest->supporting_document_id) ?: 'application/octet-stream') : null;
            if ($hasSupportingDocument && strtolower(pathinfo((string) $leaveRequest->supporting_document_id, PATHINFO_EXTENSION)) === 'pdf') {
                $supportingMimeType = 'application/pdf';
            }
            $canPreviewSupportingDocument = $supportingMimeType === 'application/pdf' || str_starts_with((string) $supportingMimeType, 'image/');
            $requestNumber = 'Nomor dibuat saat dikirim';
            return view('modules.hris-leave-form-layout', compact('employee', 'year', 'quota', 'usedLeave', 'sickDays', 'hrApprovers', 'requestNumber', 'collectiveHolidays', 'blockedHolidays', 'leaveRequest', 'hasSupportingDocument', 'hasSupportingDocumentReference', 'supportingDocumentMissing', 'supportingMimeType', 'canPreviewSupportingDocument'));
        }
        $year = $leaveRequest->dates->first()?->leave_date?->year ?? now()->year;
        $baseQuota = (int) HrisSetting::resolveForYear($employee->company_id, 'hris.annual_leave_quota', $year, 12);
        $collectiveHolidays = HrisHoliday::query()->where('is_active', true)->where('type', 'collective_leave')->forCompany((int) $employee->company_id)->whereYear('holiday_date', $year)->orderBy('holiday_date')->get();
        $quota = max(0, $baseQuota);
        $usedLeave = (int) LeaveRequestDate::query()->whereYear('leave_date', $year)->whereHas('leaveRequest', fn ($q) => $q->where('employee_id', $employee->getKey())->where('type', 'leave')->where('status', 'approved'))->count();
        $sickDays = (int) LeaveRequestDate::query()->whereYear('leave_date', $year)->whereHas('leaveRequest', fn ($q) => $q->where('employee_id', $employee->getKey())->where('type', 'sick')->where('status', 'approved'))->count();
        $hrApprovers = HrisWorkflowApprover::query()->with('user')->forWorkflow((int) $employee->company_id, 'leave_sick', 'hr')->get();
        $disk = Storage::disk(config('filesystems.default', 's3'));
        $hasSupportingDocumentReference = filled($leaveRequest->supporting_document_id);
        $hasSupportingDocument = $hasSupportingDocumentReference && $disk->exists((string) $leaveRequest->supporting_document_id);
        $supportingDocumentMissing = $hasSupportingDocumentReference && !$hasSupportingDocument;
        $supportingMimeType = $hasSupportingDocument ? ($disk->mimeType((string) $leaveRequest->supporting_document_id) ?: 'application/octet-stream') : null;
        if ($hasSupportingDocument && strtolower(pathinfo((string) $leaveRequest->supporting_document_id, PATHINFO_EXTENSION)) === 'pdf') {
            $supportingMimeType = 'application/pdf';
        }
        $canPreviewSupportingDocument = $supportingMimeType === 'application/pdf' || str_starts_with((string) $supportingMimeType, 'image/');
        $blockedHolidays = HrisHoliday::query()->where('is_active', true)->forCompany((int) $employee->company_id)->whereYear('holiday_date', $year)->orderBy('holiday_date')->get(['holiday_date', 'name', 'type']);
        $requestNumber = $leaveRequest->request_number ?: 'Nomor dibuat saat dikirim';
        return view('modules.hris-leave-form-layout', compact('employee', 'year', 'quota', 'usedLeave', 'sickDays', 'hrApprovers', 'requestNumber', 'collectiveHolidays', 'blockedHolidays', 'leaveRequest', 'hasSupportingDocument', 'hasSupportingDocumentReference', 'supportingDocumentMissing', 'supportingMimeType', 'canPreviewSupportingDocument'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', LeaveRequestModel::class);
        $employee = Employee::query()->with(['company', 'manager'])->where('user_id', $request->user()->getKey())->where('status', 'active')->firstOrFail();
        $year = now()->year;
        $baseQuota = (int) HrisSetting::resolveForYear($employee->company_id, 'hris.annual_leave_quota', $year, 12);
        $collectiveHolidays = HrisHoliday::query()->where('is_active', true)->where('type', 'collective_leave')->forCompany((int) $employee->company_id)->whereYear('holiday_date', $year)->orderBy('holiday_date')->get();
        $blockedHolidays = HrisHoliday::query()->where('is_active', true)->forCompany((int) $employee->company_id)->whereYear('holiday_date', $year)->orderBy('holiday_date')->get(['holiday_date', 'name', 'type']);
        $quota = max(0, $baseQuota);
        $usedLeave = (int) LeaveRequestDate::query()->whereYear('leave_date', $year)->whereHas('leaveRequest', fn ($q) => $q->where('employee_id', $employee->getKey())->where('type', 'leave')->where('status', 'approved'))->count();
        $sickDays = (int) LeaveRequestDate::query()->whereYear('leave_date', $year)->whereHas('leaveRequest', fn ($q) => $q->where('employee_id', $employee->getKey())->where('type', 'sick')->where('status', 'approved'))->count();
        $hrApprovers = HrisWorkflowApprover::query()->with('user')->forWorkflow((int) $employee->company_id, 'leave_sick', 'hr')->get();
        $requestNumber = 'Nomor dibuat saat dikirim';
        return view('modules.hris-leave-form-layout', compact('employee', 'year', 'quota', 'usedLeave', 'sickDays', 'hrApprovers', 'requestNumber', 'collectiveHolidays', 'blockedHolidays'));
    }

    public function store(LeaveRequestForm $request, LeaveRequestService $service): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', LeaveRequestModel::class);
        $employee = Employee::query()->where('user_id', $request->user()->getKey())->where('status', 'active')->firstOrFail();
        $data = $request->validated();
        if ($request->input('action') === 'draft') {
            if ($request->hasFile('supporting_document')) {
                $file = $request->file('supporting_document');
                $key = 'hris/leave-supporting/'.$employee->getKey().'/'.Str::ulid().'.'.($file->guessExtension() ?: 'bin');
                Storage::disk(config('filesystems.default', 's3'))->putFileAs(dirname($key), $file, basename($key), ['visibility' => 'private']);
                $data['supporting_document_id'] = $key;
            }
            unset($data['supporting_document']);
            try {
                $leaveRequest = $service->saveDraft($employee, $data, (int) $request->user()->getKey());
            } catch (OverlappingLeaveRequest $exception) {
                return $this->leaveMutationFailure($request, ['dates' => [$exception->getMessage()]], $exception->getMessage());
            }
            return $this->leaveMutationSuccess($request, route('workspace.hris.leave-requests.edit', $leaveRequest), 'Draft pengajuan cuti/sakit berhasil disimpan.');
        }
        $data['request_number'] = $request->session()->pull('hris.request_number.leave', null);
        if (! is_string($data['request_number']) || str_starts_with($data['request_number'], 'Nomor dibuat')) unset($data['request_number']);
        if ($request->hasFile('supporting_document')) {
            $file = $request->file('supporting_document');
            $key = 'hris/leave-supporting/'.$employee->getKey().'/'.Str::ulid().'.'.($file->guessExtension() ?: 'bin');
            Storage::disk(config('filesystems.default', 's3'))->putFileAs(dirname($key), $file, basename($key), ['visibility' => 'private']);
            $data['supporting_document_id'] = $key;
        }
        unset($data['supporting_document']);
        try { $service->submit($employee, $data, $request->user()->getKey()); } catch (OverlappingLeaveRequest $exception) { return $this->leaveMutationFailure($request, ['dates' => [$exception->getMessage()]], $exception->getMessage()); }
        return $this->leaveMutationSuccess($request, route('workspace.hris.leave-requests'), 'Pengajuan berhasil dikirim.');
    }

    public function resubmit(LeaveRevisionForm $request, LeaveRequestModel $leaveRequest, LeaveRequestService $service): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $leaveRequest);
        $employee = $leaveRequest->employee()->where('user_id', $request->user()->getKey())->where('status', 'active')->firstOrFail();
        $data = $request->validated();
        $disk = Storage::disk(config('filesystems.default', 's3'));
        if ($leaveRequest->status === 'draft') {
            if ($request->hasFile('supporting_document')) {
                $file = $request->file('supporting_document');
                $key = 'hris/leave-supporting/'.$employee->getKey().'/'.Str::ulid().'.'.($file->guessExtension() ?: 'bin');
                $disk->putFileAs(dirname($key), $file, basename($key), ['visibility' => 'private']);
                $data['supporting_document_id'] = $key;
            } elseif (filled($leaveRequest->supporting_document_id) && $disk->exists((string) $leaveRequest->supporting_document_id)) {
                $data['supporting_document_id'] = $leaveRequest->supporting_document_id;
            }
            unset($data['supporting_document']);
            try {
                if ($request->input('action') === 'draft') $leaveRequest = $service->updateDraft($leaveRequest, $employee, $data, (int) $request->user()->getKey());
                else $service->submitDraft($leaveRequest, $employee, $data, (int) $request->user()->getKey());
            } catch (OverlappingLeaveRequest $exception) {
                return $this->leaveMutationFailure($request, ['dates' => [$exception->getMessage()]], $exception->getMessage());
            }
            if ($request->input('action') === 'draft') {
                return $this->leaveMutationSuccess($request, route('workspace.hris.leave-requests.edit', $leaveRequest), 'Draft berhasil diperbarui.');
            }
            return $this->leaveMutationSuccess($request, route('workspace.hris.leave-requests'), 'Pengajuan berhasil dikirim.');
        }
        $hasExistingSupportingDocument = filled($leaveRequest->supporting_document_id) && $disk->exists((string) $leaveRequest->supporting_document_id);
        if ($leaveRequest->type === 'sick' && ! $request->hasFile('supporting_document') && ! $hasExistingSupportingDocument) {
            $message = 'Surat pendukung wajib tersedia untuk pengajuan sakit.';
            return $this->leaveMutationFailure($request, ['supporting_document' => [$message]], $message);
        }
        if ($request->hasFile('supporting_document')) {
            $file = $request->file('supporting_document');
            $key = 'hris/leave-supporting/'.$employee->getKey().'/'.Str::ulid().'.'.($file->guessExtension() ?: 'bin');
            Storage::disk(config('filesystems.default', 's3'))->putFileAs(dirname($key), $file, basename($key), ['visibility' => 'private']);
            $data['supporting_document_id'] = $key;
        }
        unset($data['supporting_document']);
        try {
            $service->resubmit($leaveRequest, $employee, $data, $request->user()->getKey());
        } catch (OverlappingLeaveRequest $exception) {
            return $this->leaveMutationFailure($request, ['dates' => [$exception->getMessage()]], $exception->getMessage());
        }
        return $this->leaveMutationSuccess($request, route('workspace.hris.leave-requests'), 'Pengajuan berhasil dikirim ulang.');
    }

    private function leaveMutationSuccess(Request $request, string $redirectUrl, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect_url' => $redirectUrl]);
        }

        return redirect()->to($redirectUrl)->with('status', $message);
    }

    private function leaveMutationFailure(Request $request, array $errors, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) return response()->json(['message' => $message, 'errors' => $errors], 422);

        return back()->withInput()->withErrors($errors);
    }

    public function destroy(Request $request, LeaveRequestModel $leaveRequest): RedirectResponse
    {
        Gate::authorize('update', $leaveRequest);
        abort_unless($leaveRequest->status === 'draft', 404);
        $leaveRequest->delete();
        return redirect()->route('workspace.hris.leave-requests')->with('status', 'Draft pengajuan cuti/sakit berhasil dihapus.');
    }
}

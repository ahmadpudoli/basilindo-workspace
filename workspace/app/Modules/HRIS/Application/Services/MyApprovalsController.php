<?php

namespace App\Modules\HRIS\Application\Services;

use App\Http\Controllers\Controller;
use App\Modules\HRIS\Domain\Models\Claim;
use App\Modules\HRIS\Domain\Models\Employee;
use App\Modules\HRIS\Domain\Models\HrisWorkflowApprover;
use App\Modules\HRIS\Domain\Models\LeaveRequest;
use App\Modules\HRIS\Domain\Models\OvertimeRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class MyApprovalsController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->can('view_hris_approvals'), 403);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'period' => ['nullable', 'in:today,yesterday,last_7_days,last_30_days,month,last_month,year,last_year,custom'],
            'from' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d'],
            'to' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $search = trim((string) ($validated['q'] ?? ''));
        $period = $validated['period'] ?? 'month';
        $periodEnd = match ($period) {
            'yesterday' => now()->subDay()->endOfDay(),
            'last_month' => now()->subMonthNoOverflow()->endOfMonth(),
            'last_year' => now()->subYear()->endOfYear(),
            'custom' => \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $validated['to'])->endOfDay(),
            default => now()->endOfDay(),
        };
        $periodStart = match ($period) {
            'today' => now()->startOfDay(),
            'yesterday' => now()->subDay()->startOfDay(),
            'last_7_days' => now()->startOfDay()->subDays(6),
            'last_30_days' => now()->startOfDay()->subDays(29),
            'last_month' => now()->subMonthNoOverflow()->startOfMonth(),
            'year' => now()->startOfYear(),
            'last_year' => now()->subYear()->startOfYear(),
            'custom' => \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $validated['from'])->startOfDay(),
            default => now()->startOfMonth(),
        };
        $periodFrom = $periodStart->toDateString();
        $periodTo = $periodEnd->toDateString();
        $tab = in_array($request->query('tab'), ['leave', 'overtime', 'claims'], true) ? $request->query('tab') : 'leave';
        $perPage = in_array($request->integer('limit'), [10, 25, 50, 100], true) ? $request->integer('limit') : 10;
        $sort = in_array($request->query('sort'), ['request_number', 'employee', 'created_at'], true) ? $request->query('sort') : 'created_at';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $companyIds = $request->user()->companies()->pluck('companies.id');
        $managerEmployeeIds = Employee::query()
            ->where('user_id', $request->user()->getKey())
            ->whereIn('company_id', $companyIds)
            ->pluck('id');
        $approverCompanyIds = HrisWorkflowApprover::query()
            ->where('user_id', $request->user()->getKey())
            ->where('is_active', true)
            ->whereIn('company_id', $companyIds)
            ->get(['company_id', 'workflow_key', 'step'])
            ->groupBy(fn (HrisWorkflowApprover $assignment): string => $assignment->workflow_key.':'.$assignment->step)
            ->map(fn ($assignments) => $assignments->pluck('company_id')->unique()->values());

        $baseQueries = [
            'leave' => $this->leaveTasks($companyIds, $managerEmployeeIds, $approverCompanyIds->get('leave_sick:hr', collect()), (int) $request->user()->getKey()),
            'overtime' => $this->overtimeTasks($companyIds, $managerEmployeeIds, $approverCompanyIds->get('leave_sick:hr', collect()), (int) $request->user()->getKey()),
            'claims' => $this->claimTasks(
                $companyIds,
                $managerEmployeeIds,
                $approverCompanyIds->get('claim:finance', collect()),
                $approverCompanyIds->get('claim:final', collect()),
                (int) $request->user()->getKey(),
            ),
        ];

        foreach ($baseQueries as $baseQuery) {
            $baseQuery->whereRaw('COALESCE(revision_submitted_at, submitted_at, created_at)::date BETWEEN ? AND ?', [$periodFrom, $periodTo]);
        }

        $tabCounts = collect($baseQueries)->map(fn (Builder $query): int => (clone $query)->count())->all();
        $query = clone $baseQueries[$tab];
        if ($search !== '') {
            $query->where(function (Builder $match) use ($search): void {
                $pattern = '%'.$search.'%';
                $match->where('request_number', 'ilike', $pattern)
                    ->orWhereHas('employee', fn (Builder $employee) => $employee
                        ->where('full_name', 'ilike', $pattern)
                        ->orWhere('employee_number', 'ilike', $pattern));
            });
        }

        if ($sort === 'employee') {
            $query->orderBy(Employee::query()->select('full_name')->whereColumn('employees.id', $query->getModel()->getTable().'.employee_id'), $direction);
        } else {
            $query->orderBy($sort, $direction);
        }
        $query->orderBy('id');

        $metrics = $this->metrics($tab, clone $query);
        $items = $query->paginate($perPage)->withQueryString();
        $items->getCollection()->transform(function (object $item) use ($tab, $managerEmployeeIds, $approverCompanyIds): object {
            $currentStep = $this->currentStep($tab, $item, $managerEmployeeIds, $approverCompanyIds);
            $latestEvent = $item->approvalEvents->last();
            $item->setAttribute('my_approval_is_active', $currentStep !== null);
            $item->setAttribute('my_approval_step', $currentStep ?: $latestEvent?->step);
            $item->setAttribute('my_approval_action', $currentStep ? null : $latestEvent?->action);

            return $item;
        });
        $viewData = compact('tab', 'tabCounts', 'search', 'period', 'periodFrom', 'periodTo', 'perPage', 'sort', 'direction', 'metrics', 'items');

        if ($request->boolean('partial')) {
            return response()->json(['html' => view('modules.partials.hris-my-approvals-content', $viewData)->render()]);
        }

        return view('modules.hris-my-approvals', $viewData);
    }

    private function leaveTasks($companyIds, $managerEmployeeIds, $hrCompanyIds, int $userId): Builder
    {
        return LeaveRequest::query()->with(['employee.company', 'dates', 'approvalEvents' => fn ($events) => $events->where('actor_id', $userId)->whereIn('action', ['approve', 'reject', 'request_revision'])->whereIn('step', ['manager', 'hr'])])
            ->whereIn('company_id', $companyIds)
            ->where(function (Builder $tasks) use ($managerEmployeeIds, $hrCompanyIds): void {
                $tasks->where(fn (Builder $manager) => $manager->where('status', 'pending_manager')->whereIn('employee_id', $managerEmployeeIds))
                    ->orWhere(fn (Builder $hr) => $hr->where('status', 'pending_hr')->whereIn('company_id', $hrCompanyIds));
            })
            ->orWhere(fn (Builder $scope) => $scope->whereIn('company_id', $companyIds)->whereHas('approvalEvents', fn (Builder $events) => $events->where('actor_id', $userId)->whereIn('action', ['approve', 'reject', 'request_revision'])->whereIn('step', ['manager', 'hr'])));
    }

    private function overtimeTasks($companyIds, $managerEmployeeIds, $hrCompanyIds, int $userId): Builder
    {
        return OvertimeRequest::query()->with(['employee.company', 'entries', 'approvalEvents' => fn ($events) => $events->where('actor_id', $userId)->whereIn('action', ['approve', 'reject', 'request_revision'])->whereIn('step', ['manager', 'hr'])])->withCount('entries')
            ->whereIn('company_id', $companyIds)
            ->where(function (Builder $tasks) use ($managerEmployeeIds, $hrCompanyIds): void {
                $tasks->where(fn (Builder $manager) => $manager->where('status', 'pending_manager')->whereIn('employee_id', $managerEmployeeIds))
                    ->orWhere(fn (Builder $hr) => $hr->where('status', 'pending_hr')->whereIn('company_id', $hrCompanyIds));
            })
            ->orWhere(fn (Builder $scope) => $scope->whereIn('company_id', $companyIds)->whereHas('approvalEvents', fn (Builder $events) => $events->where('actor_id', $userId)->whereIn('action', ['approve', 'reject', 'request_revision'])->whereIn('step', ['manager', 'hr'])));
    }

    private function claimTasks($companyIds, $managerEmployeeIds, $financeCompanyIds, $finalCompanyIds, int $userId): Builder
    {
        return Claim::query()->with(['employee.company', 'expenseItems', 'approvalEvents' => fn ($events) => $events->where('actor_id', $userId)->whereIn('action', ['approve', 'reject', 'request_revision'])->whereIn('step', ['manager', 'finance', 'final'])])
            ->whereIn('company_id', $companyIds)
            ->where(function (Builder $tasks) use ($managerEmployeeIds, $financeCompanyIds, $finalCompanyIds): void {
                $tasks->where(fn (Builder $manager) => $manager->where('status', 'pending_manager')->whereIn('employee_id', $managerEmployeeIds))
                    ->orWhere(fn (Builder $finance) => $finance->where('status', 'pending_finance')->whereIn('company_id', $financeCompanyIds))
                    ->orWhere(fn (Builder $final) => $final->where('status', 'pending_final')->whereIn('company_id', $finalCompanyIds));
            })
            ->orWhere(fn (Builder $scope) => $scope->whereIn('company_id', $companyIds)->whereHas('approvalEvents', fn (Builder $events) => $events->where('actor_id', $userId)->whereIn('action', ['approve', 'reject', 'request_revision'])->whereIn('step', ['manager', 'finance', 'final'])));
    }

    private function metrics(string $tab, Builder $query): array
    {
        if ($tab === 'leave') {
            $pendingQuery = fn () => (clone $query)->whereIn('status', ['pending_manager', 'pending_hr']);
            return [
                'total' => (clone $query)->count(),
                'pending' => $pendingQuery()->count(),
                'rejected' => (clone $query)->where('status', 'rejected')->count(),
                'approved' => (clone $query)->where('status', 'approved')->count(),
                'approved_days' => (int) (clone $query)->where('status', 'approved')->sum('total_days'),
            ];
        }

        if ($tab === 'overtime') {
            $items = (clone $query)->setEagerLoads([])->get(['id', 'duration_minutes', 'status', 'entries_count']);
            $pending = $items->whereIn('status', ['pending_manager', 'pending_hr']);
            return [
                'total' => $items->count(),
                'pending' => $pending->count(),
                'pending_minutes' => (int) $pending->sum('duration_minutes'),
                'approved' => $items->where('status', 'approved')->count(),
                'approved_minutes' => (int) $items->where('status', 'approved')->sum('duration_minutes'),
                'rejected' => $items->where('status', 'rejected')->count(),
                'rejected_minutes' => (int) $items->where('status', 'rejected')->sum('duration_minutes'),
            ];
        }

        $items = (clone $query)->setEagerLoads([])->get(['id', 'type', 'currency', 'amount', 'paid_amount', 'payment_status', 'status']);
        $inProgressStatuses = ['submitted', 'pending_manager', 'pending_finance', 'pending_final', 'needs_revision'];
        $completedRows = $items->filter(fn ($item) => ($item->type === 'reimbursement' && $item->status === 'approved') || ($item->type === 'cash_advance' && $item->status === 'completed'));
        $amounts = static fn ($rows, string $column = 'amount') => $rows->groupBy('currency')->map(fn ($group, $currency) => ['currency' => $currency ?: 'IDR', 'amount' => (float) $group->sum($column)])->values();
        return [
            'total' => $items->count(),
            'in_progress' => $items->whereIn('status', $inProgressStatuses)->count(),
            'completed' => $completedRows->count(),
            'rejected' => $items->where('status', 'rejected')->count(),
            'pending_payment' => $items->where('type', 'reimbursement')->where('payment_status', 'pending_payment')->count(),
            'paid' => $items->where('type', 'reimbursement')->where('payment_status', 'paid')->count(),
            'total_amounts' => $amounts($items),
            'in_progress_amounts' => $amounts($items->whereIn('status', $inProgressStatuses)),
            'completed_amounts' => $amounts($completedRows),
            'rejected_amounts' => $amounts($items->where('status', 'rejected')),
            'pending_payment_amounts' => $amounts($items->where('type', 'reimbursement')->where('payment_status', 'pending_payment')),
            'paid_amounts' => $amounts($items->where('type', 'reimbursement')->where('payment_status', 'paid'), 'paid_amount'),
        ];
    }

    private function currentStep(string $tab, object $item, $managerEmployeeIds, $approverCompanyIds): ?string
    {
        if ($item->status === 'pending_manager' && $managerEmployeeIds->contains($item->employee?->manager_id)) return 'manager';
        if ($item->status === 'pending_hr' && $approverCompanyIds->get('leave_sick:hr', collect())->contains($item->company_id)) return 'hr';
        if ($tab === 'claims' && $item->status === 'pending_finance' && $approverCompanyIds->get('claim:finance', collect())->contains($item->company_id)) return 'finance';
        if ($tab === 'claims' && $item->status === 'pending_final' && $approverCompanyIds->get('claim:final', collect())->contains($item->company_id)) return 'final';

        return null;
    }

}

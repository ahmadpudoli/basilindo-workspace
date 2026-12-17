<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Core\Models\AuditLog;
use Core\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $this->authorizeAuditAccess();

        $defaultUntil = now()->toDateString();
        $defaultFrom = now()->startOfMonth()->toDateString();
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'module' => trim((string) $request->input('module', '')),
            'actor_id' => $request->integer('actor_id') ?: null,
            'from' => trim((string) $request->input('from', $defaultFrom)),
            'until' => trim((string) $request->input('until', $defaultUntil)),
        ];
        $period = $request->string('period')->toString() ?: ($filters['from'] === $defaultFrom && $filters['until'] === $defaultUntil ? 'month' : 'custom');
        $perPage = $request->integer('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
        $sortable = ['created_at', 'actor_id', 'module', 'action', 'device', 'ip_address'];
        $sort = in_array($request->string('sort')->toString(), $sortable, true) ? $request->string('sort')->toString() : 'created_at';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';

        $query = AuditLog::query()->with('actor')->orderBy($sort, $direction)->orderBy('id', 'desc');
        if ($filters['q'] !== '') {
            $query->where(fn ($builder) => $builder
                ->where('action', 'ilike', '%'.$filters['q'].'%')
                ->orWhere('module', 'ilike', '%'.$filters['q'].'%')
                ->orWhere('ip_address', 'ilike', '%'.$filters['q'].'%')
                ->orWhere('route_name', 'ilike', '%'.$filters['q'].'%'));
        }
        if ($filters['module'] !== '') $query->where('module', $filters['module']);
        if ($filters['actor_id']) $query->where('actor_id', $filters['actor_id']);
        if ($filters['from'] !== '') $query->whereDate('created_at', '>=', $filters['from']);
        if ($filters['until'] !== '') $query->whereDate('created_at', '<=', $filters['until']);

        $viewData = [
            'events' => $query->paginate($perPage)->withQueryString(),
            'filters' => $filters,
            'perPage' => $perPage,
            'sort' => $sort,
            'direction' => $direction,
            'period' => $period,
        ];
        if ($request->boolean('partial')) return response()->json(['html' => view('modules.partials.core-audit-log-table', $viewData)->render().view('modules.partials.core-audit-log-modals', $viewData)->render()]);
        $viewData += [
            'modules' => AuditLog::query()->whereNotNull('module')->distinct()->orderBy('module')->pluck('module'),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
        ];
        return view('modules.core.audit-log', $viewData);
    }

    private function authorizeAuditAccess(): void
    {
        abort_unless(auth()->user()?->hasRole('super_admin') || auth()->user()?->can('view_audit_trail'), 403);
    }
}

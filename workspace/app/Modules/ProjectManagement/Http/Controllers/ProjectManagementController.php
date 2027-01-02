<?php

namespace App\Modules\ProjectManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use App\Modules\ProjectManagement\Application\ProjectManagementVisibility;
use App\Modules\ProjectManagement\Application\ProjectRelationshipService;
use App\Modules\ProjectManagement\Domain\Models\ProjectNote;
use App\Modules\ProjectManagement\Domain\Models\Ticket;
use App\Modules\ProjectManagement\Domain\Models\TicketPriority;
use App\Modules\ProjectManagement\Domain\Models\TicketStatus;
use App\Modules\ProjectManagement\Domain\Models\TicketComment;
use Core\Models\User;
use Core\Models\Company;
use App\Modules\ProjectManagement\Domain\Models\Project;
use App\Modules\DocumentManagement\Domain\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectManagementController extends Controller
{
    private const RESOURCES = ['projects' => [Project::class, 'Project'], 'tickets' => [Ticket::class, 'Tugas'], 'notes' => [ProjectNote::class, 'Catatan'], 'statuses' => [TicketStatus::class, 'Status tugas'], 'priorities' => [TicketPriority::class, 'Prioritas tugas'], 'comments' => [TicketComment::class, 'Komentar Tugas']];
    public function index(ProjectManagementIndexRequest $request, string $resource, ProjectManagementVisibility $visibility): View|JsonResponse
    {
        [$model, $label] = $this->resource($resource);
        $this->authorizeResource($model);
        $filters = $request->validated();
        $columns = $this->columns($resource);
        $sort = in_array($filters['sort'] ?? '', array_keys($columns), true) ? $filters['sort'] : array_key_first($columns);
        $direction = ($filters['direction'] ?? '') === 'asc' ? 'asc' : 'desc';
        $perPage = in_array((int) ($filters['limit'] ?? 10), [10, 25, 50, 100], true) ? (int) ($filters['limit'] ?? 10) : 10;
        $query = $this->scopeListing($resource, $this->listingQuery($resource, $model::query(), $filters), $request->user(), $visibility);
        $records = $query->orderBy($sort, $direction)->orderByDesc($model::query()->getModel()->getQualifiedKeyName())->paginate($perPage)->appends($request->except('partial'));
        $records->setCollection($records->getCollection()->map(fn ($record) => [
            'id' => $record->getKey(), 'record' => $record, 'values' => $this->rowValues($resource, $record),
            'integration' => $record instanceof Project ? $this->projectIntegrationMetadata($record) : null,
            'can_update' => $this->canManageRecord($record, 'update'), 'can_delete' => $this->canManageRecord($record, 'delete'),
        ]));
        $projectKpis = null;
        if ($resource === 'projects') {
            $allProjects = $visibility->projects($request->user());
            $integratedProjects = (clone $allProjects)->where(function ($source): void {
                $source->where('source_system', 'ilike', 'odoo')->orWhere(fn ($legacy) => $legacy->where('is_integrated', true)->whereNull('source_system'));
            });
            $localProjects = (clone $allProjects)->where(function ($source): void {
                $source->whereNull('source_system')->orWhere('source_system', '');
            })->where(function ($integrated): void {
                $integrated->whereNull('is_integrated')->orWhere('is_integrated', false);
            });
            $projectKpis = [
                ['label' => 'Total project', 'value' => (clone $allProjects)->count(), 'context' => 'Seluruh project yang tersedia'],
                ['label' => 'Terintegrasi Odoo', 'value' => $integratedProjects->count(), 'context' => 'Data tersinkron dari Odoo'],
                ['label' => 'Data lokal', 'value' => $localProjects->count(), 'context' => 'Dikelola di Workspace'],
            ];
        }
        $options = $this->options($resource, $request->user());
        if ($resource === 'projects') {
            $options['companies'] = Company::query()->visibleTo($request->user())
                ->whereIn('companies.id', $visibility->projects($request->user())->select('company_id')->whereNotNull('company_id')->distinct())
                ->orderBy('name')->pluck('name', 'id');
        }
        if (in_array($resource, ['tickets', 'notes'], true)) {
            $projectOptions = $resource === 'tickets'
                ? $visibility->ticketProjects($request->user())
                : $visibility->projects($request->user());
            $options['projects'] = $projectOptions->orderBy('name')->pluck('name', 'id');
        }
        if ($resource === 'comments') {
            $options['tickets'] = $visibility->tickets($request->user())->with('project')->orderBy('name')->get()
                ->mapWithKeys(fn ($ticket) => [$ticket->getKey() => ($ticket->project?->name ? $ticket->project->name.' - ' : '').$ticket->name]);
        }
        $data = compact('resource', 'label', 'records', 'columns', 'sort', 'direction', 'perPage', 'filters', 'options', 'projectKpis');
        if ($request->boolean('partial')) {
            return response()->json(['html' => view('modules.project-management._resource-table-content', $data)->render()]);
        }
        return view('modules.project-management.resource-index', $data);
    }
    public function create(Request $request, string $resource, ProjectRelationshipService $relationships): View { [$model, $label] = $this->resource($resource); $this->authorizeResource($model, 'create'); return view('modules.project-management.resource-form', array_merge(['resource' => $resource, 'label' => $label], $this->formOptions($resource, $request->user(), null, $relationships))); }
    public function store(ProjectManagementResourceRequest $request, string $resource, AuditLogger $audit, ProjectRelationshipService $relationships): RedirectResponse
    {
        [$model, $label] = $this->resource($resource);
        $this->authorizeResource($model, 'create');
        $data = $request->validated();
        $relationshipData = $resource === 'projects' ? Arr::only($data, ['project_link_mode', 'client_company_id', 'crm_opportunity_id']) : [];
        $data = Arr::except($data, ['project_link_mode', 'client_company_id', 'crm_opportunity_id']);
        $assignees = $data['assignees'] ?? [];
        unset($data['assignees']);
        if ($resource === 'comments') { $data['user_id'] = auth()->id(); }
        $record = $resource === 'projects'
            ? DB::connection('pm')->transaction(function () use ($model, $data, $relationshipData, $relationships) {
                $project = $model::create($data);
                $relationships->sync($project, $relationshipData['project_link_mode'], $relationshipData['client_company_id'] ?? null, $relationshipData['crm_opportunity_id'] ?? null);
                return $project;
            })
            : $model::create($data);
        if ($record instanceof Project) {
            $audit->recordChange('project_management.project.relationships_updated', $record, ['client_company_id' => null, 'crm_opportunity_id' => null], $relationships->state($record), $record->company_id);
        }
        if ($resource === 'tickets') {
            $this->syncTicketAssigneesAndProjectMembers($record, $assignees, $audit);
            if ($assignees !== []) $audit->record('project_management.ticket.assignees_updated', $record, metadata: ['new_user_ids' => array_values($assignees)]);
        }
        return redirect()->route('workspace.pm.resource', $resource)->with('status', "$label berhasil dibuat.");
    }
    public function edit(Request $request, string $resource, string $id, ProjectRelationshipService $relationships, ProjectManagementVisibility $visibility): View { [$model, $label] = $this->resource($resource); $record = $model::query()->findOrFail($id); $this->authorizeRecord($record, 'update', $visibility); return view('modules.project-management.resource-form', array_merge(['resource' => $resource, 'label' => $label, 'record' => $record], $this->formOptions($resource, $request->user(), $record, $relationships))); }
    public function update(ProjectManagementResourceRequest $request, string $resource, string $id, AuditLogger $audit, ProjectRelationshipService $relationships, ProjectManagementVisibility $visibility): RedirectResponse
    {
        [$model, $label] = $this->resource($resource);
        $record = $model::query()->findOrFail($id);
        $this->authorizeRecord($record, 'update', $visibility);
        $data = $request->validated();
        if ($record instanceof Ticket || $record instanceof ProjectNote) unset($data['project_id']);
        $relationshipData = $record instanceof Project ? Arr::only($data, ['project_link_mode', 'client_company_id', 'crm_opportunity_id']) : [];
        $data = Arr::except($data, ['project_link_mode', 'client_company_id', 'crm_opportunity_id']);
        $relationshipBefore = $record instanceof Project ? $relationships->state($record) : [];
        if ($record instanceof Project) {
            unset($data['company_id']);

            if ((bool) $record->is_integrated || filled($record->source_system)) {
                $data = Arr::only($data, ['description', 'ticket_prefix', 'color', 'start_date', 'end_date']);
            }
        }
        $assignees = $data['assignees'] ?? [];
        $previousAssignees = $resource === 'tickets' ? $record->assignees()->allRelatedIds()->map(fn ($id) => (string) $id)->sort()->values()->all() : [];
        unset($data['assignees']);
        if ($record instanceof Project) {
            DB::connection('pm')->transaction(function () use ($record, $data, $relationshipData, $relationships): void {
                $record->update($data);
                if (! ((bool) $record->is_integrated || filled($record->source_system))) {
                    $relationships->sync($record, $relationshipData['project_link_mode'], $relationshipData['client_company_id'] ?? null, $relationshipData['crm_opportunity_id'] ?? null);
                }
            });
            $relationshipAfter = $relationships->state($record);
            if ($relationshipBefore !== $relationshipAfter) {
                $audit->recordChange('project_management.project.relationships_updated', $record, $relationshipBefore, $relationshipAfter, $record->company_id);
            }
        } else {
            $record->update($data);
        }
        if ($resource === 'tickets') {
            $this->syncTicketAssigneesAndProjectMembers($record, $assignees, $audit);
            $nextAssignees = collect($assignees)->map(fn ($id) => (string) $id)->sort()->values()->all();
            if ($previousAssignees !== $nextAssignees) $audit->recordChange('project_management.ticket.assignees_updated', $record, ['user_ids' => $previousAssignees], ['user_ids' => $nextAssignees]);
        }
        return redirect()->route('workspace.pm.resource', $resource)->with('status', "$label berhasil diperbarui.");
    }
    public function destroy(string $resource, string $id, ProjectManagementVisibility $visibility): RedirectResponse { [$model, $label] = $this->resource($resource); $record = $model::query()->findOrFail($id); $this->authorizeRecord($record, 'delete', $visibility); $record->delete(); return back()->with('status', "$label dihapus."); }
    public function showProject(string $id): View
    {
        $canViewDocuments = auth()->user()->hasRole('super_admin') || auth()->user()->can('view_document');
        $relations = ['company', 'members', 'tickets.creator', 'tickets.status', 'tickets.priority', 'tickets.assignees', 'tickets.comments.user', 'notes.creator'];
        if ($canViewDocuments) {
            $relations[] = 'documents.documentType';
            $relations[] = 'documents.currentVersion';
        }

        $project = Project::query()->with($relations)->findOrFail($id);
        Gate::authorize('view', $project);

        $documents = $canViewDocuments
            ? $project->documents->filter(fn (Document $document): bool => Gate::allows('view', $document))->values()
            : collect();

        return view('modules.project-management.project-detail', [
            'project' => $project,
            'documents' => $documents,
            'canViewDocuments' => $canViewDocuments,
            'canUploadDocuments' => Gate::allows('create', Document::class),
            'canCreateTickets' => Gate::allows('create', Ticket::class),
            'canCreateNotes' => auth()->user()->hasRole('super_admin') || auth()->user()->can('create_note'),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'statuses' => TicketStatus::query()->orderBy('sort_order')->get(['id', 'name', 'color', 'is_completed']),
            'priorities' => TicketPriority::query()->orderBy('sort_order')->get(['id', 'name', 'color']),
        ]);
    }

    private function syncTicketAssigneesAndProjectMembers(Ticket $ticket, array $assignees, AuditLogger $audit): void
    {
        $ticket->assignees()->sync($assignees);
        if ($assignees === []) return;
        $project = $ticket->project;
        $before = $project->members()->allRelatedIds()->map(fn ($id) => (string) $id)->sort()->values()->all();
        $project->members()->syncWithoutDetaching($assignees);
        $after = $project->members()->allRelatedIds()->map(fn ($id) => (string) $id)->sort()->values()->all();
        if ($before !== $after) $audit->recordChange('project_management.project.members_updated', $project, ['user_ids' => $before], ['user_ids' => $after], $project->company_id);
    }

    public function createProjectTicket(Request $request, string $id, AuditLogger $audit): JsonResponse
    {
        $project = Project::query()->findOrFail($id);
        Gate::authorize('view', $project);
        Gate::authorize('create', Ticket::class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:10000'],
            'ticket_status_id' => ['nullable', 'integer', 'exists:pm.ticket_statuses,id'], 'priority_id' => ['nullable', 'integer', 'exists:pm.ticket_priorities,id'],
            'due_date' => ['nullable', 'date'], 'assignees' => ['nullable', 'array'],
            'assignees.*' => ['integer', 'distinct', Rule::exists('core.users', 'id')],
        ]);
        $assignees = $data['assignees'] ?? [];
        unset($data['assignees']);
        $ticket = $project->tickets()->create($data);
        $this->syncTicketAssigneesAndProjectMembers($ticket, $assignees, $audit);
        return $this->projectDetailMutationResponse($request, $project, 'Tugas berhasil ditambahkan.');
    }

    public function updateProjectTicket(Request $request, string $id, string $ticketId, AuditLogger $audit): JsonResponse
    {
        $project = Project::query()->findOrFail($id);
        $ticket = $project->tickets()->findOrFail($ticketId);
        Gate::authorize('update', $ticket);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:10000'],
            'priority_id' => ['nullable', 'integer', 'exists:pm.ticket_priorities,id'], 'due_date' => ['nullable', 'date'],
            'assignees' => ['nullable', 'array'], 'assignees.*' => ['integer', 'distinct', Rule::exists('core.users', 'id')],
        ]);
        $assignees = $data['assignees'] ?? [];
        unset($data['assignees']);
        $ticket->update($data);
        $this->syncTicketAssigneesAndProjectMembers($ticket, $assignees, $audit);
        return $this->projectDetailMutationResponse($request, $project, 'Tugas berhasil diperbarui.');
    }

    public function deleteProjectTicket(Request $request, string $id, string $ticketId): JsonResponse
    {
        $project = Project::query()->findOrFail($id);
        $ticket = $project->tickets()->findOrFail($ticketId);
        Gate::authorize('delete', $ticket);
        $ticket->delete();
        return $this->projectDetailMutationResponse($request, $project, 'Tugas dihapus.');
    }

    public function updateTicketStatus(Request $request, string $id, string $ticketId): JsonResponse
    {
        $project = Project::query()->findOrFail($id);
        $ticket = $project->tickets()->findOrFail($ticketId);
        Gate::authorize('changeStatus', $ticket);
        $data = $request->validate(['ticket_status_id' => ['required', 'integer', 'exists:pm.ticket_statuses,id']]);
        $ticket->update($data);
        return $this->projectDetailMutationResponse($request, $project, 'Status tugas diperbarui.');
    }

    public function createProjectComment(Request $request, string $id, string $ticketId): JsonResponse
    {
        $project = Project::query()->findOrFail($id);
        $ticket = $project->tickets()->findOrFail($ticketId);
        Gate::authorize('comment', $ticket);
        $data = $request->validate(['comment' => ['required', 'string', 'max:10000']]);
        $ticket->comments()->create(['user_id' => $request->user()->getKey(), 'comment' => $data['comment']]);
        return $this->projectDetailMutationResponse($request, $project, 'Komentar ditambahkan.');
    }

    public function createProjectNote(Request $request, string $id): JsonResponse
    {
        $project = Project::query()->findOrFail($id);
        Gate::authorize('view', $project);
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->can('create_note'), 403);
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'content' => ['required', 'string', 'max:20000'], 'note_date' => ['nullable', 'date']]);
        $project->notes()->create($data);
        return $this->projectDetailMutationResponse($request, $project, 'Catatan berhasil ditambahkan.');
    }

    public function deleteProjectComment(Request $request, string $id, string $commentId): JsonResponse
    {
        $project = Project::query()->findOrFail($id);
        Gate::authorize('view', $project);
        $comment = TicketComment::query()->whereHas('ticket', fn ($query) => $query->where('project_id', $project->getKey()))->findOrFail($commentId);
        abort_unless((int) $comment->user_id === (int) $request->user()->getKey() && ($request->user()->hasRole('super_admin') || $request->user()->can('delete_comment')), 403);
        $comment->delete();
        return $this->projectDetailMutationResponse($request, $project, 'Komentar dihapus.');
    }

    public function deleteProjectNote(Request $request, string $id, string $noteId): JsonResponse|RedirectResponse
    {
        $project = Project::query()->findOrFail($id);
        Gate::authorize('view', $project);
        $this->authorizeResource(ProjectNote::class, 'delete');
        $note = $project->notes()->findOrFail($noteId);
        $note->delete();
        if ($request->expectsJson() || $request->header('X-Workspace-Project-Detail') === 'true') {
            return response()->json(['message' => 'Catatan dihapus.', 'deleted_note_id' => $note->getKey()]);
        }
        return redirect()->route('workspace.pm.project.show', $project)->with('status', 'Catatan dihapus.');
    }

    private function projectDetailMutationResponse(Request $request, Project $project, string $message): JsonResponse
    {
        $project->load(['tickets.creator', 'tickets.status', 'tickets.priority', 'tickets.assignees', 'tickets.comments.user', 'notes.creator', 'members']);
        $user = $request->user();
        $canViewDocuments = $user->hasRole('super_admin') || $user->can('view_document');
        $documents = collect();
        if ($canViewDocuments) {
            $project->load(['documents.documentType', 'documents.currentVersion']);
            $documents = $project->documents->filter(fn (Document $document): bool => Gate::allows('view', $document))->values();
        }
        $data = [
            'project' => $project,
            'documents' => $documents,
            'canViewDocuments' => $canViewDocuments,
            'canUploadDocuments' => Gate::allows('create', Document::class),
            'canCreateTickets' => Gate::allows('create', Ticket::class),
            'canCreateNotes' => $user->hasRole('super_admin') || $user->can('create_note'),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'statuses' => TicketStatus::query()->orderBy('sort_order')->get(['id', 'name', 'color', 'is_completed']),
            'priorities' => TicketPriority::query()->orderBy('sort_order')->get(['id', 'name', 'color']),
        ];
        return response()->json([
            'message' => $message,
            'tasks_html' => view('modules.project-management._project-tasks-panel', $data)->render(),
            'documents_html' => view('modules.project-management._project-documents-panel', $data)->render(),
            'notes_html' => view('modules.project-management._project-notes-panel', $data)->render(),
            'members_html' => view('modules.project-management._project-members-content', ['project' => $project, 'users' => $data['users']])->render(),
        ]);
    }
    public function addMember(Request $request, string $id, AuditLogger $audit): RedirectResponse|JsonResponse
    {
        $project = Project::query()->findOrFail($id);
        Gate::authorize('update', $project);
        $data = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['required', 'integer', 'distinct', Rule::exists('core.users', 'id')],
        ]);
        $before = $project->members()->allRelatedIds()->map(fn ($memberId) => (string) $memberId)->sort()->values()->all();
        $project->members()->syncWithoutDetaching($data['user_ids']);
        $after = $project->members()->allRelatedIds()->map(fn ($memberId) => (string) $memberId)->sort()->values()->all();
        $addedUserIds = array_values(array_diff($after, $before));
        if ($addedUserIds !== []) $audit->recordChange('project_management.project.members_updated', $project, ['user_ids' => $before], ['user_ids' => $after], $project->company_id);
        $message = count($addedUserIds) === 1 ? '1 anggota project ditambahkan.' : count($addedUserIds).' anggota project ditambahkan.';
        return $this->memberMutationResponse($request, $project, $message);
    }
    public function removeMember(Request $request, string $id, string $userId, AuditLogger $audit): RedirectResponse|JsonResponse
    {
        $project = Project::query()->findOrFail($id);
        Gate::authorize('update', $project);
        if ((int) $userId === (int) $request->user()->getKey()) {
            $message = 'Anda tidak dapat mengeluarkan diri sendiri dari anggota project.';
            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->withErrors(['user_id' => $message]);
        }
        $isAssignedToProjectTask = DB::connection('pm')->table('ticket_users')
            ->join('tickets', 'tickets.id', '=', 'ticket_users.ticket_id')
            ->where('tickets.project_id', $project->getKey())
            ->where('ticket_users.user_id', $userId)
            ->whereNull('tickets.deleted_at')
            ->exists();
        if ($isAssignedToProjectTask) {
            $message = 'Anggota ini masih ditugaskan pada tugas di project. Hapus penugasannya terlebih dahulu sebelum mengeluarkan anggota.';
            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->withErrors(['user_id' => $message]);
        }
        $before = $project->members()->allRelatedIds()->map(fn ($memberId) => (string) $memberId)->sort()->values()->all();
        $project->members()->detach($userId);
        $after = $project->members()->allRelatedIds()->map(fn ($memberId) => (string) $memberId)->sort()->values()->all();
        if ($before !== $after) $audit->recordChange('project_management.project.members_updated', $project, ['user_ids' => $before], ['user_ids' => $after], $project->company_id);
        return $this->memberMutationResponse($request, $project, 'Anggota project dikeluarkan.');
    }
    private function memberMutationResponse(Request $request, Project $project, string $message): RedirectResponse|JsonResponse
    {
        if (! $request->expectsJson()) return back()->with('status', $message);
        $project->load('members');
        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);
        return response()->json([
            'html' => view('modules.project-management._project-members-content', compact('project', 'users'))->render(),
            'message' => $message,
        ]);
    }
    private function resource(string $resource): array { abort_unless(isset(self::RESOURCES[$resource]), 404); return self::RESOURCES[$resource]; }
    private function authorizeResource(string $model, string $ability = 'viewAny'): void
    {
        if (in_array($model, [Project::class, Ticket::class], true)) {
            Gate::authorize($ability, $model);
            return;
        }

        $user = auth()->user();
        abort_unless($user && ($user->hasRole('super_admin') || $user->can($this->resourcePermission($model, $ability))), 403);
    }

    private function authorizeRecord(object $record, string $ability, ProjectManagementVisibility $visibility): void
    {
        if ($record instanceof Project || $record instanceof Ticket) {
            Gate::authorize($ability, $record);
            return;
        }

        $this->authorizeResource($record::class, $ability);
        $user = auth()->user();
        $inScope = match (true) {
            $record instanceof ProjectNote => $visibility->projects($user)->whereKey($record->project_id)->exists(),
            $record instanceof TicketComment => $visibility->tickets($user)->whereKey($record->ticket_id)->exists(),
            default => true,
        };
        abort_unless($inScope, 404);
    }

    private function resourcePermission(string $model, string $ability): string
    {
        $resource = match ($model) {
            ProjectNote::class => 'note',
            TicketComment::class => 'comment',
            TicketStatus::class, TicketPriority::class => 'ticket',
            default => abort(404),
        };
        $permissionAbility = $ability === 'viewAny' ? 'view_any' : $ability;
        return $permissionAbility.'_'.$resource;
    }

    private function scopeListing(string $resource, $query, User $user, ProjectManagementVisibility $visibility)
    {
        if (in_array($resource, ['projects', 'notes'], true)) {
            return $query->whereIn($resource === 'projects' ? 'id' : 'project_id', $visibility->projects($user)->select('id'));
        }

        if ($resource === 'tickets') {
            return $query->whereIn('id', $visibility->tickets($user)->select('id'));
        }

        if ($resource === 'comments') {
            return $query->whereIn('ticket_id', $visibility->tickets($user)->select('id'));
        }

        return $query;
    }

    private function formOptions(string $resource, \Core\Models\User $user, ?object $record = null, ?ProjectRelationshipService $relationships = null): array
    {
        return match ($resource) {
            'projects' => array_merge(['companies' => $this->projectCompanyOptions($user, $record)], $relationships?->formOptions($user, $record instanceof Project ? $record : null) ?? []),
            'tickets' => ['projects' => $this->activeProjectOptions($user, $record), 'statuses' => TicketStatus::query()->orderBy('sort_order')->pluck('name', 'id'), 'priorities' => TicketPriority::query()->orderBy('sort_order')->pluck('name', 'id'), 'users' => User::query()->orderBy('name')->get(['id', 'name', 'email'])->keyBy('id')],
            'notes' => ['projects' => $this->activeProjectOptions($user, $record)],
            'comments' => ['tickets' => $this->activeTicketOptions($user, $record)],
            default => [],
        };
    }

    private function projectCompanyOptions(\Core\Models\User $user, ?object $record): array
    {
        $companies = Company::query()->operationalFor($user)->orderBy('name')->get();
        if ($record instanceof Project && $record->company && ! $companies->contains('id', $record->company_id)) $companies->push($record->company);
        return $companies->sortBy('name')->pluck('name', 'id')->all();
    }

    private function activeProjectOptions(\Core\Models\User $user, ?object $record): \Illuminate\Database\Eloquent\Collection
    {
        $activeCompanyIds = Company::query()->operationalFor($user)->pluck('companies.id');
        $projects = Project::query()->with([
            'company:id,name',
            'parties' => fn ($query) => $query->where('role', 'client')->with('company:id,name'),
        ])->whereIn('company_id', $activeCompanyIds);
        if (($record instanceof Ticket || $record instanceof ProjectNote) && $record->project_id) $projects->orWhere('id', $record->project_id);
        return $projects->orderBy('name')->get()->keyBy('id');
    }

    private function activeTicketOptions(\Core\Models\User $user, ?object $record): \Illuminate\Database\Eloquent\Collection
    {
        $activeCompanyIds = Company::query()->operationalFor($user)->pluck('companies.id');
        $activeProjectIds = Project::query()->whereIn('company_id', $activeCompanyIds)->select('id');
        $tickets = Ticket::query()
            ->whereIn('project_id', $activeProjectIds)
            ->whereIn('id', DB::connection('pm')->table('ticket_users')->where('user_id', $user->getKey())->select('ticket_id'));
        if ($record instanceof TicketComment) $tickets->orWhereKey($record->ticket_id);

        return $tickets->with([
            'creator:id,name',
            'status:id,name,color',
            'priority:id,name',
            'project.company:id,name',
            'project.parties' => fn ($query) => $query->where('role', 'client')->orderByDesc('is_primary')->with('company:id,name'),
        ])->orderBy('name')->get();
    }

    private function options(string $resource, \Core\Models\User $user): array
    {
        return match ($resource) {
            'projects' => ['companies' => Company::query()->operationalFor($user)->orderBy('name')->pluck('name', 'id')],
            'tickets' => ['projects' => Project::query()->orderBy('name')->pluck('name', 'id'), 'statuses' => TicketStatus::query()->orderBy('sort_order')->pluck('name', 'id'), 'priorities' => TicketPriority::query()->orderBy('sort_order')->pluck('name', 'id'), 'users' => User::query()->orderBy('name')->pluck('name', 'id')],
            'notes' => ['projects' => Project::query()->orderBy('name')->pluck('name', 'id')],
            'comments' => ['tickets' => Ticket::query()->with('project')->orderBy('name')->get()->mapWithKeys(fn ($ticket) => [$ticket->getKey() => ($ticket->project?->name ? $ticket->project->name.' · ' : '').$ticket->name])],
            'statuses' => ['projects' => Project::query()->orderBy('name')->pluck('name', 'id')],
            default => [],
        };
    }
    private function columns(string $resource): array
    {
        return match ($resource) {
            'projects' => ['project_number' => 'Nomor project', 'name' => 'Nama project', 'company_id' => 'Perusahaan', 'source_system' => 'Sumber data', 'ticket_prefix' => 'Prefix tugas', 'start_date' => 'Mulai', 'end_date' => 'Selesai', 'last_synced_at' => 'Sinkronisasi terakhir'],
            'tickets' => ['name' => 'Nama tugas', 'uuid' => 'Kode tugas', 'project_id' => 'Project', 'created_by' => 'Pembuat', 'ticket_status_id' => 'Status', 'priority_id' => 'Prioritas', 'due_date' => 'Tenggat'],
            'notes' => ['title' => 'Judul', 'project_id' => 'Project', 'note_date' => 'Tanggal', 'created_by' => 'Pembuat'],
            'comments' => ['ticket_id' => 'Tugas', 'user_id' => 'Pengguna', 'comment' => 'Komentar', 'created_at' => 'Dibuat'],
            'statuses' => ['name' => 'Nama status', 'color' => 'Warna', 'is_completed' => 'Status selesai', 'sort_order' => 'Urutan'],
            'priorities' => ['name' => 'Nama prioritas', 'color' => 'Warna', 'sort_order' => 'Urutan'],
            default => [],
        };
    }
    private function listingQuery(string $resource, $query, array $filters)
    {
        $query->when(filled($filters['q'] ?? null), function ($builder) use ($resource, $filters): void {
            $search = '%'.$filters['q'].'%';
            $builder->where(function ($nested) use ($resource, $search): void {
                foreach (match ($resource) { 'projects' => ['project_number', 'name', 'ticket_prefix'], 'tickets' => ['name', 'uuid'], 'notes' => ['title', 'content'], 'comments' => ['comment'], default => ['name'] } as $column) $nested->orWhere($column, 'ilike', $search);
            });
        });
        if ($resource === 'projects' && filled($filters['company_id'] ?? null)) $query->where('company_id', $filters['company_id']);
        if ($resource === 'projects' && ($filters['integration_source'] ?? '') === 'odoo') {
            $query->where(function ($source): void {
                $source->where('source_system', 'ilike', 'odoo')->orWhere(fn ($legacy) => $legacy->where('is_integrated', true)->whereNull('source_system'));
            });
        }
        if ($resource === 'projects' && ($filters['integration_source'] ?? '') === 'local') {
            $query->where(function ($source): void {
                $source->whereNull('source_system')->orWhere('source_system', '');
            })->where(function ($integrated): void {
                $integrated->whereNull('is_integrated')->orWhere('is_integrated', false);
            });
        }
        if (in_array($resource, ['tickets', 'notes'], true) && filled($filters['project_id'] ?? null)) $query->where('project_id', $filters['project_id']);
        if ($resource === 'comments' && filled($filters['ticket_id'] ?? null)) $query->where('ticket_id', $filters['ticket_id']);
        if ($resource === 'tickets' && filled($filters['ticket_status_id'] ?? null)) $query->where('ticket_status_id', $filters['ticket_status_id']);
        if ($resource === 'tickets' && filled($filters['priority_id'] ?? null)) $query->where('priority_id', $filters['priority_id']);
        if (in_array($resource, ['projects', 'tickets', 'notes'], true)) {
            $dateColumn = $resource === 'projects' ? 'start_date' : ($resource === 'tickets' ? 'due_date' : 'note_date');
            $query->when(filled($filters['date_from'] ?? null), fn ($builder) => $builder->whereDate($dateColumn, '>=', $filters['date_from']));
            $query->when(filled($filters['date_to'] ?? null), fn ($builder) => $builder->whereDate($dateColumn, '<=', $filters['date_to']));
        }
        return match ($resource) {
            'projects' => $query->with('company'), 'tickets' => $query->with(['project', 'creator', 'status', 'priority']), 'notes' => $query->with(['project', 'creator']),
            'comments' => $query->with(['ticket.project', 'user']), default => $query,
        };
    }
    private function rowValues(string $resource, object $record): array
    {
        return match ($resource) {
            'projects' => [$record->project_number ?: '—', $record->name, $record->company?->name ?: '—', $this->projectIntegrationMetadata($record)['source_label'], $record->ticket_prefix ?: '—', $this->displayDate($record->start_date), $this->displayDate($record->end_date), $this->displaySyncTime($this->projectIntegrationMetadata($record)['last_synced_at'])],
            'tickets' => [$record->name, $record->uuid, $record->project?->name ?: '—', $record->creator?->name ?: '—', $record->status?->name ?: 'Belum diatur', $record->priority?->name ?: 'Belum diatur', $this->displayDate($record->due_date)],
            'notes' => [$record->title, $record->project?->name ?: '—', $this->displayDate($record->note_date), $record->creator?->name ?: '—'],
            'comments' => [$record->ticket?->name ?: '—', $record->user?->name ?: '—', $record->comment, $record->created_at instanceof \DateTimeInterface ? $record->created_at->format('d/m/Y H:i') : ($record->created_at ?: '—')],
            'statuses' => [$record->name, $record->color ?: '—', $record->is_completed ? 'Selesai' : 'Belum selesai', $record->sort_order],
            'priorities' => [$record->name, $record->color ?: '—', $record->sort_order],
            default => [],
        };
    }
    private function displayDate(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) return $value->format('d/m/Y');
        if (! filled($value)) return '—';
        return (string) $value;
    }
    private function projectIntegrationMetadata(Project $project): array
    {
        $sourceSystem = trim((string) ($project->source_system ?? ''));
        $integrated = (bool) ($project->is_integrated ?? false) || $sourceSystem !== '';
        $sourceLabel = ! $integrated ? 'Lokal' : (strtolower($sourceSystem) === 'odoo' || $sourceSystem === '' ? 'Odoo' : ucfirst($sourceSystem));

        return [
            'integrated' => $integrated,
            'source_label' => $sourceLabel,
            'external_id' => $integrated && filled($project->external_id ?? null) ? (string) $project->external_id : null,
            'last_synced_at' => $integrated ? $project->last_synced_at : null,
        ];
    }
    private function displaySyncTime(mixed $value): string
    {
        if (! filled($value)) return '—';
        return $value instanceof \DateTimeInterface ? $value->format('d/m/Y H:i') : \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i');
    }
    private function canManageRecord(object $record, string $ability): bool
    {
        if ($record instanceof Project || $record instanceof Ticket) return Gate::allows($ability, $record);
        $user = auth()->user();
        return $user && ($user->hasRole('super_admin') || $user->can($this->resourcePermission($record::class, $ability)));
    }
    public function board(ProjectManagementVisibility $visibility): View { Gate::authorize('viewAny', Ticket::class); $tickets = $visibility->tickets(request()->user())->with(['project', 'status', 'priority'])->orderBy('due_date')->get()->groupBy(fn ($ticket) => $ticket->status?->name ?: 'Tanpa status'); return view('modules.project-management.board', compact('tickets')); }
    public function timeline(ProjectManagementVisibility $visibility): View { Gate::authorize('viewAny', Ticket::class); $tickets = $visibility->tickets(request()->user())->with(['project', 'creator', 'status'])->whereNotNull('due_date')->orderBy('due_date')->paginate(30); return view('modules.project-management.timeline', compact('tickets')); }
}

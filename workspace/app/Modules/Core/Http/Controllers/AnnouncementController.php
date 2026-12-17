<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\AnnouncementBodySanitizer;
use App\Modules\Core\Application\Services\AnnouncementVisibility;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use App\Modules\Core\Domain\Models\Announcement;
use App\Modules\Core\Domain\Models\AnnouncementUserState;
use Core\Models\Company;
use Core\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Carbon\CarbonImmutable;

class AnnouncementController extends Controller
{
    public function history(Request $request, AnnouncementVisibility $visibility): View|\Illuminate\Http\JsonResponse
    {
        $perPage = in_array((int) $request->query('per_page', 10), [10, 25, 50, 100], true) ? (int) $request->query('per_page', 10) : 10;
        $viewData = [
            'announcements' => $visibility->historyFor($request->user(), $perPage),
            'accessibleModules' => $visibility->accessibleModulesFor($request->user()),
            'perPage' => $perPage,
        ];

        if ($request->query('partial') === '1') {
            return response()->json(['html' => view('modules.core.announcements-history', $viewData)->render()]);
        }

        return view('modules.core.announcements-history', $viewData);
    }

    public function index(Request $request): View|\Illuminate\Http\JsonResponse
    {
        $this->authorizePermission('view_announcements');
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['draft', 'published', 'archived'])],
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
            'sort' => ['nullable', Rule::in(['title', 'status', 'priority', 'starts_at', 'ends_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
        $perPage = (int) ($filters['per_page'] ?? 10);
        $sort = $filters['sort'] ?? 'starts_at';
        $direction = $filters['direction'] ?? 'desc';
        $search = trim((string) ($filters['search'] ?? ''));
        $announcements = Announcement::query()->with('targets')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $matching) => $matching->whereRaw('LOWER(title) LIKE ?', ['%'.mb_strtolower($search).'%'])->orWhereRaw('LOWER(body) LIKE ?', ['%'.mb_strtolower($search).'%'])) )
            ->when(filled($filters['status'] ?? null), fn (Builder $query) => $query->where('status', $filters['status']))
            ->orderBy($sort, $direction)->paginate($perPage)->withQueryString();

        $targets = $announcements->getCollection()->flatMap(fn (Announcement $announcement) => $announcement->targets);
        $companyIds = $targets->where('audience_type', 'company')->pluck('audience_value')->filter()->unique();
        $roleIds = $targets->where('audience_type', 'role')->pluck('audience_value')->filter()->unique();
        $companyTargets = Company::query()->whereIn('id', $companyIds)->pluck('name', 'id');
        $roleTargets = Role::query()->whereIn('id', $roleIds)->pluck('name', 'id');
        $audienceLabels = $announcements->getCollection()->mapWithKeys(function (Announcement $announcement) use ($companyTargets, $roleTargets): array {
            $roleValues = $announcement->targets->where('audience_type', 'role')->pluck('audience_value');
            $companyValues = $announcement->targets->where('audience_type', 'company')->pluck('audience_value');
            $moduleValues = $announcement->targets->where('audience_type', 'module')->pluck('audience_value');
            $userLabel = $announcement->user_scope === 'all'
                ? 'Semua pengguna'
                : 'Role: '.$roleValues->map(fn ($value) => $roleTargets[$value] ?? 'Role tidak tersedia')->join(', ');
            $locationLabel = $announcement->location_scope === 'dashboard'
                ? 'Dashboard'
                : 'Modul: '.$moduleValues->map(fn ($value) => AnnouncementVisibility::MODULES[$value] ?? 'Modul tidak tersedia')->join(', ');
            $companyLabel = $announcement->company_scope === 'all'
                ? 'Semua perusahaan'
                : 'Perusahaan: '.$companyValues->map(fn ($value) => $companyTargets[$value] ?? 'Perusahaan tidak tersedia')->join(', ');

            return [$announcement->getKey() => implode(' · ', [$userLabel, $locationLabel, $companyLabel])];
        });

        $viewData = compact('announcements', 'sort', 'direction', 'perPage', 'audienceLabels');
        if ($request->query('partial') === '1') {
            return response()->json(['html' => view('modules.core.announcements-table-ajax', $viewData)->render()]);
        }

        return view('modules.core.announcements-index', $viewData);
    }

    public function create(): View
    {
        $this->authorizePermission('create_announcements');
        return view('modules.core.announcements-form', $this->formOptions());
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorizePermission('create_announcements');
        $data = $this->validatedData($request);
        $targetValues = $data['target_values'];
        unset($data['target_values']);
        $announcement = DB::connection('core')->transaction(function () use ($data, $targetValues): Announcement {
            $announcement = Announcement::create([...$data, 'author_id' => auth()->id()]);
            $this->syncTargets($announcement, $targetValues);

            return $announcement;
        });
        $audit->record('core.announcement.created', $announcement, metadata: ['user_scope' => $announcement->user_scope, 'location_scope' => $announcement->location_scope, 'company_scope' => $announcement->company_scope, 'target_count' => collect($targetValues)->sum(fn ($values) => count($values)), 'status' => $announcement->status]);

        return redirect()->route('workspace.settings.announcements')->with('status', 'Pengumuman berhasil dibuat.');
    }

    public function edit(Announcement $announcement): View
    {
        $this->authorizePermission('update_announcements');
        return view('modules.core.announcements-form', [...$this->formOptions($announcement), 'announcement' => $announcement]);
    }

    public function update(Request $request, Announcement $announcement, AuditLogger $audit): RedirectResponse
    {
        $this->authorizePermission('update_announcements');
        $before = $this->auditSnapshot($announcement);
        $data = $this->validatedData($request);
        $targetValues = $data['target_values'];
        unset($data['target_values']);
        DB::connection('core')->transaction(function () use ($announcement, $data, $targetValues): void {
            $announcement->update($data);
            $this->syncTargets($announcement, $targetValues);
        });
        $audit->recordChange('core.announcement.updated', $announcement, $before, $this->auditSnapshot($announcement));

        return redirect()->route('workspace.settings.announcements')->with('status', 'Pengumuman berhasil diperbarui.');
    }

    public function archive(Announcement $announcement, AuditLogger $audit): RedirectResponse
    {
        $this->authorizePermission('delete_announcements');
        $before = $announcement->status;
        $announcement->update(['status' => 'archived']);
        $audit->recordChange('core.announcement.archived', $announcement, ['status' => $before], ['status' => 'archived']);

        return back()->with('status', 'Pengumuman berhasil diarsipkan.');
    }

    public function state(Request $request, Announcement $announcement, AnnouncementVisibility $visibility, AuditLogger $audit, ?string $context = null): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $user = $request->user();
        $context = $context === 'dashboard' ? null : $context;
        if ($context !== null) {
            $permission = match ($context) {
                'company' => 'access_company', 'crm' => 'access_crm', 'project-management' => 'access_project_management',
                'documents' => 'access_documents', 'hris' => 'access_hris', 'core' => 'access_settings', default => null,
            };
            abort_unless($user->hasRole('super_admin') || ($permission && $user->can($permission)), 403);
            abort_unless($context === 'core' || app(\App\Modules\Core\Application\Services\WorkspaceModuleRegistry::class)->isEnabled($context), 404);
        }
        abort_unless($visibility->canSee($user, $announcement, $context), 403);
        abort_unless($announcement->status === 'published' && $announcement->starts_at <= now() && ($announcement->ends_at === null || $announcement->ends_at > now()), 404);

        $data = $request->validate(['action' => ['required', Rule::in(['read', 'dismiss', 'restore'])]]);
        $state = AnnouncementUserState::firstOrCreate(['announcement_id' => $announcement->getKey(), 'user_id' => $user->getKey()]);
        if ($data['action'] === 'read') $state->update(['read_at' => $state->read_at ?? now()]);
        elseif ($data['action'] === 'dismiss') $state->update(['read_at' => $state->read_at ?? now(), 'dismissed_at' => now()]);
        else {
            abort_if($announcement->status !== 'published' || ($announcement->ends_at !== null && $announcement->ends_at <= now()), 404);
            $state->update(['dismissed_at' => null]);
        }
        $audit->record('core.announcement.'.$data['action'], $announcement, metadata: ['announcement_id' => $announcement->getKey()]);

        $message = match ($data['action']) {
            'read' => 'Pengumuman ditandai sudah dibaca.',
            'dismiss' => 'Pengumuman disembunyikan.',
            'restore' => 'Pengumuman ditampilkan kembali.',
        };

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'action' => $data['action'], 'announcement_id' => $announcement->getKey()]);
        }

        return back()->with('status', $message);
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:12000'],
            'user_scope' => ['required', Rule::in(['all', 'roles'])],
            'role_values' => ['nullable', 'array', 'min:1', 'max:200', 'required_if:user_scope,roles'],
            'role_values.*' => ['required', 'string', 'max:120', 'distinct'],
            'location_scope' => ['required', Rule::in(['dashboard', 'modules'])],
            'module_values' => ['nullable', 'array', 'min:1', 'max:20', 'required_if:location_scope,modules'],
            'module_values.*' => ['required', 'string', Rule::in(array_keys(AnnouncementVisibility::MODULES)), 'distinct'],
            'company_scope' => ['required', Rule::in(['all', 'companies'])],
            'company_values' => ['nullable', 'array', 'min:1', 'max:200', 'required_if:company_scope,companies'],
            'company_values.*' => ['required', 'string', 'max:120', 'distinct'],
            'priority' => ['required', Rule::in(['normal', 'important'])],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'action_label' => ['nullable', 'string', 'max:80', 'required_with:action_url', 'prohibited_without:action_url'],
            'action_url' => ['nullable', 'url', 'max:2048', 'required_with:action_label'],
        ], [
            'ends_at.after' => 'Waktu selesai harus setelah waktu mulai.',
            'action_url.url' => 'Tautan tindakan harus berupa URL yang valid.',
        ]);

        $targetValues = [
            'role' => $data['user_scope'] === 'roles' ? array_values(array_unique(array_map('strval', $data['role_values'] ?? []))) : [],
            'module' => $data['location_scope'] === 'modules' ? array_values(array_unique(array_map('strval', $data['module_values'] ?? []))) : [],
            'company' => $data['company_scope'] === 'companies' ? array_values(array_unique(array_map('strval', $data['company_values'] ?? []))) : [],
        ];

        $validTargets = [
            'role_values' => Role::query()->whereIn('id', $targetValues['role'])->where('guard_name', 'web')->count(),
            'module_values' => collect($targetValues['module'])->filter(fn (string $value): bool => array_key_exists($value, AnnouncementVisibility::MODULES))->count(),
            'company_values' => Company::query()->whereIn('id', $targetValues['company'])->where('entity_type', 'company')->where('classification', 'internal')->where('status', 'active')->count(),
        ];
        foreach ($validTargets as $field => $validCount) {
            if ($validCount !== count(match ($field) {
                'role_values' => $targetValues['role'],
                'module_values' => $targetValues['module'],
                'company_values' => $targetValues['company'],
            })) {
                throw ValidationException::withMessages([$field => 'Satu atau beberapa sasaran tidak valid. Muat ulang pilihan lalu coba kembali.']);
            }
        }

        $activeLegacyTargets = collect($targetValues)->filter(fn (array $values) => $values !== []);
        $legacyType = $activeLegacyTargets->count() === 1 ? $activeLegacyTargets->keys()->first() : 'all';
        $data['audience_type'] = $legacyType;
        $data['audience_value'] = $activeLegacyTargets->count() === 1 ? $activeLegacyTargets->first()[0] : null;
        unset($data['role_values'], $data['module_values'], $data['company_values']);
        $data['target_values'] = $targetValues;
        $data['body'] = app(AnnouncementBodySanitizer::class)->sanitize($data['body']);
        if (trim(html_entity_decode(strip_tags($data['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === '') {
            throw ValidationException::withMessages(['body' => 'Isi pengumuman wajib berisi teks.']);
        }

        if (filled($data['action_url'] ?? null) && ! in_array(strtolower((string) parse_url($data['action_url'], PHP_URL_SCHEME)), ['http', 'https'], true)) {
            throw ValidationException::withMessages(['action_url' => 'Tautan tindakan harus menggunakan HTTP atau HTTPS.']);
        }

        $data['starts_at'] = CarbonImmutable::parse($data['starts_at'], config('app.timezone'));
        $data['ends_at'] = filled($data['ends_at'] ?? null)
            ? CarbonImmutable::parse($data['ends_at'], config('app.timezone'))
            : null;

        return $data;
    }

    private function formOptions(?Announcement $announcement = null): array
    {
        $selectedTargets = fn (string $type): array => $announcement
            ? $announcement->targets->where('audience_type', $type)->pluck('audience_value')->map(fn ($value) => (string) $value)->all()
            : [];
        $roleValues = $selectedTargets('role');
        $moduleValues = $selectedTargets('module');
        $companyValues = $selectedTargets('company');

        if ($announcement && $announcement->targets->isEmpty() && filled($announcement->audience_value)) {
            match ($announcement->audience_type) {
                'role' => $roleValues = [(string) $announcement->audience_value],
                'module' => $moduleValues = [(string) $announcement->audience_value],
                'company' => $companyValues = [(string) $announcement->audience_value],
                default => null,
            };
        }

        $asStringArray = static fn (mixed $values): array => is_array($values)
            ? array_values(array_unique(array_map('strval', $values)))
            : [];

        return [
            'companies' => Company::query()->where('entity_type', 'company')->where('classification', 'internal')->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'roles' => Role::query()->where('guard_name', 'web')->orderBy('name')->get(['id', 'name']),
            'modules' => AnnouncementVisibility::MODULES,
            'userScope' => old('user_scope', $announcement->user_scope ?? 'all'),
            'locationScope' => old('location_scope', $announcement->location_scope ?? 'dashboard'),
            'companyScope' => old('company_scope', $announcement->company_scope ?? 'all'),
            'selectedRoleValues' => $asStringArray(old('role_values', $roleValues)),
            'selectedModuleValues' => $asStringArray(old('module_values', $moduleValues)),
            'selectedCompanyValues' => $asStringArray(old('company_values', $companyValues)),
        ];
    }

    private function syncTargets(Announcement $announcement, array $targetValues): void
    {
        $announcement->targets()->delete();
        $rows = collect($targetValues)->flatMap(fn (array $values, string $type) => collect($values)->map(fn (string $value): array => [
            'audience_type' => $type,
            'audience_value' => $value,
        ]))->values()->all();

        if ($rows !== []) {
            $announcement->targets()->createMany($rows);
        }
    }

    private function authorizePermission(string $permission): void
    {
        abort_unless(auth()->user()?->hasRole('super_admin') || auth()->user()?->can($permission), 403);
    }

    private function auditSnapshot(Announcement $announcement): array
    {
        return ['title' => $announcement->title, 'user_scope' => $announcement->user_scope, 'location_scope' => $announcement->location_scope, 'company_scope' => $announcement->company_scope, 'target_count' => $announcement->targets()->count(), 'priority' => $announcement->priority, 'status' => $announcement->status, 'starts_at' => $announcement->starts_at?->toIso8601String(), 'ends_at' => $announcement->ends_at?->toIso8601String()];
    }
}

<?php

namespace App\Modules\HRIS\Application\Services;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use App\Modules\HRIS\Domain\Models\HrisHoliday;
use App\Modules\HRIS\Domain\Models\HrisSetting;
use Core\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HrisHolidayController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', HrisHoliday::class);
        $activeYear = (int) HrisSetting::resolve(null, 'hris.active_year', now()->year);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);
        $year = filled($filters['year'] ?? null) ? (int) $filters['year'] : $activeYear;
        $type = in_array($request->string('type')->toString(), ['national', 'company', 'collective_leave'], true) ? $request->string('type')->toString() : null;
        $status = $request->string('status')->toString() === 'archived' ? 'archived' : 'active';
        $perPage = in_array($request->integer('limit'), [10, 25, 50, 100], true) ? $request->integer('limit') : 10;
        $sort = in_array($request->string('sort')->toString(), ['holiday_date', 'name', 'type', 'created_at'], true) ? $request->string('sort')->toString() : 'holiday_date';
        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';
        $searchKeyword = trim((string) ($filters['q'] ?? ''));
        $holidays = HrisHoliday::query()->visibleTo($request->user())
            ->when($status === 'active', fn ($query) => $query->where('is_active', true)->whereNull('deleted_at'))
            ->when($status === 'archived', fn ($query) => $query->withTrashed()->where(function ($archived): void { $archived->where('is_active', false)->orWhereNotNull('deleted_at'); }))
            ->whereYear('holiday_date', $year)
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($searchKeyword !== '', fn ($query) => $query->where('name', 'ilike', '%'.$searchKeyword.'%'))
            ->orderBy($sort, $direction)->paginate($perPage)->withQueryString();
        HrisHoliday::loadCompanies($holidays->getCollection());
        $holidays->getCollection()->each(function (HrisHoliday $holiday): void {
            if ($holiday->type === 'collective_leave') {
                $holiday->setAttribute('deduct_annual_leave', false);
            }
        });

        $viewData = [
            'holidays' => $holidays,
            'companies' => Company::query()->operationalFor($request->user())->orderBy('name')->get(['id', 'name', 'code']),
            'activeYear' => $activeYear,
            'year' => $year,
            'type' => $type,
            'status' => $status,
            'perPage' => $perPage,
            'sort' => $sort,
            'direction' => $direction,
        ];

        if ($request->boolean('partial')) {
            $page = view('modules.hris-holidays-ajax', $viewData)->render();
            $document = new \DOMDocument('1.0', 'UTF-8');
            $previous = libxml_use_internal_errors(true);
            $document->loadHTML('<?xml encoding="UTF-8">'.$page);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $table = (new \DOMXPath($document))->query('//*[@data-table-owner="hris-holidays"]')->item(0);
            $html = '';
            if ($table !== null) {
                foreach ($table->childNodes as $child) {
                    $html .= $document->saveHTML($child);
                }
            }

            return response()->json(['html' => $html]);
        }

        return view('modules.hris-holidays-ajax', $viewData);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', HrisHoliday::class);
        return view('modules.hris-holiday-form', [
            'holiday' => new HrisHoliday(['holiday_date' => HrisSetting::resolve(null, 'hris.active_year', now()->year).'-01-01', 'type' => 'national']),
            'companies' => Company::query()->operationalFor($request->user())->orderBy('name')->get(['id', 'name', 'code']),
            'selectedCompanyIds' => [],
            'canGlobal' => $request->user()->hasRole('super_admin'),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('create', HrisHoliday::class);
        [$data, $companyIds] = $this->validated($request);
        $data['created_by'] = $request->user()->getKey();
        $holiday = HrisHoliday::create($data);
        $this->syncCompanyIds($holiday, $companyIds);
        $audit->record('hris.holiday.created', $holiday, null, [], null, $holiday->only(['id', 'holiday_date', 'name', 'type', 'description', 'deduct_annual_leave', 'is_global', 'is_active']) + ['company_ids' => $companyIds]);

        return redirect()->route('workspace.hris.holidays')->with('status', 'Hari libur berhasil ditambahkan.');
    }

    public function edit(Request $request, HrisHoliday $holiday): View
    {
        Gate::authorize('update', $holiday);
        return view('modules.hris-holiday-form', [
            'holiday' => $holiday,
            'companies' => Company::query()->operationalFor($request->user())->orderBy('name')->get(['id', 'name', 'code']),
            'selectedCompanyIds' => $holiday->companyIds()->map(fn ($id): int => (int) $id)->all(),
            'canGlobal' => $request->user()->hasRole('super_admin'),
        ]);
    }

    public function update(Request $request, HrisHoliday $holiday, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('update', $holiday);
        [$data, $companyIds] = $this->validated($request, $holiday);
        $before = $holiday->only(['holiday_date', 'name', 'type', 'description', 'deduct_annual_leave', 'is_global', 'is_active']) + ['company_ids' => $holiday->companyIds()->map(fn ($id): int => (int) $id)->all()];
        $holiday->update($data);
        $this->syncCompanyIds($holiday, $companyIds);
        $after = $holiday->fresh()->only(['holiday_date', 'name', 'type', 'description', 'deduct_annual_leave', 'is_global', 'is_active']) + ['company_ids' => $companyIds];
        $audit->recordChange('hris.holiday.updated', $holiday, $before, $after);

        return redirect()->route('workspace.hris.holidays')->with('status', 'Hari libur berhasil diperbarui.');
    }

    public function destroy(HrisHoliday $holiday, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('delete', $holiday);
        $before = $holiday->only(['holiday_date', 'name', 'type', 'deduct_annual_leave', 'is_global', 'is_active']) + ['company_ids' => $holiday->companyIds()->map(fn ($id): int => (int) $id)->all()];
        $holiday->update(['is_active' => false]);
        $holiday->delete();
        $audit->recordChange('hris.holiday.archived', $holiday, $before, ['is_active' => false, 'deleted_at' => now()->toIso8601String(), 'company_ids' => $before['company_ids']]);

        return back()->with('status', 'Hari libur dipindahkan ke arsip.');
    }

    private function validated(Request $request, ?HrisHoliday $holiday = null): array
    {
        $data = $request->validate([
            'holiday_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:national,company,collective_leave'],
            'description' => ['nullable', 'string', 'max:2000'],
            'deduct_annual_leave' => ['nullable', 'boolean'],
            'company_ids' => ['nullable', 'array'],
            'company_ids.*' => ['integer', 'exists:core.companies,id'],
        ]);

        $companyIds = collect($data['company_ids'] ?? [])->map(fn ($id): int => (int) $id)->unique()->values()->all();
        $allowedCompanyIds = Company::query()->operationalFor($request->user())->pluck('id')->map(fn ($id): int => (int) $id)->all();
        abort_unless(count(array_diff($companyIds, $allowedCompanyIds)) === 0, 403);
        if ($companyIds === [] && ! $request->user()->hasRole('super_admin')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['company_ids' => 'Pilih minimal satu perusahaan. Cakupan global hanya dapat digunakan oleh super admin.']);
        }
        $duplicate = HrisHoliday::query()->whereDate('holiday_date', $data['holiday_date'])->where('name', $data['name'])->when($holiday, fn ($query) => $query->where($holiday->getKeyName(), '!=', $holiday->getKey()))->where('is_active', true)->exists();
        if ($duplicate) {
            throw \Illuminate\Validation\ValidationException::withMessages(['name' => 'Hari libur dengan tanggal dan nama yang sama sudah tersedia.']);
        }

        unset($data['company_ids']);
        $data['is_global'] = $companyIds === [];
        // The deduction control is frozen for all holiday types; retain legacy values on edit.
        $data['deduct_annual_leave'] = $holiday?->deduct_annual_leave ?? false;
        $data['is_active'] = true;
        return [$data, $companyIds];
    }

    private function syncCompanyIds(HrisHoliday $holiday, array $companyIds): void
    {
        $pivot = DB::connection('hris')->table('holiday_companies');
        $pivot->where('holiday_id', $holiday->getKey())->delete();

        if ($companyIds !== []) {
            $pivot->insert(array_map(
                fn (int $companyId): array => ['holiday_id' => $holiday->getKey(), 'company_id' => $companyId],
                $companyIds,
            ));
        }
    }
}

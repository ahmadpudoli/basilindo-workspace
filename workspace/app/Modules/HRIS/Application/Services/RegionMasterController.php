<?php

namespace App\Modules\HRIS\Application\Services;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use Core\Models\Region;
use Core\Models\RegionAlias;
use Core\Models\RegionPostalCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegionMasterController extends Controller
{
    private const LEVELS = ['province', 'city', 'district', 'village'];

    public function index(Request $request): View|JsonResponse
    {
        $this->authorizePermission($request, 'view_hris_regions');
        $perPage = in_array($request->integer('per_page', 10), [10, 25, 50, 100], true) ? $request->integer('per_page', 10) : 10;
        $sort = in_array($request->string('sort')->toString(), ['code', 'name', 'level', 'parent_name', 'is_active'], true) ? $request->string('sort')->toString() : 'code';
        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';
        $level = in_array($request->string('level')->toString(), self::LEVELS, true) ? $request->string('level')->toString() : '';
        $status = in_array($request->string('status')->toString(), ['active', 'inactive', 'all'], true) ? $request->string('status')->toString() : 'active';
        $query = Region::query()->with(['aliases', 'postalCodes', 'parent.parent.parent'])->leftJoin('regions as parents', 'parents.code', '=', 'regions.parent_code')
            ->select('regions.*', 'parents.name as parent_name')
            ->when($request->filled('q'), function ($builder) use ($request): void {
                $term = '%'.trim($request->string('q')->toString()).'%';
                $builder->where(function ($nested) use ($term): void {
                    $nested->where('regions.code', 'ilike', $term)->orWhere('regions.name', 'ilike', $term)
                        ->orWhereExists(fn ($aliases) => $aliases->selectRaw('1')->from('region_aliases')->whereColumn('region_aliases.region_code', 'regions.code')->where('region_aliases.alias_value', 'ilike', $term));
                });
            })
            ->when($level !== '', fn ($builder) => $builder->where('regions.level', $level))
            ->when($request->filled('parent_code'), fn ($builder) => $builder->where('regions.parent_code', trim($request->string('parent_code')->toString())))
            ->when($status === 'active', fn ($builder) => $builder->where('regions.is_active', true))
            ->when($status === 'inactive', fn ($builder) => $builder->where('regions.is_active', false));
        $sortColumn = $sort === 'parent_name' ? 'parents.name' : 'regions.'.$sort;
        $regions = $query->orderBy($sortColumn, $direction)->orderBy('regions.code')->paginate($perPage)->withQueryString();
        $regions->getCollection()->each(fn (Region $region) => $region->setAttribute('parent_path', $this->parentPath($region)));
        $editing = $request->filled('edit') ? Region::query()->with(['postalCodes', 'aliases', 'parent.parent.parent'])->findOrFail($request->string('edit')->toString()) : null;
        if ($editing) $editing->setAttribute('parent_path', $this->parentPath($editing));
        $tableData = compact('regions', 'perPage', 'sort', 'direction', 'level', 'status');
        if ($request->boolean('partial')) return response()->json(['html' => view('modules.partials.hris-region-master-table', $tableData)->render()]);
        $provinces = Region::query()->where('level', 'province')->where('is_active', true)->orderBy('name')->get(['code', 'name']);
        return view('modules.hris-region-master', $tableData + compact('editing', 'provinces'));
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorizePermission($request, 'manage_hris_regions');
        $data = $this->validatedRegion($request);
        $postalCodes = $data['postal_codes'] ?? '';
        unset($data['postal_codes']);
        if (Region::query()->whereKey($data['code'])->exists()) throw ValidationException::withMessages(['code' => 'Kode wilayah sudah digunakan.']);
        DB::connection('core')->transaction(function () use ($data, $postalCodes, $audit): void {
            $region = Region::create($data + ['is_active' => true, 'source_name' => 'Pengelolaan admin', 'source_version' => 'manual']);
            $this->addPostalCodes($region, $postalCodes);
            $audit->record('hris.region.created', $region, null, [], null, $region->only(['code', 'parent_code', 'level', 'name', 'is_active']));
        });
        return redirect()->route('workspace.settings.hris.regions')->with('status', 'Wilayah berhasil ditambahkan.');
    }

    public function update(Request $request, Region $region, AuditLogger $audit): RedirectResponse
    {
        $this->authorizePermission($request, 'manage_hris_regions');
        $data = $this->validatedRegion($request, $region);
        if ($data['level'] !== $region->level || ($data['parent_code'] ?? null) !== $region->parent_code) {
            throw ValidationException::withMessages(['code' => 'Tingkat dan wilayah induk tidak dapat diubah saat mengedit kode.']);
        }
        if ($data['code'] !== $region->code && $region->children()->exists()) {
            throw ValidationException::withMessages(['code' => 'Kode wilayah tidak dapat diubah selama masih memiliki wilayah turunan.']);
        }
        $postalCodes = $data['postal_codes'] ?? '';
        unset($data['postal_codes'], $data['level'], $data['parent_code']);
        $name = trim($data['name']);
        if ($name === '') throw ValidationException::withMessages(['name' => 'Nama wilayah wajib diisi.']);
        $before = $region->only(['code', 'name', 'is_active']);
        $oldName = $region->name;
        $oldCode = $region->code;
        DB::connection('core')->transaction(function () use ($region, $name, $oldName, $oldCode, $data, $postalCodes, $audit, $before): void {
            if ($data['code'] !== $oldCode) {
                $region->code = $data['code'];
                $region->save();
                $region->refresh();
                foreach (['province_code', 'city_code', 'district_code', 'village_code'] as $column) {
                    DB::connection('core')->update("UPDATE hris_employees SET {$column} = ? WHERE {$column} = ?", [$data['code'], $oldCode]);
                }
            }
            $region->update(['name' => $name]);
            if (mb_strtolower($oldName) !== mb_strtolower($name)) {
                RegionAlias::query()->firstOrCreate(['region_code' => $region->code, 'alias_type' => 'name', 'alias_value' => $oldName], ['source_name' => 'Pengelolaan admin', 'source_version' => 'manual']);
            }
            $this->addPostalCodes($region, $postalCodes);
            $audit->recordChange('hris.region.updated', $region, $before, $region->fresh()->only(array_keys($before)));
        });
        return redirect()->route('workspace.settings.hris.regions', ['edit' => $region->code])->with('status', 'Nama wilayah berhasil diperbarui.');
    }

    public function archive(Request $request, Region $region, AuditLogger $audit): RedirectResponse
    {
        $this->authorizePermission($request, 'manage_hris_regions');
        $before = $region->only(['name', 'is_active']);
        $region->update(['is_active' => false]);
        $audit->recordChange('hris.region.archived', $region, $before, $region->fresh()->only(array_keys($before)));
        return back()->with('status', 'Wilayah dinonaktifkan; referensi historis tetap disimpan.');
    }

    public function restore(Request $request, Region $region, AuditLogger $audit): RedirectResponse
    {
        $this->authorizePermission($request, 'manage_hris_regions');
        if ($region->parent_code && ! Region::query()->whereKey($region->parent_code)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['region' => 'Aktifkan wilayah induk terlebih dahulu.']);
        }
        $before = $region->only(['name', 'is_active']);
        $region->update(['is_active' => true]);
        $audit->recordChange('hris.region.restored', $region, $before, $region->fresh()->only(array_keys($before)));
        return back()->with('status', 'Wilayah diaktifkan kembali.');
    }

    public function archivePostalCode(Request $request, RegionPostalCode $postalCode, AuditLogger $audit): RedirectResponse
    {
        $this->authorizePermission($request, 'manage_hris_regions');
        $before = ['region_code' => $postalCode->region_code, 'postal_code' => $postalCode->postal_code, 'is_active' => $postalCode->is_active];
        $postalCode->update(['is_active' => false]);
        $audit->recordChange('hris.region.postal_code.archived', $postalCode, $before, ['region_code' => $postalCode->region_code, 'postal_code' => $postalCode->postal_code, 'is_active' => false]);
        return back()->with('status', 'Kode pos dinonaktifkan tanpa menghapus referensi historis.');
    }

    public function restorePostalCode(Request $request, RegionPostalCode $postalCode, AuditLogger $audit): RedirectResponse
    {
        $this->authorizePermission($request, 'manage_hris_regions');
        $region = Region::query()->whereKey($postalCode->region_code)->where('is_active', true)->first();
        if (! $region || ! $this->ancestorsActive($region)) throw ValidationException::withMessages(['postal_code' => 'Aktifkan wilayah desa/kelurahan dan induknya terlebih dahulu.']);
        $before = ['region_code' => $postalCode->region_code, 'postal_code' => $postalCode->postal_code, 'is_active' => $postalCode->is_active];
        $postalCode->update(['is_active' => true]);
        $audit->recordChange('hris.region.postal_code.restored', $postalCode, $before, ['region_code' => $postalCode->region_code, 'postal_code' => $postalCode->postal_code, 'is_active' => true]);
        return back()->with('status', 'Kode pos diaktifkan kembali.');
    }

    public function children(Request $request): JsonResponse
    {
        $parentCode = $request->validate(['parent_code' => ['required', 'string', 'max:20']])['parent_code'];
        $parent = Region::query()->whereKey($parentCode)->where('is_active', true)->firstOrFail();
        abort_unless($this->ancestorsActive($parent), 404);
        $regions = Region::query()->where('parent_code', $parent->code)->where('is_active', true)->orderBy('name')->get(['code', 'name']);
        return response()->json(['data' => $regions]);
    }

    public function selectedPathOptions(Request $request): JsonResponse
    {
        $codes = $request->validate([
            'province_code' => ['nullable', 'string', 'max:20'],
            'city_code' => ['nullable', 'string', 'max:20'],
            'district_code' => ['nullable', 'string', 'max:20'],
            'village_code' => ['nullable', 'string', 'max:20'],
        ]);

        $province = filled($codes['province_code'] ?? null)
            ? Region::query()->whereKey($codes['province_code'])->where('level', 'province')->where('is_active', true)->firstOrFail()
            : null;
        $city = filled($codes['city_code'] ?? null)
            ? Region::query()->whereKey($codes['city_code'])->where('level', 'city')->where('parent_code', $province?->code)->where('is_active', true)->firstOrFail()
            : null;
        $district = filled($codes['district_code'] ?? null)
            ? Region::query()->whereKey($codes['district_code'])->where('level', 'district')->where('parent_code', $city?->code)->where('is_active', true)->firstOrFail()
            : null;
        $village = filled($codes['village_code'] ?? null)
            ? Region::query()->whereKey($codes['village_code'])->where('level', 'village')->where('parent_code', $district?->code)->where('is_active', true)->firstOrFail()
            : null;

        return response()->json(['data' => [
            'cities' => $province ? Region::query()->where('parent_code', $province->code)->where('is_active', true)->orderBy('name')->get(['code', 'name']) : [],
            'districts' => $city ? Region::query()->where('parent_code', $city->code)->where('is_active', true)->orderBy('name')->get(['code', 'name']) : [],
            'villages' => $district ? Region::query()->where('parent_code', $district->code)->where('is_active', true)->orderBy('name')->get(['code', 'name']) : [],
            'postal_codes' => $village ? RegionPostalCode::query()->where('region_code', $village->code)->where('is_active', true)->orderBy('postal_code')->get(['postal_code']) : [],
        ]]);
    }

    public function postalCodes(Request $request): JsonResponse
    {
        $code = $request->validate(['village_code' => ['required', 'string', 'max:20']])['village_code'];
        $village = Region::query()->whereKey($code)->where('level', 'village')->where('is_active', true)->firstOrFail();
        abort_unless($this->ancestorsActive($village), 404);
        return response()->json(['data' => RegionPostalCode::query()->where('region_code', $village->code)->where('is_active', true)->orderBy('postal_code')->get(['postal_code'])]);
    }

    private function validatedRegion(Request $request, ?Region $region = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^\\d{2}(?:\\.\\d{2}){0,2}(?:\\.\\d{4})?$/', Rule::unique('core.regions', 'code')->ignore($region?->code, 'code')],
            'level' => [$region ? 'nullable' : 'required', 'in:province,city,district,village'],
            'parent_code' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:150'],
            'postal_codes' => ['nullable', 'string', 'max:5', 'regex:/^\\d{5}$/'],
        ], ['code.unique' => 'Kode wilayah sudah digunakan. Pilih kode lain.']);
        // Edit tidak boleh mengganti level atau parent. Ambil keduanya dari record
        // route agar field tersembunyi/browser tidak menjadi sumber relasi.
        if ($region) {
            $data['level'] = $region->level;
            $data['parent_code'] = $region->parent_code;
        }
        $data['code'] = trim($data['code']);
        $data['name'] = trim($data['name']);
        if ($data['name'] === '') throw ValidationException::withMessages(['name' => 'Nama wilayah wajib diisi.']);
        $expectedParent = ['province' => null, 'city' => 'province', 'district' => 'city', 'village' => 'district'][$data['level']];
        $segments = explode('.', $data['code']);
        $expectedSegments = ['province' => 1, 'city' => 2, 'district' => 3, 'village' => 4][$data['level']];
        if (count($segments) !== $expectedSegments || ($data['level'] === 'village' && strlen(end($segments)) !== 4)) throw ValidationException::withMessages(['code' => 'Pola kode tidak sesuai dengan tingkat wilayah.']);
        if ($expectedParent === null) {
            $data['parent_code'] = null;
        } else {
            $parentQuery = Region::query()->whereKey($data['parent_code'] ?? '')->where('level', $expectedParent);
            if (! $region) $parentQuery->where('is_active', true);
            $parent = $parentQuery->first();
            if (! $parent || ! str_starts_with($data['code'], $parent->code.'.')) throw ValidationException::withMessages(['code' => 'Kode wilayah harus diawali prefix parent yang sesuai.']);
            $data['parent_code'] = $parent->code;
        }
        return $data;
    }

    private function addPostalCodes(Region $region, string $raw): void
    {
        $raw = trim($raw);
        if ($raw !== '' && ! preg_match('/^\\d{5}$/', $raw)) throw ValidationException::withMessages(['postal_codes' => 'Kode pos harus berisi tepat 5 angka tanpa karakter lain.']);
        $codes = $raw === '' ? collect() : collect([$raw]);
        if ($codes->isNotEmpty() && $region->level !== 'village') throw ValidationException::withMessages(['postal_codes' => 'Kode pos hanya dapat ditambahkan pada desa/kelurahan.']);
        foreach ($codes as $code) {
            if (! preg_match('/^\\d{5}$/', $code)) throw ValidationException::withMessages(['postal_codes' => 'Kode pos harus berisi tepat 5 angka tanpa karakter lain.']);
            RegionPostalCode::query()->firstOrCreate(['region_code' => $region->code, 'postal_code' => $code], ['source_name' => 'Pengelolaan admin', 'source_version' => 'manual']);
        }
    }

    private function parentPath(Region $region): array
    {
        $path = [];
        $parent = $region->parent;
        while ($parent) {
            $path[] = ['level' => $parent->level, 'name' => $parent->name];
            $parent = $parent->parent;
        }
        return array_reverse($path);
    }

    private function ancestorsActive(Region $region): bool
    {
        $parentCode = $region->parent_code;
        $visited = [];
        while ($parentCode) {
            if (isset($visited[$parentCode])) return false;
            $visited[$parentCode] = true;
            $parent = Region::query()->whereKey($parentCode)->first();
            if (! $parent || ! $parent->is_active) return false;
            $parentCode = $parent->parent_code;
        }
        return true;
    }

    private function authorizePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()->hasRole('super_admin') || $request->user()->can($permission), 403);
    }
}

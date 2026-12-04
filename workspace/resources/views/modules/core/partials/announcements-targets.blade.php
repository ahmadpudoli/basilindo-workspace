<div class="col-12">
    <div class="workspace-floating-field">
        <select class="form-select @error('user_scope') is-invalid @enderror" name="user_scope" data-announcement-scope required>
            <option value="all" @selected($userScope === 'all')>Semua pengguna</option>
            <option value="roles" @selected($userScope === 'roles')>Role tertentu</option>
        </select>
        <label class="form-label">Sasaran pengguna</label>
        <div class="invalid-feedback">@error('user_scope'){{ $message }}@else Pilih sasaran pengguna.@enderror</div>
    </div>
</div>
<div class="col-12" data-scope-target data-scope-field="user_scope" data-scope-value="roles" data-input-name="role_values[]" hidden>
    <div class="workspace-floating-field">
        <div class="workspace-dropdown-multiselect dropdown" data-searchable-dropdown data-dropdown-summary="count" data-dropdown-empty-label="Pilih role">
            <button type="button" class="form-select text-start workspace-dropdown-trigger @error('role_values') is-invalid @enderror @error('role_values.*') is-invalid @enderror" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"><span data-dropdown-label>Pilih role</span></button>
            <div class="dropdown-menu workspace-dropdown-menu p-2"><input type="search" class="form-control form-control-sm mb-2" placeholder="Cari role..." data-dropdown-search><div class="workspace-dropdown-options">
                @forelse($roles as $role)
                    <label class="workspace-dropdown-option" data-dropdown-option><input type="checkbox" value="{{ $role->id }}" data-dropdown-item data-dropdown-value="{{ $role->name }}" @checked(in_array((string) $role->id, $selectedRoleValues, true)) disabled><span>{{ $role->name }}</span></label>
                @empty
                    <div class="text-secondary small p-2">Belum ada role yang tersedia.</div>
                @endforelse
            </div></div>
        </div>
        <label class="form-label">Role</label>
        <div class="invalid-feedback @error('role_values') d-block @enderror @error('role_values.*') d-block @enderror">@error('role_values'){{ $message }}@else Pilih minimal satu role.@enderror</div>
    </div>
</div>

<div class="col-12">
    <div class="workspace-floating-field">
        <select class="form-select @error('location_scope') is-invalid @enderror" name="location_scope" data-announcement-scope required>
            <option value="dashboard" @selected($locationScope === 'dashboard')>Umum (Dashboard)</option>
            <option value="modules" @selected($locationScope === 'modules')>Modul tertentu</option>
        </select>
        <label class="form-label">Sasaran lokasi</label>
        <div class="invalid-feedback">@error('location_scope'){{ $message }}@else Pilih lokasi penayangan.@enderror</div>
    </div>
</div>
<div class="col-12" data-scope-target data-scope-field="location_scope" data-scope-value="modules" data-input-name="module_values[]" hidden>
    <div class="workspace-floating-field">
        <div class="workspace-dropdown-multiselect dropdown" data-searchable-dropdown data-dropdown-summary="count" data-dropdown-empty-label="Pilih modul">
            <button type="button" class="form-select text-start workspace-dropdown-trigger @error('module_values') is-invalid @enderror @error('module_values.*') is-invalid @enderror" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"><span data-dropdown-label>Pilih modul</span></button>
            <div class="dropdown-menu workspace-dropdown-menu p-2"><input type="search" class="form-control form-control-sm mb-2" placeholder="Cari modul..." data-dropdown-search><div class="workspace-dropdown-options">
                @foreach($modules as $key => $label)
                    <label class="workspace-dropdown-option" data-dropdown-option><input type="checkbox" value="{{ $key }}" data-dropdown-item data-dropdown-value="{{ $label }}" @checked(in_array((string) $key, $selectedModuleValues, true)) disabled><span>{{ $label }}</span></label>
                @endforeach
            </div></div>
        </div>
        <label class="form-label">Modul</label>
        <div class="invalid-feedback @error('module_values') d-block @enderror @error('module_values.*') d-block @enderror">@error('module_values'){{ $message }}@else Pilih minimal satu modul.@enderror</div>
    </div>
</div>

<div class="col-12">
    <div class="workspace-floating-field">
        <select class="form-select @error('company_scope') is-invalid @enderror" name="company_scope" data-announcement-scope required>
            <option value="all" @selected($companyScope === 'all')>Semua perusahaan</option>
            <option value="companies" @selected($companyScope === 'companies')>Perusahaan tertentu</option>
        </select>
        <label class="form-label">Sasaran perusahaan</label>
        <div class="invalid-feedback">@error('company_scope'){{ $message }}@else Pilih sasaran perusahaan.@enderror</div>
    </div>
</div>
<div class="col-12" data-scope-target data-scope-field="company_scope" data-scope-value="companies" data-input-name="company_values[]" hidden>
    <div class="workspace-floating-field">
        <div class="workspace-dropdown-multiselect dropdown" data-searchable-dropdown data-dropdown-summary="count" data-dropdown-empty-label="Pilih perusahaan">
            <button type="button" class="form-select text-start workspace-dropdown-trigger @error('company_values') is-invalid @enderror @error('company_values.*') is-invalid @enderror" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"><span data-dropdown-label>Pilih perusahaan</span></button>
            <div class="dropdown-menu workspace-dropdown-menu p-2"><input type="search" class="form-control form-control-sm mb-2" placeholder="Cari perusahaan..." data-dropdown-search><div class="workspace-dropdown-options">
                @forelse($companies as $company)
                    <label class="workspace-dropdown-option" data-dropdown-option><input type="checkbox" value="{{ $company->id }}" data-dropdown-item data-dropdown-value="{{ $company->name }}" @checked(in_array((string) $company->id, $selectedCompanyValues, true)) disabled><span>{{ $company->name }}</span></label>
                @empty
                    <div class="text-secondary small p-2">Belum ada perusahaan aktif.</div>
                @endforelse
            </div></div>
        </div>
        <label class="form-label">Perusahaan</label>
        <div class="invalid-feedback @error('company_values') d-block @enderror @error('company_values.*') d-block @enderror">@error('company_values'){{ $message }}@else Pilih minimal satu perusahaan.@enderror</div>
    </div>
</div>

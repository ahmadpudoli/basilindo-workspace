@extends('layouts.app', ['title' => 'Vendor'])

@section('content')
<div class="d-flex justify-content-between align-items-center gap-3 mb-4">
    <div class="flex-grow-1 workspace-vendor-page-heading"><div class="text-uppercase text-secondary small fw-semibold mb-2">Company management</div><h1 class="h3 mb-1">Vendor</h1><p class="text-secondary mb-0">Kelola profil vendor dan perusahaan operasional yang menggunakannya.</p></div>
    <a href="{{ route('workspace.company.vendors.create') }}" class="workspace-primary-action workspace-primary-action--compact flex-shrink-0" aria-label="Tambah vendor"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3.5 20V8.5l8.5-5 8.5 5V20M2.5 20h19M7 11h.01M12 11h.01M17 11h.01M7 15h.01M12 15h.01M17 15h.01M10 20v-2.5a2 2 0 0 1 4 0V20m4-13.4V3.5m-1.95 1.95h3.9" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Tambah</span></a>
</div>
<div class="workspace-vendor-index" data-workspace-ajax-table data-table-key="vendors">
    <form method="GET" action="{{ route('workspace.company.vendors') }}" class="card card-body border-0 shadow-sm mb-3 workspace-list-filter-form workspace-vendor-filter-form" data-workspace-ajax-filter>
        <input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="direction" value="{{ $direction }}">
        <div class="row g-2 align-items-end workspace-vendor-filter-row">
            <div class="col-md-5"><div class="workspace-floating-field"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama atau kode vendor"><label class="form-label">Pencarian</label></div></div>
            <div class="col-md-2 workspace-vendor-filter-company"><div class="workspace-floating-field"><div class="workspace-dropdown-multiselect dropdown" data-searchable-dropdown><button type="button" class="form-select text-start workspace-dropdown-trigger" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Filter perusahaan"><span data-dropdown-label>{{ count($companyIds) ? count($companyIds).' perusahaan dipilih' : 'Semua perusahaan' }}</span></button><div class="dropdown-menu workspace-dropdown-menu p-2"><input type="search" class="form-control form-control-sm mb-2" placeholder="Cari perusahaan..." data-dropdown-search><div class="workspace-dropdown-options">@forelse($companies as $company)<label class="workspace-dropdown-option" data-dropdown-option><input type="checkbox" name="company_ids[]" value="{{ $company->id }}" data-dropdown-item data-dropdown-value="{{ $company->code }}" @checked(in_array((int) $company->id, $companyIds, true))><span><strong>{{ $company->code }}</strong><small>{{ $company->name }}</small></span></label>@empty<div class="text-secondary small p-2">Belum ada perusahaan dalam scope Anda.</div>@endforelse</div></div></div><label class="form-label">Perusahaan</label></div></div>
            <div class="col-md-2"><div class="workspace-floating-field"><select name="status" class="form-select"><option value="">Semua status</option><option value="active" @selected($status === 'active')>Aktif</option><option value="inactive" @selected($status === 'inactive')>Nonaktif</option></select><label class="form-label">Status</label></div></div>
            <div class="col-md-1"><div class="workspace-floating-field"><select name="limit" class="form-select" aria-label="Jumlah per halaman"><option value="10" @selected($perPage === 10)>10</option><option value="25" @selected($perPage === 25)>25</option><option value="50" @selected($perPage === 50)>50</option><option value="100" @selected($perPage === 100)>100</option></select><label class="form-label">Jumlah</label></div></div>
            <div class="col-md-2 d-grid workspace-vendor-filter-actions"><div class="workspace-filter-actions"><a href="{{ route('workspace.company.vendors') }}" class="btn btn-sm btn-outline-secondary" data-workspace-ajax-reset>Reset</a><button class="btn btn-sm btn-primary" type="submit">Terapkan</button></div></div>
        </div>
    </form>
    <div class="alert alert-danger d-none" data-workspace-ajax-error role="alert"></div>
    <div data-workspace-ajax-table-container data-table-owner="vendors">@include('modules.company._vendor-table-content', ['vendors' => $vendors, 'sort' => $sort, 'direction' => $direction])</div>
</div>
@endsection

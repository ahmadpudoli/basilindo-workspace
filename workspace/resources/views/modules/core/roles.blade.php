@extends('layouts.app', ['title' => 'Role'])
@section('content')
<div class="mb-4">
    <div class="workspace-page-header-with-action">
        <div class="workspace-page-header-copy"><div class="text-uppercase text-secondary small fw-semibold mb-2">Pengaturan akses</div><h1 class="h3 mb-1">Role dan permission</h1><p class="text-secondary mb-0">Kelola kelompok hak akses yang digunakan pengguna Workspace.</p></div>
        @can('create', \Core\Models\Role::class)<a href="{{ route('workspace.core.roles.create') }}" class="workspace-primary-action workspace-primary-action--compact" aria-label="Tambah role"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5 20 7v5.2c0 4.5-3.3 7.5-8 8.8-4.7-1.3-8-4.3-8-8.8V7l8-3.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M12 8v7m-3.5-3.5h7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg><span>Tambah</span></a>@endcan
    </div>
</div>

<div data-workspace-ajax-table data-table-key="roles">
    <form method="GET" action="{{ route('workspace.core.roles') }}" class="workspace-list-filter-form mb-3" data-workspace-ajax-filter>
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <div class="workspace-floating-field"><input id="roles-search" name="q" value="{{ request('q') }}" type="search" class="form-control" placeholder=" "><label class="form-label" for="roles-search">Cari nama role</label></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="workspace-floating-field"><select id="roles-guard" name="guard" class="form-select"><option value="">Semua guard</option><option value="web" @selected($guard === 'web')>web</option></select><label class="form-label" for="roles-guard">Guard</label></div>
            </div>
            <div class="col-6 col-md-2">
                <div class="workspace-floating-field"><select id="roles-limit" name="limit" class="form-select" aria-label="Jumlah baris per halaman">@foreach([10,25,50,100] as $limit)<option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }}</option>@endforeach</select><label class="form-label" for="roles-limit">Tampilan</label></div>
            </div>
            <div class="col-12 col-md-2"><div class="workspace-filter-actions"><a href="{{ route('workspace.core.roles', ['limit' => 10, 'sort' => 'name', 'direction' => 'asc']) }}" class="btn btn-sm btn-outline-secondary" data-workspace-ajax-reset>Reset</a><button class="btn btn-sm btn-primary" type="submit">Terapkan</button></div></div>
        </div>
        <div class="alert alert-danger d-none mt-3 mb-0" role="alert" data-workspace-ajax-error></div>
    </form>
    <div class="workspace-table-card" data-workspace-ajax-table-container data-table-owner="roles" data-workspace-table-view-root data-workspace-table-view-storage="workspace.core.roles.layout">@include('modules.core.roles-table')</div>
</div>
@endsection

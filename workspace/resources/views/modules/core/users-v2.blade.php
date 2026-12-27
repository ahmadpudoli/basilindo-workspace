@extends('layouts.app', ['title' => 'Pengguna'])
@section('content')
<div class="mb-4">
    <div class="workspace-page-header-with-action">
        <div class="workspace-page-header-copy"><div class="text-uppercase text-secondary small fw-semibold mb-2">Pengaturan akun</div><h1 class="h3 mb-1">Pengguna &amp; akses</h1><p class="text-secondary mb-0">Kelola role, permission tambahan, dan scope perusahaan lintas modul.</p></div>
        @can('create', \Core\Models\User::class)<a href="{{ route('workspace.core.users.create') }}" class="workspace-primary-action workspace-primary-action--compact" aria-label="Tambah pengguna"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7"/><path d="M3.5 20v-1.5A4.5 4.5 0 0 1 8 14h2a4.5 4.5 0 0 1 4.5 4.5V20M18.5 8v6M15.5 11h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Tambah</span></a>@endcan
    </div>
</div>
<div data-workspace-ajax-table data-table-key="users">
    <form method="GET" action="{{ route('workspace.core.users') }}" class="workspace-list-filter-form workspace-users-filter-form card card-body border-0 shadow-sm mb-3" data-workspace-ajax-filter>
        <input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="direction" value="{{ $direction }}">
        <div class="row g-2 align-items-end">
            <div class="col-md-5 col-lg-4"><div class="workspace-floating-field"><input id="users-search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama atau email"><label class="form-label" for="users-search">Pencarian</label></div></div>
            <div class="col-md-3 col-lg-2"><div class="workspace-floating-field"><div class="workspace-dropdown-multiselect dropdown" data-searchable-dropdown data-dropdown-empty-label="Semua role"><button type="button" class="form-select text-start workspace-dropdown-trigger" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"><span data-dropdown-label>{{ count($selectedRoles) ? count($selectedRoles).' role dipilih' : 'Semua role' }}</span></button><div class="dropdown-menu workspace-dropdown-menu p-2"><input type="search" class="form-control form-control-sm mb-2" placeholder="Cari role..." data-dropdown-search><div class="workspace-dropdown-options">@foreach($roles as $availableRole)<label class="workspace-dropdown-option" data-dropdown-option><input type="checkbox" name="role[]" value="{{ $availableRole->name }}" data-dropdown-item data-dropdown-value="{{ $availableRole->name }}" @checked(in_array($availableRole->name, $selectedRoles, true))><span>{{ $availableRole->name }}</span></label>@endforeach</div></div></div><label class="form-label">Role</label></div></div>
            <div class="col-md-2"><div class="workspace-floating-field"><select id="users-status" name="status" class="form-select"><option value="">Semua status</option><option value="active" @selected($status === 'active')>Aktif</option><option value="inactive" @selected($status === 'inactive')>Tidak Aktif</option><option value="system" @selected($status === 'system')>Akun sistem</option><option value="archived" @selected($status === 'archived')>Diarsipkan</option></select><label class="form-label" for="users-status">Status</label></div></div>
            <div class="col-md-2"><div class="workspace-floating-field"><select id="users-limit" name="limit" class="form-select" aria-label="Jumlah baris per halaman">@foreach([10, 25, 50, 100] as $limit)<option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }} baris</option>@endforeach</select><label class="form-label" for="users-limit">Tampilan</label></div></div>
            <div class="col-md-2"><div class="workspace-filter-actions"><a href="{{ route('workspace.core.users', ['limit' => 10, 'sort' => 'name', 'direction' => 'asc']) }}" class="btn btn-outline-secondary" data-workspace-ajax-reset>Reset</a><button class="btn workspace-filter-apply" type="submit">Terapkan</button></div></div>
        </div>
        <div class="alert alert-danger d-none mt-3 mb-0" role="alert" data-workspace-ajax-error></div>
    </form>
    <div class="workspace-table-card" data-workspace-ajax-table-container data-table-owner="users" data-workspace-table-view-root data-workspace-table-view-storage="workspace.core.users.layout">@include('modules.core.users-table')</div>
</div>
<p class="text-secondary small mt-3 mb-0">Aturan tombol: <strong>Edit</strong> dan <strong>Arsipkan</strong> hanya tampil sesuai permission. Akun sistem tidak dapat diubah atau diarsipkan.</p>
@endsection

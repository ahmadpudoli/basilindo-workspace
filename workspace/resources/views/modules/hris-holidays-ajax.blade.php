@extends('layouts.app', ['title' => 'Hari Libur'])

@section('content')
<div class="mb-4">
    <div class="workspace-holiday-page-heading">
        <div class="workspace-holiday-page-copy">
            <div class="text-uppercase text-secondary small fw-semibold mb-2">Manajemen kehadiran</div>
            <h1 class="h3 mb-1">Hari Libur</h1>
            <p class="text-secondary mb-0">Kelola kalender libur dan cuti bersama berdasarkan cakupan perusahaan.</p>
        </div>
        @can('create', \App\Modules\HRIS\Domain\Models\HrisHoliday::class)
            <a href="{{ route('workspace.hris.holidays.create') }}" class="workspace-primary-action workspace-primary-action--compact flex-shrink-0" aria-label="Tambah hari libur"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="3" stroke="currentColor" stroke-width="1.7"/><path d="M7.5 3v4M16.5 3v4M4 9.5h16M12 12v6m-3-3h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg><span>Tambah</span></a>
        @endcan
    </div>
</div>

<form method="GET" action="{{ route('workspace.hris.holidays') }}" class="workspace-list-filter-form workspace-list-filter-form--compact mb-3" data-workspace-ajax-table data-table-key="hris-holidays" data-workspace-ajax-filter>
    <div class="row align-items-end">
        <div class="col-12 col-md-3"><div class="workspace-floating-field"><input id="holiday-search" type="search" name="q" value="{{ request('q') }}" class="form-control" maxlength="120" placeholder="Nama hari libur"><label for="holiday-search" class="form-label">Kata kunci</label></div></div>
        <div class="col-6 col-md-1"><div class="workspace-floating-field"><input id="holiday-year" type="number" name="year" value="{{ $year }}" class="form-control" min="2000" max="2100"><label for="holiday-year" class="form-label">Tahun</label></div></div>
        <div class="col-6 col-md-2"><div class="workspace-floating-field"><select id="holiday-type" name="type" class="form-select"><option value="">Semua jenis</option><option value="national" @selected($type === 'national')>Nasional</option><option value="company" @selected($type === 'company')>Perusahaan</option><option value="collective_leave" @selected($type === 'collective_leave')>Cuti bersama</option></select><label for="holiday-type" class="form-label">Jenis</label></div></div>
        <div class="col-6 col-md-2"><div class="workspace-floating-field"><select id="holiday-status" name="status" class="form-select"><option value="active" @selected($status === 'active')>Aktif</option><option value="archived" @selected($status === 'archived')>Arsip</option></select><label for="holiday-status" class="form-label">Status</label></div></div>
        <div class="col-6 col-md-1"><div class="workspace-floating-field"><select id="holiday-limit" name="limit" class="form-select">@foreach([10,25,50,100] as $limit)<option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }}</option>@endforeach</select><label for="holiday-limit" class="form-label">Baris</label></div></div>
        <div class="col-12 col-md-3"><div class="workspace-filter-actions"><a href="{{ route('workspace.hris.holidays', ['year' => $activeYear, 'status' => 'active', 'limit' => 10, 'sort' => 'holiday_date', 'direction' => 'asc']) }}" class="btn btn-sm btn-outline-secondary" data-workspace-ajax-reset>Reset</a><button class="btn btn-sm btn-primary" type="submit">Terapkan</button></div></div>
    </div>
    <div class="alert alert-danger d-none mt-3 mb-0" role="alert" data-workspace-ajax-error></div>
</form>

@php($sortUrl = fn ($column) => request()->fullUrlWithQuery(['sort' => $column, 'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc', 'page' => 1]))
<div class="workspace-table-card">
    <div class="workspace-table-view-toggle" role="group" aria-label="Pilihan tampilan hari libur" data-workspace-holiday-layout-root><span>Tampilan</span><button type="button" data-workspace-holiday-layout="table" aria-pressed="true">Tabel</button><button type="button" data-workspace-holiday-layout="card" aria-pressed="false">Kartu</button></div>
    <div data-workspace-ajax-table-container data-table-owner="hris-holidays" data-approvals-layout="table">
    <div class="table-responsive">
        <table class="table align-middle mb-0 workspace-data-table holiday-list-table" style="--workspace-table-min-width: 900px">
            <thead><tr>
                <th scope="col"><a class="workspace-sort-link {{ $sort === 'holiday_date' ? 'active' : '' }}" href="{{ $sortUrl('holiday_date') }}">Tanggal <span aria-hidden="true">{{ $sort === 'holiday_date' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                <th scope="col"><a class="workspace-sort-link {{ $sort === 'name' ? 'active' : '' }}" href="{{ $sortUrl('name') }}">Nama <span aria-hidden="true">{{ $sort === 'name' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                <th scope="col"><a class="workspace-sort-link {{ $sort === 'type' ? 'active' : '' }}" href="{{ $sortUrl('type') }}">Jenis <span aria-hidden="true">{{ $sort === 'type' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                <th scope="col">Cakupan</th><th scope="col">Kuota cuti</th><th scope="col" class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
                @forelse($holidays as $holiday)
                    <tr data-holiday-id="{{ $holiday->getKey() }}">
                        <td data-label="Tanggal" class="fw-semibold text-nowrap">{{ $holiday->holiday_date?->format('d/m/Y') }}</td>
                        <td data-label="Nama">{{ $holiday->name }}@if($holiday->description)<small class="d-block text-secondary">{{ $holiday->description }}</small>@endif</td>
                        <td data-label="Jenis"><span class="badge text-bg-light border">{{ ['national' => 'Nasional', 'company' => 'Perusahaan', 'collective_leave' => 'Cuti bersama'][$holiday->type] ?? $holiday->type }}</span></td>
                        <td data-label="Cakupan">{{ $holiday->is_global ? 'Semua perusahaan' : $holiday->companies->pluck('name')->join(', ') }}</td>
                        <td data-label="Kuota cuti">@if($holiday->deduct_annual_leave)<span class="badge text-bg-warning">Mengurangi kuota</span>@else<span class="text-secondary">Tidak mengurangi</span>@endif</td>
                        <td data-label="Aksi" class="workspace-table-actions text-end">
                            @if(auth()->user()->can('update', $holiday) || auth()->user()->can('delete', $holiday))
                                <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="holiday-action-menu-{{ $holiday->getKey() }}" aria-controls="holiday-action-menu-{{ $holiday->getKey() }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi hari libur {{ $holiday->name }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                                <div id="holiday-action-menu-{{ $holiday->getKey() }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu">
                                    @can('update', $holiday)<a class="dropdown-item" role="menuitem" href="{{ route('workspace.hris.holidays.edit', $holiday) }}"><span class="workspace-table-action-icon is-edit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.8L19 8.4 15.6 5 4.8 15.8 4 20Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Ubah</span></a>@endcan
                                    @can('delete', $holiday)<form method="POST" action="{{ route('workspace.hris.holidays.destroy', $holiday) }}" data-confirm="Arsipkan hari libur ini?" data-confirm-action="Arsipkan">@csrf @method('DELETE')<button type="submit" class="dropdown-item text-danger" role="menuitem"><span class="workspace-table-action-icon is-danger"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-.8 13H6.8L6 7m4 4v5m4-5v5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><span>Arsipkan</span></button></form>@endcan
                                </div>
                            @else
                                <span class="text-secondary">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada hari libur pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="workspace-list-pagination"><div class="workspace-pagination-summary">Menampilkan <strong>{{ $holidays->firstItem() ?? 0 }}</strong>–<strong>{{ $holidays->lastItem() ?? 0 }}</strong> dari <strong>{{ $holidays->total() }}</strong> hari libur</div>{{ $holidays->onEachSide(1)->links() }}</div>
</div>
    </div>
</div>
@endsection

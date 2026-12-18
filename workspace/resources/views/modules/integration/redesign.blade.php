@extends('layouts.app', ['title' => 'Integrasi Odoo', 'wide' => true])

@section('content')
<div class="integration-page">
    <header class="integration-page-header">
        <div class="integration-page-heading"><span class="workspace-eyebrow">PLATFORM · CORE</span><h1>Integrasi Odoo</h1><p>Sinkronisasi referensi Odoo secara read-only untuk CRM, project, lembur, dan reimbursement.</p></div>
        <div class="integration-page-actions">
            @if(auth()->user()->can('manage_integration') || auth()->user()->can('run_integration_sync'))
                <div class="workspace-table-action">
                    <button class="btn btn-sm btn-primary workspace-table-action-toggle workspace-table-action-toggle--label" type="button" data-workspace-table-action-toggle data-menu-id="integration-header-actions" aria-controls="integration-header-actions" aria-haspopup="true" aria-expanded="false" aria-label="Aksi integrasi">Aksi integrasi <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
                    <div id="integration-header-actions" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                        @can('manage_integration')<form method="POST" action="{{ route('workspace.core.integration.test') }}">@csrf<button class="dropdown-item" type="submit" role="menuitem"><span class="workspace-table-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 12a8 8 0 0 1 16 0M7 12a5 5 0 0 1 10 0M10 12a2 2 0 0 1 4 0M12 12v7"/></svg></span>Uji koneksi</button></form>@endcan
                        @can('run_integration_sync')<form method="POST" action="{{ route('workspace.core.integration.sync') }}">@csrf<button class="dropdown-item" type="submit" role="menuitem"><span class="workspace-table-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.5 9A7 7 0 0 1 18 6l2 2M4 16l2 2a7 7 0 0 0 12.5-3"/></svg></span>Sinkronkan sekarang</button></form>
                        <form method="POST" action="{{ route('workspace.core.integration.initial') }}" onsubmit="return confirm('Mulai initial sync seluruh referensi Odoo?')">@csrf<button class="dropdown-item" type="submit" role="menuitem"><span class="workspace-table-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/><path d="m17 16 2 2 3-4"/></svg></span>Initial sync</button></form>@endcan
                    </div>
                </div>
            @endif
        </div>
    </header>
    @if(session('status'))<div class="alert alert-success py-2 mb-3" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2 mb-3" role="alert">{{ $errors->first() }}</div>@endif
    <section class="integration-stats-grid" aria-label="Ringkasan projection lokal">
        @php($stats = [['res_company', 'Perusahaan Odoo', 'building'], ['res_partner', 'Account & Contact', 'users'], ['crm_lead', 'Opportunity', 'spark'], ['project_project', 'Project', 'folder']])
        @foreach($stats as [$type, $label, $icon])
        <article class="integration-stat-card"><span class="integration-stat-icon" aria-hidden="true">
            @if($icon === 'building')<svg viewBox="0 0 24 24"><path d="M4 20h16M6 20V5l6-2 6 2v15M9 8h.01M15 8h.01M9 12h.01M15 12h.01M10 20v-4h4v4"/></svg>
            @elseif($icon === 'users')<svg viewBox="0 0 24 24"><path d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-4A4.5 4.5 0 0 0 3 18.5V20M9.5 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM16 3.2a3.5 3.5 0 0 1 0 6.8M17 14h.5a3.5 3.5 0 0 1 3.5 3.5V20"/></svg>
            @elseif($icon === 'spark')<svg viewBox="0 0 24 24"><path d="m12 3 1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3ZM19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15Z"/></svg>
            @else<svg viewBox="0 0 24 24"><path d="M3 7.5A2.5 2.5 0 0 1 5.5 5H10l2 2h6.5A2.5 2.5 0 0 1 21 9.5v8a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 17.5v-10Z"/></svg>@endif
        </span><div class="integration-stat-copy"><span>{{ $label }}</span><strong>{{ number_format($recordCounts[$type] ?? 0) }}</strong><small>projection lokal</small></div><span class="integration-stat-accent" aria-hidden="true"></span></article>
        @endforeach
    </section>
    <section class="integration-history-section">
        <div class="integration-section-heading"><div><span class="workspace-eyebrow">AKTIVITAS</span><h2>Riwayat sinkronisasi</h2><p>Proses berjalan melalui antrean dan tidak mengubah data di Odoo.</p></div>
        </div>
        <div data-workspace-ajax-table data-table-key="integration" data-page-param="page" data-table-label="riwayat sinkronisasi">
            <span class="visually-hidden" role="status" aria-live="polite" data-workspace-ajax-loading hidden>Memuat riwayat sinkronisasi…</span>
            <form method="GET" action="{{ route('workspace.core.integration') }}" class="workspace-list-filter-form integration-filter-form" data-workspace-ajax-filter data-client-validation="integration-list" novalidate><div class="row g-2 align-items-end">
                <div class="col-12 col-lg-5"><div class="workspace-floating-field"><input id="integration-filter-q" name="q" value="{{ request('q') }}" class="form-control" placeholder=" " maxlength="120"><label for="integration-filter-q" class="form-label">Cari pesan atau sumber</label></div></div>
                <div class="col-6 col-lg-2"><div class="workspace-floating-field"><select id="integration-filter-type" name="sync_type" class="form-select"><option value="">Semua jenis</option><option value="initial" @selected(request('sync_type') === 'initial')>Initial</option><option value="incremental" @selected(request('sync_type') === 'incremental')>Incremental</option></select><label for="integration-filter-type" class="form-label">Jenis sinkronisasi</label></div></div>
                <div class="col-6 col-lg-2"><div class="workspace-floating-field"><select id="integration-filter-status" name="status" class="form-select"><option value="">Semua status</option>@foreach(['running' => 'Berjalan', 'completed' => 'Selesai', 'failed' => 'Gagal'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select><label for="integration-filter-status" class="form-label">Status</label></div></div>
                <div class="col-6 col-lg-1"><div class="workspace-floating-field"><select id="integration-filter-per-page" name="per_page" class="form-select"><option value="10" @selected((int) request('per_page', 10) === 10)>10</option><option value="25" @selected((int) request('per_page') === 25)>25</option><option value="50" @selected((int) request('per_page') === 50)>50</option><option value="100" @selected((int) request('per_page') === 100)>100</option></select><label for="integration-filter-per-page" class="form-label">Baris</label></div></div>
                <div class="col-6 col-lg-2"><div class="workspace-filter-actions"><button class="btn btn-primary" type="submit">Terapkan</button><a class="btn btn-outline-secondary" href="{{ route('workspace.core.integration', ['per_page' => 10]) }}" data-workspace-ajax-reset>Reset</a></div></div>
            </div></form>
            <section class="workspace-table-card integration-table-card mt-3"><div class="alert alert-danger d-none m-3" role="alert" data-workspace-ajax-error></div><div class="integration-table-container" data-workspace-ajax-table-container data-table-owner="integration" data-workspace-table-view-root data-workspace-table-view-storage="workspace.core.integration.layout">@include('modules.integration._history-table', ['runs' => $runs])</div></section>
        </div>
    </section>
</div>
@endsection

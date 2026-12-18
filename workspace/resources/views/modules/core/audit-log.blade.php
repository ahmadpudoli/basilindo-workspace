@extends('layouts.app', ['title' => 'Audit trail'])

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <span class="workspace-form-kicker">Core</span>
        <h1 class="h3 mb-1">Audit trail</h1>
        <p class="text-secondary mb-0">Riwayat aktivitas pengguna dan perubahan data aplikasi.</p>
    </div>
</div>

<div class="workspace-audit-log-list" data-workspace-ajax-table data-table-key="audit-log">
<form method="GET" action="{{ route('workspace.core.audit-log') }}" class="workspace-list-filter-form workspace-audit-filter-card" data-workspace-ajax-filter>
    <div class="card-body">
        <div class="workspace-audit-filter-heading">
            <div><span class="workspace-form-kicker">Penyaringan</span><strong class="d-block">Cari aktivitas</strong></div>
        </div>
        <div class="workspace-audit-filter-grid">
            <div class="workspace-audit-filter-search"><div class="workspace-floating-field"><input id="audit-q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Aksi, route, atau IP address"><label class="form-label" for="audit-q">Pencarian</label></div></div>
            <div><div class="workspace-floating-field"><select id="audit-module" name="module" class="form-select"><option value="">Semua modul</option>@foreach($modules as $module)<option value="{{ $module }}" @selected($filters['module'] === $module)>{{ str($module)->headline() }}</option>@endforeach</select><label class="form-label" for="audit-module">Modul</label></div></div>
            <div><div class="workspace-floating-field"><select id="audit-actor" name="actor_id" class="form-select"><option value="">Semua pengguna</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected((string) $filters['actor_id'] === (string) $user->id)>{{ $user->name }}</option>@endforeach</select><label class="form-label" for="audit-actor">Pengguna</label></div></div>
            <div class="workspace-audit-range-field"><div class="workspace-date-range" data-workspace-date-range data-period="{{ $period }}" data-start="{{ $filters['from'] }}" data-end="{{ $filters['until'] }}"><div class="workspace-floating-field"><input id="audit-date-range" class="form-control" type="text" value="{{ \Illuminate\Support\Carbon::parse($filters['from'])->format('d/m/Y') }} - {{ \Illuminate\Support\Carbon::parse($filters['until'])->format('d/m/Y') }}" placeholder=" " readonly autocomplete="off" data-workspace-date-range-trigger aria-haspopup="dialog" aria-expanded="false" aria-label="Periode tanggal"><label class="form-label" for="audit-date-range">Periode tanggal</label></div><input type="hidden" name="period" value="{{ $period }}" data-workspace-date-range-period><input type="hidden" name="from" value="{{ $filters['from'] }}" data-workspace-date-range-start><input type="hidden" name="until" value="{{ $filters['until'] }}" data-workspace-date-range-end></div></div>
            <div><div class="workspace-floating-field"><select id="audit-per-page" name="per_page" class="form-select"><option value="10" @selected($perPage === 10)>10</option><option value="25" @selected($perPage === 25)>25</option><option value="50" @selected($perPage === 50)>50</option><option value="100" @selected($perPage === 100)>100</option></select><label class="form-label" for="audit-per-page">Baris per halaman</label></div></div>
            <div class="workspace-audit-filter-submit"><div class="workspace-filter-actions workspace-audit-filter-actions"><a href="{{ route('workspace.core.audit-log', ['from' => $filters['from'], 'until' => $filters['until']]) }}" class="btn btn-sm btn-outline-secondary" data-workspace-ajax-reset>Reset</a><button class="btn btn-primary btn-sm" type="submit">Terapkan</button></div></div>
            <input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="direction" value="{{ $direction }}">
        </div>
    </div>
</form>

<section class="workspace-table-card mt-3">
<div class="alert alert-danger d-none mx-3 mb-3" data-workspace-ajax-error role="alert"></div>
<div data-workspace-ajax-table-container data-table-owner="audit-log">@include('modules.partials.core-audit-log-table', ['events' => $events, 'sort' => $sort, 'direction' => $direction])@include('modules.partials.core-audit-log-modals', ['events' => $events])</div>
</section>
</div>

@if(false)
@foreach($events as $event)
    @php
        $oldJson = json_encode($event->old_values ?? new \stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $newJson = json_encode($event->new_values ?? new \stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $metadataJson = json_encode($event->metadata ?? new \stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    @endphp
    <div class="modal fade" id="audit-detail-{{ $event->id }}" tabindex="-1" aria-labelledby="audit-detail-label-{{ $event->id }}" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content workspace-audit-modal">
                <div class="modal-header">
                    <div><span class="workspace-form-kicker">Detail audit</span><h2 class="modal-title fs-5" id="audit-detail-label-{{ $event->id }}">{{ str($event->action)->headline() }}</h2></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="workspace-audit-detail-meta">
                        <div><small>Pengguna</small><strong>{{ $event->actor?->name ?: 'Sistem / anonim' }}</strong><span>{{ $event->actor?->email ?: '—' }}</span></div>
                        <div><small>Waktu</small><strong>{{ $event->created_at?->format('d/m/Y H:i:s') }}</strong><span>{{ $event->module ?: 'system' }}</span></div>
                        <div><small>IP / device</small><strong>{{ $event->ip_address ?: '—' }}</strong><span>{{ $event->device ?: '—' }}</span></div>
                        <div><small>Route</small><code>{{ $event->http_method ?: '—' }} {{ $event->route_name ?: '—' }}</code></div>
                        <div class="workspace-audit-detail-subject"><small>Subject</small><code>{{ $event->subject_type ?: '—' }}{{ $event->subject_id ? ' #'.$event->subject_id : '' }}</code></div>
                    </div>
                    <div class="workspace-audit-json-grid">
                        <section><div class="workspace-audit-json-heading"><h3>Sebelum</h3><span>old_values</span></div><pre class="workspace-audit-json">{{ $oldJson }}</pre></section>
                        <section><div class="workspace-audit-json-heading"><h3>Sesudah</h3><span>new_values</span></div><pre class="workspace-audit-json">{{ $newJson }}</pre></section>
                    </div>
                    <section class="workspace-audit-metadata-block"><div class="workspace-audit-json-heading"><h3>Konteks aksi</h3><span>metadata audit</span></div>@if($event->metadata)<pre class="workspace-audit-json">{{ $metadataJson }}</pre>@else<div class="workspace-audit-empty">Tidak ada konteks tambahan untuk aksi ini.</div>@endif</section>
                    <details class="workspace-audit-user-agent"><summary>User agent lengkap</summary><p>{{ $event->user_agent ?: '—' }}</p></details>
                </div>
            </div>
        </div>
    </div>
@endforeach
@endif
@endsection

@extends('layouts.app', ['title' => 'Queue & Job', 'wide' => true])
@section('content')
@php($sort = $sort ?? 'queued_at')
<section class="queue-monitor-page">
    <header class="queue-monitor-header">
        <div class="queue-monitor-heading"><span class="queue-monitor-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="5" rx="1.5"/><rect x="4" y="15" width="16" height="5" rx="1.5"/><path d="M8 6.5h.01M8 17.5h.01M12 9v6"/></svg></span><div><div class="workspace-eyebrow">PENGATURAN · MONITORING</div><h1>Queue &amp; Job</h1><p>Pantau proses latar belakang aplikasi.</p></div></div>
        <div class="queue-monitor-live"><span class="queue-live-dot"></span><div><small>Queue aktif</small><strong>{{ $queueName }}</strong></div><span class="queue-live-count">{{ number_format($queueSize) }} antrean</span></div>
    </header>
    <div data-workspace-ajax-table data-table-key="queue-jobs" data-table-label="log queue dan job">
        <span class="visually-hidden" role="status" aria-live="polite" data-workspace-ajax-loading hidden>Memuat log queue dan job…</span>
        <form method="GET" action="{{ route('workspace.core.queue-jobs') }}" class="workspace-list-filter-form workspace-list-filter-form--contained queue-filter-panel" data-workspace-ajax-filter>
            <input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="direction" value="{{ $direction }}">
            <div class="queue-filter-title"><div><span class="queue-filter-kicker">PENCARIAN</span><strong>Filter log</strong></div><span class="queue-result-count">{{ number_format($totalCount) }} hasil</span></div>
            <div class="queue-filter-fields">
                <label class="queue-filter-search"><span>Cari job atau ID</span><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Nama job, ID job..."></label>
                <label><span>Queue</span><select name="queue" class="form-select"><option value="">Semua queue</option>@foreach($queues as $queue)<option value="{{ $queue }}" @selected($filters['queue'] === $queue)>{{ $queue }}</option>@endforeach</select></label>
                <label><span>Status</span><select name="status" class="form-select"><option value="">Semua status</option>@foreach($statusLabels as $key => $label)<option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>@endforeach</select></label>
                <div class="workspace-date-range queue-filter-date-range" data-workspace-date-range data-period="custom" data-start="{{ $filters['from'] }}" data-end="{{ $filters['until'] }}">
                    <div class="workspace-floating-field"><input id="queue-jobs-date-range" class="form-control" type="text" value="{{ $filters['from'] && $filters['until'] ? \Illuminate\Support\Carbon::parse($filters['from'])->format('d/m/Y').' - '.\Illuminate\Support\Carbon::parse($filters['until'])->format('d/m/Y') : '' }}" placeholder=" " readonly autocomplete="off" data-workspace-date-range-trigger aria-haspopup="dialog" aria-expanded="false" aria-label="Rentang tanggal"><label class="form-label" for="queue-jobs-date-range">Rentang tanggal</label></div>
                    <input type="hidden" name="period" value="custom" data-workspace-date-range-period><input type="hidden" name="from" value="{{ $filters['from'] }}" data-workspace-date-range-start><input type="hidden" name="until" value="{{ $filters['until'] }}" data-workspace-date-range-end>
                </div>
                <label class="queue-filter-limit"><span>Tampilan</span><select name="per_page" class="form-select">@foreach([10, 25, 50, 100] as $size)<option value="{{ $size }}" @selected($perPage === $size)>{{ $size }} baris</option>@endforeach</select></label>
                <div class="queue-filter-actions workspace-filter-actions"><a href="{{ route('workspace.core.queue-jobs', ['q' => '', 'queue' => '', 'status' => '', 'from' => '', 'until' => '', 'period' => 'custom', 'per_page' => 10, 'sort' => 'queued_at', 'direction' => 'desc']) }}" class="btn btn-sm btn-outline-secondary" data-workspace-ajax-reset>Reset</a><button type="submit" class="btn btn-sm btn-primary workspace-filter-apply">Terapkan</button></div>
            </div>
            <div class="alert alert-danger d-none mt-3 mb-0" role="alert" data-workspace-ajax-error></div>
        </form>
        <div class="workspace-table-card workspace-table-card--queue-jobs queue-ajax-card mt-3" data-workspace-ajax-table-container data-table-owner="queue-jobs" data-workspace-table-view-root data-workspace-table-view-storage="workspace.core.queue-jobs.layout">@include('modules.core.queue-jobs-table')</div>
    </div>
    <p class="text-secondary small mt-3 mb-0">Riwayat eksekusi dicatat tanpa menyimpan payload sensitif.</p>
</section>
<div class="modal fade queue-job-detail-modal" id="queueJobDetailModal" tabindex="-1" aria-labelledby="queueJobDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><div><span class="queue-filter-kicker">QUEUE &amp; JOB</span><h2 class="modal-title" id="queueJobDetailTitle">Detail job</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body"><div class="queue-detail-hero"><span class="queue-monitor-icon"><svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="5" rx="1.5"/><rect x="4" y="15" width="16" height="5" rx="1.5"/><path d="M8 6.5h.01M8 17.5h.01M12 9v6"/></svg></span><div><small>Nama job</small><strong data-queue-job-field="name">—</strong><code data-queue-job-field="id">—</code></div><span class="queue-status-pill queue-status-queue" data-queue-job-field="status">—</span></div>
            <dl class="queue-detail-grid"><div><dt>Queue</dt><dd data-queue-job-field="queue">—</dd></div><div><dt>Koneksi</dt><dd data-queue-job-field="connection">—</dd></div><div><dt>Percobaan</dt><dd data-queue-job-field="attempts">—</dd></div><div><dt>Dijadwalkan</dt><dd data-queue-job-field="queued">—</dd></div><div><dt>Mulai</dt><dd data-queue-job-field="started">—</dd></div><div><dt>Selesai</dt><dd data-queue-job-field="finished">—</dd></div></dl>
            <section class="queue-detail-error"><span>Pesan error</span><pre data-queue-job-field="error">Tidak ada pesan error.</pre></section>
        </div><div class="modal-footer"><button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Tutup</button></div>
    </div></div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('queueJobDetailModal');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', (event) => {
        const data = event.relatedTarget?.dataset ?? {};
        for (const key of ['name', 'id', 'queue', 'connection', 'status', 'attempts', 'queued', 'started', 'finished']) {
            const target = modal.querySelector(`[data-queue-job-field="${key}"]`);
            if (target) target.textContent = data[`job${key[0].toUpperCase()}${key.slice(1)}`] || '—';
        }
        const error = modal.querySelector('[data-queue-job-field="error"]');
        if (error) error.textContent = data.jobError || 'Tidak ada pesan error.';
    });
});
</script>
@endpush

@php($sortUrl = fn (string $column) => route('workspace.core.queue-jobs', array_merge($filters, ['per_page' => $perPage, 'sort' => $column, 'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc', 'page' => 1])))
<div class="queue-kpi-grid">
    @foreach($statusLabels as $key => $label)
        <a class="queue-kpi-card queue-kpi-{{ $statusStyles[$key] }} {{ $filters['status'] === $key ? 'is-selected' : '' }}" href="{{ route('workspace.core.queue-jobs', array_merge($filters, ['per_page' => $perPage, 'sort' => $sort, 'direction' => $direction, 'status' => $filters['status'] === $key ? '' : $key, 'page' => 1]) ) }}" data-workspace-ajax-filter-link>
            <span class="queue-kpi-mark" aria-hidden="true">{{ ['queued' => '…', 'processing' => '↻', 'succeeded' => '✓', 'failed' => '!'][$key] }}</span><span class="queue-kpi-copy"><small>{{ $label }}</small><strong>{{ number_format((int) ($counts[$key] ?? 0)) }}</strong></span><span class="queue-kpi-caption">log job <span aria-hidden="true">↗</span></span>
        </a>
    @endforeach
</div>
<div class="d-flex justify-content-end align-items-center gap-2 px-3 pt-3"><span class="small text-secondary">Tampilan</span><div class="workspace-table-view-toggle" role="group" aria-label="Tampilan tabel"><button type="button" class="workspace-table-view-button" data-workspace-table-view="table" aria-pressed="true">Tabel</button><button type="button" class="workspace-table-view-button" data-workspace-table-view="card" aria-pressed="false">Kartu</button></div></div>
<div class="table-responsive">
    <table class="table queue-jobs-table workspace-data-table align-middle mb-0">
        <thead><tr>
            @foreach(['job_name' => 'Job', 'queue_name' => 'Queue', 'status' => 'Status', 'queued_at' => 'Dijadwalkan', 'started_at' => 'Mulai', 'finished_at' => 'Selesai', 'attempts' => 'Percobaan'] as $column => $label)
                <th><a class="workspace-sort-link" data-workspace-ajax-sort href="{{ $sortUrl($column) }}">{{ $label }} @if($sort === $column)<span aria-hidden="true">{{ $direction === 'asc' ? '↑' : '↓' }}</span>@else<span aria-hidden="true">↕</span>@endif</a></th>
            @endforeach
            <th class="text-end">Aksi</th>
        </tr></thead>
        <tbody>
        @forelse($jobs as $job)
            <tr data-queue-job-row>
                <td data-label="Job"><div class="queue-job-card-main"><strong class="queue-job-name">{{ class_basename($job->job_name) }}</strong><small class="queue-job-class">{{ $job->job_name }}</small><small class="queue-job-id">ID {{ $job->job_id ?: '—' }}</small></div></td>
                <td data-label="Queue"><span class="queue-name-pill">{{ $job->queue_name ?: '—' }}</span></td>
                <td data-label="Status"><span class="queue-status-pill queue-status-{{ $statusStyles[$job->status] ?? 'queue' }}"><i></i>{{ $statusLabels[$job->status] ?? ucfirst($job->status) }}</span></td>
                <td data-label="Dijadwalkan">{{ $job->queued_at?->format('d/m/Y H:i:s') ?: '—' }}</td>
                <td data-label="Mulai">{{ $job->started_at?->format('d/m/Y H:i:s') ?: '—' }}</td>
                <td data-label="Selesai">{{ $job->finished_at?->format('d/m/Y H:i:s') ?: '—' }}</td>
                <td data-label="Percobaan">{{ $job->attempts }}</td>
                <td data-label="Aksi" class="queue-action-cell">
                    @php($menuId = 'queue-job-action-menu-'.$job->getKey())
                    <div class="workspace-table-action">
                        <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $menuId }}" aria-controls="{{ $menuId }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi {{ class_basename($job->job_name) }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                        <div id="{{ $menuId }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                            <button type="button" class="dropdown-item" role="menuitem" data-bs-toggle="modal" data-bs-target="#queueJobDetailModal" data-job-name="{{ $job->job_name }}" data-job-id="{{ $job->job_id }}" data-job-queue="{{ $job->queue_name }}" data-job-connection="{{ $job->connection_name }}" data-job-status="{{ $statusLabels[$job->status] ?? ucfirst($job->status) }}" data-job-attempts="{{ $job->attempts }}" data-job-queued="{{ $job->queued_at?->format('d/m/Y H:i:s') ?: '—' }}" data-job-started="{{ $job->started_at?->format('d/m/Y H:i:s') ?: '—' }}" data-job-finished="{{ $job->finished_at?->format('d/m/Y H:i:s') ?: '—' }}" data-job-error="{{ $job->error_message ?: '' }}"><span class="workspace-table-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg></span>Detail job</button>
                            @if($job->status === 'failed' && $job->attempts >= ($job->max_attempts ?? (int) config('workers.max_attempts', 3)))
                                @can('retry_queue_jobs')<form method="POST" action="{{ route('workspace.core.queue-jobs.retry', $job) }}" data-confirm="Job {{ class_basename($job->job_name) }} akan dimasukkan kembali ke antrean dan dijalankan ulang. Lanjutkan?" data-confirm-action="Antrikan ulang">@csrf<button type="submit" class="dropdown-item" role="menuitem"><span class="workspace-table-action-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.5 9A7 7 0 0 1 18 6l2 2M4 16l2 2a7 7 0 0 0 12.5-3"/></svg></span>Antrikan ulang</button></form>
                                @else<button type="button" class="dropdown-item queue-action-retry-locked" disabled title="Hubungi administrator untuk meminta permission retry_queue_jobs."><span class="workspace-table-action-icon">↻</span><span>Antrikan ulang <small>Perlu akses retry_queue_jobs</small></span></button>@endcan
                            @endif
                        </div>
                    </div>
                </td>
            </tr>
        @empty<tr><td colspan="8"><div class="queue-empty-state"><span>⌕</span><strong>Tidak ada log yang cocok</strong><small>Ubah filter atau reset pencarian untuk melihat log lainnya.</small></div></td></tr>@endforelse
        </tbody>
    </table>
</div>
<footer class="queue-log-footer"><span>Menampilkan {{ $jobs->firstItem() ?? 0 }}–{{ number_format($jobs->lastItem() ?? 0) }} dari {{ number_format($jobs->total()) }} log</span>{{ $jobs->links() }}</footer>

@php
    $statusLabels = ['queued' => 'Dalam antrean', 'processing' => 'Diproses', 'sent' => 'Terkirim', 'failed' => 'Gagal'];
    $statusStyles = ['queued' => 'queue', 'processing' => 'processing', 'sent' => 'success', 'failed' => 'failed'];
    $sortUrl = fn (string $column) => route('workspace.core.email-queue', array_merge($filters, ['per_page' => $perPage, 'sort' => $column, 'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc', 'page' => 1]));
    $columns = ['recipient' => 'Penerima', 'subject' => 'Subjek', 'template' => 'Template', 'status' => 'Status', 'attempts' => 'Percobaan', 'queued_at' => 'Masuk antrean', 'sent_at' => 'Terkirim'];
@endphp
<div class="queue-kpi-grid">
    @foreach($statusLabels as $key => $label)
        <a class="queue-kpi-card queue-kpi-{{ $statusStyles[$key] }} {{ $filters['status'] === $key ? 'is-selected' : '' }}" data-workspace-ajax-filter-link href="{{ route('workspace.core.email-queue', array_merge($filters, ['status' => $filters['status'] === $key ? '' : $key, 'page' => 1, 'per_page' => $perPage])) }}">
            <span class="queue-kpi-mark" aria-hidden="true">{{ ['queued' => '…', 'processing' => '↻', 'sent' => '✓', 'failed' => '!'][$key] }}</span>
            <span class="queue-kpi-copy"><small>{{ $label }}</small><strong>{{ number_format((int) ($counts[$key] ?? 0)) }}</strong></span>
            <span class="queue-kpi-caption">email <span aria-hidden="true">↗</span></span>
        </a>
    @endforeach
</div>
<div class="queue-log-heading">
    <div><span class="queue-filter-kicker">AKTIVITAS</span><h2>Log pengiriman email</h2><p>Body email tersimpan terenkripsi dan tidak ditampilkan di halaman monitor.</p></div>
    <div class="queue-log-heading-actions">
        <span class="queue-result-count">{{ number_format($resultCount) }} hasil</span>
        @can('view_queue_jobs')<a class="btn btn-sm btn-outline-primary" href="{{ route('workspace.core.queue-jobs') }}">Log job umum <span aria-hidden="true">↗</span></a>@endcan
    </div>
</div>
<div class="workspace-table-card email-queue-table-card">
        <div class="workspace-table-view-toggle" data-workspace-table-view-root data-workspace-table-view-storage="workspace.core.email-queue.layout" role="group" aria-label="Pilihan tampilan antrean email">
            <span>Tampilan</span><button type="button" data-workspace-table-view="table" aria-pressed="true">Tabel</button><button type="button" data-workspace-table-view="card" aria-pressed="false">Kartu</button>
        </div>
        <div class="table-responsive email-queue-table-responsive">
            <table class="workspace-data-table table queue-jobs-table email-queue-table align-middle mb-0">
                <thead><tr>
                    @foreach($columns as $column => $label)
                        <th><a class="workspace-sort-link" data-workspace-ajax-sort href="{{ $sortUrl($column) }}">{{ $label }} @if($sort === $column)<span class="queue-sort-indicator" aria-hidden="true">{{ $direction === 'asc' ? '↑' : '↓' }}</span>@else<span class="queue-sort-muted" aria-hidden="true">↕</span>@endif</a></th>
                    @endforeach
                    <th class="text-end">Aksi</th>
                </tr></thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr data-email-queue-row>
                            <td data-label="Penerima"><strong class="email-recipient">{{ $log->recipient }}</strong><small class="email-log-id">Email #{{ $log->id }}</small></td>
                            <td data-label="Subjek" class="email-subject">{{ $log->subject }}</td>
                            <td data-label="Template"><span class="queue-name-pill">{{ $log->template }}</span></td>
                            <td data-label="Status"><span class="queue-status-pill queue-status-{{ $statusStyles[$log->status] ?? 'queue' }}"><i></i>{{ $statusLabels[$log->status] ?? ucfirst($log->status) }}</span></td>
                            <td data-label="Percobaan">{{ $log->attempts }}</td>
                            <td data-label="Masuk antrean" class="text-nowrap">{{ $log->queued_at?->format('d/m/Y H:i:s') ?: '—' }}</td>
                            <td data-label="Terkirim" class="text-nowrap">{{ $log->sent_at?->format('d/m/Y H:i:s') ?: '—' }}</td>
                            <td data-label="Aksi" class="queue-action-cell">
                                @php($menuId = 'email-action-menu-'.$log->id)
                                <div class="workspace-table-action">
                                    <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $menuId }}" aria-controls="{{ $menuId }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk email {{ $log->id }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                                    <div id="{{ $menuId }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                                        <button type="button" class="dropdown-item" role="menuitem" data-bs-toggle="modal" data-bs-target="#emailLogDetailModal"
                                            data-email-id="{{ $log->id }}" data-email-recipient="{{ $log->recipient }}" data-email-subject="{{ $log->subject }}"
                                            data-email-template="{{ $log->template }}" data-email-status="{{ $statusLabels[$log->status] ?? ucfirst($log->status) }}"
                                            data-email-attempts="{{ $log->attempts }}" data-email-queued="{{ $log->queued_at?->format('d/m/Y H:i:s') ?: '—' }}"
                                            data-email-sent="{{ $log->sent_at?->format('d/m/Y H:i:s') ?: '—' }}" data-email-error="{{ $log->error_message ?: '' }}">
                                            <span class="workspace-table-action-icon text-primary" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10.8" cy="10.8" r="6.5"/><path d="m16 16 4.2 4.2M10.8 8v3.2l2.1 1.3"/></svg></span>Detail email
                                        </button>
                                        @if($log->status === 'failed' && $log->attempts >= \App\Modules\Core\Notifications\Jobs\SendEmailNotification::MAX_ATTEMPTS)
                                            @can('retry_queue_jobs')
                                                <form method="POST" action="{{ route('workspace.core.email-queue.retry', $log) }}" data-confirm="Email ke {{ $log->recipient }} sudah gagal setelah {{ $log->attempts }} percobaan. Masukkan kembali ke antrean?" data-confirm-action="Antrikan ulang">
                                                    @csrf<button type="submit" class="dropdown-item" role="menuitem"><span class="workspace-table-action-icon text-warning" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 7v5h-5M4.8 10a7.5 7.5 0 0 1 12.8-3L20 9M4 17v-5h5m10.2 2a7.5 7.5 0 0 1-12.8 3L4 15"/></svg></span>Antrikan ulang</button>
                                                </form>
                                            @else
                                                <button type="button" class="dropdown-item" role="menuitem" disabled title="Hubungi administrator untuk meminta permission retry_queue_jobs."><span class="workspace-table-action-icon text-secondary" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 4 6v5c0 5 3.4 8.5 8 10 4.6-1.5 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg></span>Antrikan ulang</button>
                                            @endcan
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="queue-empty-state"><span aria-hidden="true">✉</span><strong>Belum ada antrean email</strong><small>Ubah filter atau reset pencarian untuk melihat catatan lainnya.</small></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="queue-log-footer workspace-list-pagination"><span>Menampilkan {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} dari {{ number_format($logs->total()) }} email</span>{{ $logs->links() }}</footer>
</div>

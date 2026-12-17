@php
    $sortColumns = ['created_at' => 'Waktu', 'sync_type' => 'Jenis', 'status' => 'Status', 'processed_count' => 'Diproses', 'created_count' => 'Baru', 'updated_count' => 'Diperbarui', 'failed_count' => 'Gagal'];
    $sortUrl = function (string $column): string {
        $query = request()->query();
        $query['sort'] = $column;
        $query['direction'] = request('sort') === $column && request('direction', 'desc') === 'asc' ? 'desc' : 'asc';
        $query['page'] = 1;
        unset($query['partial']);
        return route('workspace.core.integration').'?'.http_build_query($query);
    };
@endphp
<div class="d-flex justify-content-end align-items-center gap-2 px-3 pt-3">
    <span class="small text-secondary">Tampilan</span>
    <div class="workspace-table-view-toggle" role="group" aria-label="Tampilan tabel"><button type="button" class="btn btn-sm btn-outline-primary active" data-workspace-table-view="table" aria-pressed="true">Tabel</button><button type="button" class="btn btn-sm btn-outline-primary" data-workspace-table-view="card" aria-pressed="false">Kartu</button></div>
</div>
<div class="integration-table-toolbar"><div><strong>{{ number_format($runs->total()) }}</strong><span>riwayat sinkronisasi</span></div><span class="integration-table-range">Menampilkan {{ $runs->firstItem() ?: 0 }}–{{ $runs->lastItem() ?: 0 }} dari {{ $runs->total() }}</span></div>
<div class="table-responsive"><table class="table table-hover workspace-data-table workspace-data-table--integration integration-history-table mb-0"><thead><tr>
    @foreach($sortColumns as $column => $label)
        @php($active = request('sort', 'created_at') === $column)
        @php($indicator = $active ? (request('direction', 'desc') === 'asc' ? '↑' : '↓') : '↕')
        <th><a href="{{ $sortUrl($column) }}" class="workspace-sort-link {{ $active ? 'active' : '' }}" data-workspace-ajax-sort>{{ $label }} <span>{{ $indicator }}</span></a></th>
    @endforeach
    <th>Pesan</th>
</tr></thead><tbody>
@forelse($runs as $run)
    <tr><td class="text-nowrap">{{ $run->created_at?->format('d/m/Y H:i') }}</td><td><span class="integration-type-pill">{{ $run->sync_type === 'initial' ? 'Initial' : 'Incremental' }}</span></td><td><span class="badge text-bg-{{ $run->status === 'completed' ? 'success' : ($run->status === 'failed' ? 'danger' : 'warning') }}">{{ $run->status === 'completed' ? 'Selesai' : ($run->status === 'failed' ? 'Gagal' : 'Berjalan') }}</span></td><td>{{ number_format($run->processed_count) }}</td><td>{{ number_format($run->created_count) }}</td><td>{{ number_format($run->updated_count) }}</td><td>{{ number_format($run->failed_count) }}</td><td><span class="workspace-table-cell-wrap integration-message" title="{{ $run->message }}">{{ $run->message ?: '—' }}</span></td></tr>
@empty
    <tr><td colspan="8"><div class="integration-empty-state"><span class="integration-empty-icon" aria-hidden="true">↻</span><strong>Belum ada riwayat sinkronisasi</strong><span>Coba ubah filter atau jalankan sinkronisasi Odoo.</span></div></td></tr>
@endforelse
</tbody></table></div>
<div class="workspace-list-pagination"><span class="workspace-pagination-summary">Menampilkan {{ $runs->firstItem() ?: 0 }}–{{ $runs->lastItem() ?: 0 }} dari {{ $runs->total() }} riwayat</span>{{ $runs->links() }}</div>

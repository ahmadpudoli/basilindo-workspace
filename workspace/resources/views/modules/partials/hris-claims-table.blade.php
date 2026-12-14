<div class="table-responsive">
    <table class="table workspace-data-table workspace-data-table--claims claim-list-table align-middle mb-0">
        <thead>
            <tr>
                <th>Nomor</th>
                <th>Karyawan</th>
                <th>Jenis</th>
                <th>Kategori</th>
                <th>
                    <a class="workspace-sort-link" href="{{ request()->fullUrlWithQuery(['sort' => 'amount', 'direction' => $sort === 'amount' && $direction === 'asc' ? 'desc' : 'asc']) }}">Nominal</a>
                </th>
                <th>Status pengajuan</th>
                <th>Status pembayaran</th>
                <th class="text-end">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                <tr data-claim-id="{{ $item->getKey() }}">
                    <td data-label="Nomor">@include('modules.partials.hris-claim-request-date', ['claim' => $item, 'requestNumberClass' => 'claim-request-number', 'requestDateClass' => 'small text-secondary'])</td>
                    <td data-label="Karyawan"><div class="fw-semibold">{{ $item->employee?->full_name ?? '-' }}</div></td>
                    <td data-label="Jenis">{{ $item->type === 'cash_advance' ? 'Cash Advance' : 'Reimbursement' }}</td>
                    <td data-label="Kategori">
                        <div class="d-flex flex-wrap gap-1">
                            @php($claimCategories = $item->expenseItems->pluck('category')->filter()->unique()->values())
                            @forelse($claimCategories->take(3) as $claimCategory)
                                <span class="badge rounded-pill text-bg-light border">{{ $claimCategory }}</span>
                            @empty
                                <span>{{ $item->category ?: '—' }}</span>
                            @endforelse
                        </div>
                    </td>
                    <td data-label="Nominal">{{ $item->currency }} {{ number_format((float) $item->amount, 2, ',', '.') }}</td>
                    <td data-label="Status pengajuan">
                        <span class="badge text-bg-{{ in_array($item->status, ['approved','completed'], true) ? 'success' : ($item->status === 'rejected' ? 'danger' : 'warning') }}">{{ $item->status_label }}</span>
                        @if(in_array($item->status, ['approved', 'completed'], true) && $item->approval_completed_at)
                            <div class="small text-secondary mt-1">Disetujui {{ $item->approval_completed_at->timezone(config('app.timezone'))->translatedFormat('d M Y') }}</div>
                        @elseif($item->status === 'rejected' && ($rejectionEvent = $item->approvalEvents->last()))
                            <div class="small text-secondary mt-1">Ditolak {{ $rejectionEvent->created_at?->timezone(config('app.timezone'))->translatedFormat('d M Y') }}</div>
                        @endif
                    </td>
                    <td data-label="Status pembayaran">
                        @if($item->type === 'reimbursement')
                            <span class="badge text-bg-{{ $item->payment_status === 'paid' ? 'success' : ($item->payment_status === 'pending_payment' ? 'warning' : 'secondary') }}">{{ $item->payment_status_label ?? 'Belum ada' }}</span>
                            @if($item->payment_status === 'paid' && $item->paid_at)
                                <div class="small text-secondary mt-1">Dibayar {{ $item->paid_at->timezone(config('app.timezone'))->translatedFormat('d M Y') }}</div>
                            @endif
                        @else
                            <span class="text-secondary">—</span>
                        @endif
                    </td>
                    <td data-label="Aksi" class="text-end">
                        <div class="d-flex justify-content-end flex-wrap gap-1">
                            @can('view', $item)
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('workspace.hris.claims.show', $item) }}">Detail</a>
                            @endcan
                            @if($item->status === 'needs_revision' && auth()->user()->can('update', $item))
                                <a class="btn btn-sm btn-primary" href="{{ route('workspace.hris.claims.edit', $item) }}">Revisi</a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-5">Belum ada pengajuan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="card-footer bg-white workspace-list-pagination">
    <div class="workspace-pagination-summary">Menampilkan <strong>{{ $items->firstItem() ?? 0 }}</strong>–<strong>{{ $items->lastItem() ?? 0 }}</strong> dari <strong>{{ $items->total() }}</strong> pengajuan</div>
    {{ $items->onEachSide(1)->links() }}
</div>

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
                    <td data-label="Aksi" class="workspace-table-actions text-end">
                        @php($claimActionMenuId = 'claim-action-menu-'.$item->getKey())
                        <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $claimActionMenuId }}" aria-controls="{{ $claimActionMenuId }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi pengajuan {{ $item->request_number }}">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                        </button>
                        <div id="{{ $claimActionMenuId }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                            @can('view', $item)
                                <a class="dropdown-item" role="menuitem" href="{{ route('workspace.hris.claims.show', $item) }}">
                                    <span class="workspace-table-action-icon is-view"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg></span><span>Detail</span>
                                </a>
                            @endcan
                            @if($item->status === 'needs_revision' && auth()->user()->can('update', $item))
                                <a class="dropdown-item" role="menuitem" href="{{ route('workspace.hris.claims.edit', $item) }}">
                                    <span class="workspace-table-action-icon is-edit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.8L19 8.4 15.6 5 4.8 15.8 4 20Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Revisi</span>
                                </a>
                            @endif
                            @if($item->status === 'draft' && auth()->user()->can('update', $item))
                                <a class="dropdown-item" role="menuitem" href="{{ route('workspace.hris.claims.edit', $item) }}">
                                    <span class="workspace-table-action-icon is-edit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.8L19 8.4 15.6 5 4.8 15.8 4 20Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Edit draft</span>
                                </a>
                                <form method="POST" action="{{ route('workspace.hris.claims.destroy', $item) }}" data-workspace-ajax-mutation data-claim-draft-delete data-confirm="Hapus draft reimbursement ini? Draft tidak dapat dipulihkan." data-confirm-action="Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dropdown-item text-danger" role="menuitem"><span class="workspace-table-action-icon is-danger"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-.8 13H6.8L6 7m4 4v5m4-5v5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Hapus draft</span></button>
                                </form>
                            @endif
                            @if($item->type === 'reimbursement' && $item->status === 'approved' && $item->finance_approved_at)
                                @can('print', $item)
                                    <a class="dropdown-item" role="menuitem" href="{{ route('workspace.hris.claims.print', $item) }}" target="_blank" rel="noopener">
                                        <span class="workspace-table-action-icon is-print"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 8V3.5h10V8M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2M7 14h10v6.5H7V14Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M17.5 11.5h.01" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg></span><span>Cetak dokumen</span>
                                    </a>
                                @endcan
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

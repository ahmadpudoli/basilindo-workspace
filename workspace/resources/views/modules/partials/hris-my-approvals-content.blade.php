@php
    $tabs = [
        'leave' => ['label' => 'Cuti & Sakit', 'count' => $tabCounts['leave']],
        'overtime' => ['label' => 'Lembur', 'count' => $tabCounts['overtime']],
        'claims' => ['label' => 'Reimbursement & Cash Advance', 'count' => $tabCounts['claims']],
    ];
    $tabUrl = fn (string $key) => request()->fullUrlWithQuery(['tab' => $key, 'page' => 1]);
    $sortUrl = fn (string $column) => request()->fullUrlWithQuery(['sort' => $column, 'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc', 'page' => 1]);
    $stageLabels = ['manager' => 'Atasan', 'hr' => 'HR', 'finance' => 'Finance', 'final' => 'Approver final'];
    $actionLabels = ['approve' => 'Menyetujui', 'reject' => 'Menolak', 'request_revision' => 'Meminta revisi'];
@endphp

<nav class="hris-my-approvals-tabs mb-3" role="tablist" aria-label="Jenis pengajuan yang melibatkan Anda">
    @foreach($tabs as $key => $data)
        <a class="hris-my-approvals-tab {{ $tab === $key ? 'is-active' : '' }}" href="{{ $tabUrl($key) }}" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" aria-current="{{ $tab === $key ? 'page' : 'false' }}" data-workspace-ajax-sort>
            <span class="hris-my-approvals-tab-label">{{ $data['label'] }}</span><span class="hris-my-approvals-tab-count">{{ number_format($data['count'], 0, ',', '.') }}</span>
        </a>
    @endforeach
</nav>

@include('modules.partials.hris-my-approvals-kpis')

<section class="workspace-table-card">
    <div class="workspace-table-view-toggle" role="group" aria-label="Pilihan tampilan daftar pengajuan">
        <span>Tampilan</span>
        <button type="button" data-workspace-approvals-layout="table" aria-pressed="true"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5.5h16v13H4zM4 10h16M9 5.5v13" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>Tabel</button>
        <button type="button" data-workspace-approvals-layout="card" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="4.5" width="16" height="6" rx="1.5" stroke="currentColor" stroke-width="1.7"/><rect x="4" y="13.5" width="16" height="6" rx="1.5" stroke="currentColor" stroke-width="1.7"/></svg>Kartu</button>
    </div>
    <div class="table-responsive workspace-my-approvals-table-wrap">
        <table class="table align-middle mb-0 workspace-data-table workspace-data-table--my-approvals">
            <thead><tr>
                <th scope="col"><a class="workspace-sort-link {{ $sort === 'request_number' ? 'active' : '' }}" href="{{ $sortUrl('request_number') }}" data-workspace-ajax-sort aria-sort="{{ $sort === 'request_number' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' }}">Nomor pengajuan <span aria-hidden="true">{{ $sort === 'request_number' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                <th scope="col"><a class="workspace-sort-link {{ $sort === 'employee' ? 'active' : '' }}" href="{{ $sortUrl('employee') }}" data-workspace-ajax-sort aria-sort="{{ $sort === 'employee' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' }}">Pemohon <span aria-hidden="true">{{ $sort === 'employee' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                <th scope="col">Perusahaan</th><th scope="col">Ringkasan</th><th scope="col">Keterlibatan</th>
                <th scope="col"><a class="workspace-sort-link {{ $sort === 'created_at' ? 'active' : '' }}" href="{{ $sortUrl('created_at') }}" data-workspace-ajax-sort aria-sort="{{ $sort === 'created_at' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' }}">Diajukan <span aria-hidden="true">{{ $sort === 'created_at' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                <th scope="col" class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
            @forelse($items as $item)
                @php
                    $step = $stageLabels[$item->my_approval_step] ?? 'Approval';
                    $involvementLabel = $item->my_approval_is_active ? 'Menunggu tindakan · '.$step : 'Riwayat · '.($actionLabels[$item->my_approval_action] ?? 'Terlibat').' · '.$step;
                    $involvementBadgeClass = $item->my_approval_is_active
                        ? 'text-bg-warning'
                        : match ($item->my_approval_action) {
                            'approve' => 'text-bg-success',
                            'reject' => 'text-bg-danger',
                            'request_revision' => 'text-bg-info',
                            default => 'text-bg-secondary',
                        };
                    $requestNumberClass = match ($tab) {
                        'leave' => 'workspace-leave-request-number',
                        'overtime' => 'overtime-request-number',
                        default => 'claim-summary-request-number',
                    };
                    $type = match($tab) { 'leave' => 'leave', 'overtime' => 'overtime', default => 'claim' };
                    $typeLabel = match($tab) { 'leave' => $item->type === 'sick' ? 'Sakit' : 'Cuti', 'overtime' => 'Lembur', default => $item->type === 'cash_advance' ? 'Cash Advance' : 'Reimbursement' };
                    $summary = match($tab) {
                        'leave' => $item->date_list.' · '.number_format((int) $item->total_days, 0, ',', '.').' hari',
                        'overtime' => $item->entries_count.' rincian · '.intdiv((int) $item->duration_minutes, 60).'j '.((int) $item->duration_minutes % 60).'m',
                        default => $item->currency.' '.number_format((float) $item->amount, 0, ',', '.'),
                    };
                    $rowId = 'my-approval-'.$tab.'-'.$item->getKey();
                @endphp
                <tr data-my-approval-row>
                    <td class="text-break" data-label="Nomor pengajuan"><div class="{{ $requestNumberClass }}">{{ $item->request_number ?: '—' }}</div><small class="d-block text-secondary">{{ $typeLabel }}</small></td>
                    <td data-label="Pemohon"><div>{{ $item->employee?->full_name ?? '—' }}</div><small class="d-block text-secondary">{{ $item->employee?->employee_number ?? '—' }}</small></td>
                    <td data-label="Perusahaan"><div>{{ $item->employee?->company?->name ?? '—' }}</div></td>
                    <td data-label="Ringkasan"><div>{{ $summary }}</div></td>
                    <td data-label="Keterlibatan"><span class="badge rounded-pill {{ $involvementBadgeClass }}">{{ $involvementLabel }}</span><small class="d-block text-secondary mt-1">Status: {{ $item->status_label ?? ucfirst(str_replace('_', ' ', $item->status)) }}</small></td>
                    <td data-label="Diajukan"><div>{{ $item->effective_submission_date?->format('d/m/Y H:i') ?? $item->created_at?->format('d/m/Y H:i') ?? '—' }}</div></td>
                    <td class="workspace-table-actions text-end" data-label="Aksi">
                        <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $rowId }}-menu" aria-controls="{{ $rowId }}-menu" aria-haspopup="true" aria-expanded="false" aria-label="Aksi {{ $typeLabel }} {{ $item->request_number }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                        <div id="{{ $rowId }}-menu" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                            <a class="dropdown-item" role="menuitem" href="{{ route('workspace.hris.approval-detail', ['type' => $type, 'id' => $item->getKey(), 'step' => $item->my_approval_step, 'history' => $item->my_approval_is_active ? null : 1, 'return' => route('workspace.hris.my-approvals', request()->except('partial'))]) }}"><span class="workspace-table-action-icon is-view"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.7"/></svg></span><span>{{ $item->my_approval_is_active ? 'Tinjau & putuskan' : 'Lihat riwayat' }}</span></a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-5">Belum ada pengajuan yang melibatkan Anda pada tab ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="workspace-list-pagination"><div class="workspace-pagination-summary">Menampilkan <strong>{{ $items->firstItem() ?? 0 }}</strong>–<strong>{{ $items->lastItem() ?? 0 }}</strong> dari <strong>{{ $items->total() }}</strong> pengajuan</div>{{ $items->onEachSide(1)->links() }}</div>
</section>

@extends('layouts.app', ['title' => 'Persetujuan HRIS'])

@section('content')
    <div class="mb-4">
        <div class="text-uppercase text-secondary small fw-semibold mb-2">Kehadiran &amp; claim</div>
        <h1 class="h3 mb-1">Persetujuan HRIS</h1>
        <p class="text-secondary mb-0">Semua pengajuan yang membutuhkan tindakan Anda ditampilkan dalam satu tabel.</p>
    </div>

    <form method="GET" action="{{ route('workspace.hris.approvals') }}" data-workspace-ajax-filter data-workspace-ajax-table data-table-key="hris-approvals" data-table-label="persetujuan HRIS" class="card border-0 shadow-sm mb-3 workspace-list-filter-form">
        <div class="row g-3 align-items-end">
            <div class="col-lg-4"><label class="form-label" for="hris-approvals-search">Pencarian</label><input id="hris-approvals-search" name="q" value="{{ $search }}" maxlength="120" class="form-control" placeholder="Cari nama atau NIP pemohon"></div>
            <div class="col-lg-2"><label class="form-label" for="hris-approvals-type">Jenis</label><select id="hris-approvals-type" name="type" class="form-select"><option value="">Semua jenis</option><option value="leave" @selected($typeFilter === 'leave')>Cuti &amp; sakit</option><option value="overtime" @selected($typeFilter === 'overtime')>Lembur</option><option value="claim" @selected($typeFilter === 'claim')>Claim</option></select></div>
            <div class="col-lg-2"><label class="form-label" for="hris-approvals-step">Tahap</label><select id="hris-approvals-step" name="step" class="form-select"><option value="">Semua tahap</option><option value="manager" @selected($stepFilter === 'manager')>Atasan</option><option value="hr" @selected($stepFilter === 'hr')>HR</option></select></div>
            <div class="col-lg-2"><label class="form-label" for="hris-approvals-limit">Baris</label><select id="hris-approvals-limit" name="limit" class="form-select"><option value="10" @selected($perPage === 10)>10</option><option value="25" @selected($perPage === 25)>25</option><option value="50" @selected($perPage === 50)>50</option><option value="100" @selected($perPage === 100)>100</option></select></div>
            <div class="col-lg-2"><div class="workspace-filter-actions"><a href="{{ route('workspace.hris.approvals', ['limit' => 10, 'sort' => 'created_at', 'direction' => 'desc']) }}" data-workspace-ajax-reset class="btn btn-outline-secondary">Reset</a><button class="btn btn-primary" type="submit">Terapkan</button></div></div>
            <div class="col-12"><div class="alert alert-danger d-none mb-0" data-workspace-ajax-error role="alert"></div></div>
        </div>
        <input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="direction" value="{{ $direction }}">
    </form>

    <div class="card border-0 shadow-sm workspace-table-card" data-workspace-ajax-table-container data-table-owner="hris-approvals">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><strong>Antrian persetujuan</strong><div class="small text-secondary">Tolak dan minta revisi memerlukan alasan.</div></div>
            <span class="badge rounded-pill text-bg-light">{{ $approvalRows->total() }} pengajuan</span>
        </div>
        <div class="workspace-table-view-toggle" role="group" aria-label="Pilihan tampilan antrian persetujuan">
            <span>Tampilan</span>
            <button type="button" class="workspace-table-view-button" data-workspace-approval-inbox-layout="table" aria-pressed="true"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5.5h16v13H4zM4 10h16M9 5.5v13" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>Tabel</button>
            <button type="button" class="workspace-table-view-button" data-workspace-approval-inbox-layout="card" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="4.5" width="16" height="6" rx="1.5" stroke="currentColor" stroke-width="1.7"/><rect x="4" y="13.5" width="16" height="6" rx="1.5" stroke="currentColor" stroke-width="1.7"/></svg>Kartu</button>
        </div>
        <div class="table-responsive workspace-approval-inbox-table-wrap">
            <table class="table align-middle mb-0 workspace-data-table workspace-data-table--approvals workspace-data-table--approval-inbox">
                <thead>
                    <tr>
                        <th><a class="workspace-sort-link {{ $sort === 'type' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['sort' => 'type', 'direction' => $sort === 'type' && $direction === 'asc' ? 'desc' : 'asc', 'page' => null]) }}">Jenis <span aria-hidden="true">{{ $sort === 'type' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                        <th><a class="workspace-sort-link {{ $sort === 'employee' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['sort' => 'employee', 'direction' => $sort === 'employee' && $direction === 'asc' ? 'desc' : 'asc', 'page' => null]) }}">Pemohon <span aria-hidden="true">{{ $sort === 'employee' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                        <th>Tanggal pengajuan</th>
                        <th>Tahap</th>
                        <th><a class="workspace-sort-link {{ $sort === 'created_at' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'direction' => $sort === 'created_at' && $direction === 'asc' ? 'desc' : 'asc', 'page' => null]) }}">Diajukan <span aria-hidden="true">{{ $sort === 'created_at' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($approvalRows as $row)
                        @php
                            $item = $row['item'];
                            $rowKey = $row['type'].'-'.$row['step'].'-'.$item->getKey();
                            $typeLabel = match ($row['type']) {
                                'leave' => $item->type === 'leave' ? 'Cuti' : 'Sakit',
                                'overtime' => 'Lembur',
                                default => $item->type === 'cash_advance' ? 'Cash advance' : 'Reimbursement',
                            };
                            $claimReceiptDates = $row['type'] === 'claim' && $item->type === 'reimbursement'
                                ? $item->expenseItems->pluck('receipt_date')->filter()->unique(fn ($date) => $date->toDateString())->sortBy(fn ($date) => $date->timestamp)->values()
                                : collect();
                            $claimReceiptDateSummary = $claimReceiptDates->isEmpty()
                                ? 'Tanggal nota belum tersedia'
                                : $claimReceiptDates->first()->format('d/m/Y').($claimReceiptDates->count() > 1 ? ' – '.$claimReceiptDates->last()->format('d/m/Y') : '');
                            $detail = match ($row['type']) {
                                'leave' => $item->date_list,
                                'overtime' => $item->entries->count().' rincian · '.($item->entries->first()?->work_date?->format('d/m/Y') ?? '-').($item->entries->count() > 1 ? ' – '.$item->entries->last()?->work_date?->format('d/m/Y') : ''),
                                'claim' => $item->type === 'reimbursement'
                                    ? $item->expenseItems->count().' rincian · '.$claimReceiptDateSummary
                                    : 'Pengajuan '.$typeLabel,
                                default => 'Pengajuan '.$typeLabel,
                            };
                        @endphp
                        <tr data-approval-inbox-row>
                            <td data-label="Jenis"><span class="badge rounded-pill text-bg-light">{{ $typeLabel }}</span></td>
                            <td class="fw-semibold" data-label="Pemohon"><div>{{ $item->employee?->full_name ?? '-' }}</div></td>
                            <td data-label="Tanggal pengajuan">
                                @if ($row['type'] === 'leave')
                                    <div class="workspace-leave-date-badges">
                                        @foreach ($item->dates as $date)
                                            <span class="badge rounded-pill">{{ $date->leave_date?->format('d/m/Y') ?? '-' }}</span>
                                        @endforeach
                                    </div>
                                    @if ($item->holiday_workday_exception)<span class="badge text-bg-warning mt-1">Perlu cek jadwal hari libur</span>@endif
                                @else
                                    <div>{{ $detail }}</div>
                                @endif
                            </td>
                            <td data-label="Tahap"><span class="badge rounded-pill {{ $row['step'] === 'hr' ? 'text-bg-info' : 'text-bg-warning' }}">{{ $row['stage'] }}</span></td>
                            <td data-label="Diajukan"><div>{{ $item->created_at?->format('d/m/Y H:i') }}</div></td>
                            <td class="text-end workspace-approval-actions-cell" data-label="Aksi">
                                <div class="workspace-approval-row-actions">
                                    <a href="{{ route('workspace.hris.approval-detail', [$row['type'], $item->getKey(), $row['step']]) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                    <form method="POST" action="{{ route('workspace.hris.approve', [$row['type'], $item->getKey(), $row['step'], ...request()->except('partial')]) }}" class="d-inline" data-workspace-ajax-mutation data-workspace-ajax-decision data-confirm="Setujui pengajuan {{ $typeLabel }} dari {{ $item->employee?->full_name ?? 'pemohon' }}?" data-confirm-action="Setujui pengajuan" data-confirm-comment="optional">
                                        @csrf
                                        <button name="action" value="approve" class="btn btn-sm btn-primary">Setujui</button>
                                    </form>
                                    @if ($row['has_supporting_document'])
                                        @if ($row['can_preview_supporting_document'])
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#supporting-{{ $rowKey }}">Dokumen</button>
                                        @else
                                            <a href="{{ route('workspace.hris.supporting-document', ['type' => $row['type'], 'id' => $item->getKey(), 'step' => $row['step'], 'download' => 1]) }}" class="btn btn-sm btn-outline-secondary">Dokumen</a>
                                        @endif
                                    @endif
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#reject-{{ $rowKey }}">Tolak</button>
                                    @if (in_array($row['type'], ['leave', 'overtime'], true) || ($row['type'] === 'claim' && in_array($row['step'], ['manager', 'finance'], true)))
                                        <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#revision-{{ $rowKey }}">Minta revisi</button>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        @if ($row['has_supporting_document'] && $row['can_preview_supporting_document'])
                            <div class="modal fade" id="supporting-{{ $rowKey }}" tabindex="-1" aria-labelledby="supporting-title-{{ $rowKey }}" aria-hidden="true">
                                <div class="modal-dialog modal-xl modal-dialog-centered">
                                    <div class="modal-content">
                                        @include('modules.partials.workspace-modal-header', [
                                            'title' => 'Dokumen pendukung',
                                            'titleId' => 'supporting-title-'.$rowKey,
                                            'number' => $item->request_number,
                                            'icon' => 'document',
                                            'titleClass' => 'h6',
                                        ])
                                        <div class="modal-body p-0" style="min-height:70vh">
                                            @if ($row['supporting_mime_type'] === 'application/pdf')
                                                @include('modules.partials.pdf-viewer', [
                                                    'url' => route('workspace.hris.supporting-document', ['type' => $row['type'], 'id' => $item->getKey(), 'step' => $row['step'], 'preview' => 1]),
                                                    'downloadUrl' => route('workspace.hris.supporting-document', ['type' => $row['type'], 'id' => $item->getKey(), 'step' => $row['step']]),
                                                ])
                                            @else
                                                @include('modules.partials.image-zoom-viewer', [
                                                    'src' => route('workspace.hris.supporting-document', ['type' => $row['type'], 'id' => $item->getKey(), 'step' => $row['step'], 'preview' => 1]),
                                                    'title' => 'Dokumen pendukung',
                                                ])
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="modal fade" id="detail-{{ $rowKey }}" tabindex="-1" aria-labelledby="detail-title-{{ $rowKey }}" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header"><div><div class="text-uppercase text-secondary small fw-semibold">Detail pengajuan</div><h5 class="modal-title" id="detail-title-{{ $rowKey }}">{{ $typeLabel }} · {{ $item->employee?->full_name ?? '-' }}</h5></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-6"><div class="small text-secondary">Tahap approval</div><div class="fw-semibold">{{ $row['stage'] }}</div></div>
                                            <div class="col-md-6"><div class="small text-secondary">Status</div><div class="fw-semibold">{{ $item->status_label ?? ucfirst(str_replace('_', ' ', $item->status ?? '-')) }}</div></div>
                                            <div class="col-md-6"><div class="small text-secondary">Tanggal pengajuan</div><div class="fw-semibold">
                                                @if ($row['type'] === 'leave')
                                                    <div class="workspace-leave-date-badges mt-1">
                                                        @foreach ($item->dates as $date)
                                                            <span class="badge rounded-pill">{{ $date->leave_date?->format('d/m/Y') ?? '-' }}</span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    {{ $detail }}
                                                @endif
                                            </div></div>
                                            @if ($row['type'] === 'leave')
                                                <div class="col-md-6"><div class="small text-secondary">Jumlah hari</div><div class="fw-semibold">{{ $item->total_days ?? '-' }} hari</div></div>
                                                <div class="col-12"><div class="small text-secondary">Alasan</div><div class="fw-semibold">{{ $item->reason ?: '-' }}</div></div>
                                            @elseif ($row['type'] === 'overtime')
                                                <div class="col-12"><div class="small text-secondary">Rincian lembur</div><div class="fw-semibold d-grid gap-1">@foreach($item->entries as $entry)<span>{{ $entry->work_date?->format('d/m/Y') ?? '-' }} · {{ substr((string) $entry->start_time, 0, 5) }}–{{ substr((string) $entry->end_time, 0, 5) }}</span>@endforeach</div></div>
                                                <div class="col-md-6"><div class="small text-secondary">Durasi</div><div class="fw-semibold">{{ $item->duration_minutes ? $item->duration_minutes.' menit' : '-' }}</div></div>
                                                <div class="col-12"><div class="small text-secondary">Alasan</div><div class="fw-semibold">{{ $item->reason ?: '-' }}</div></div>
                                            @else
                                                <div class="col-md-6"><div class="small text-secondary">Kategori</div><div class="fw-semibold">{{ $item->category ?: '-' }}</div></div>
                                                <div class="col-md-6"><div class="small text-secondary">Nominal</div><div class="fw-semibold">{{ $item->currency ?? 'IDR' }} {{ $item->amount !== null ? number_format((float) $item->amount, 2, ',', '.') : '-' }}</div></div>
                                                <div class="col-12"><div class="small text-secondary">Keperluan</div><div class="fw-semibold">{{ $item->purpose ?: '-' }}</div></div>
                                            @endif
                                            <div class="col-12"><div class="small text-secondary">Diajukan pada</div><div class="fw-semibold">{{ $item->created_at?->format('d/m/Y H:i') ?? '-' }}</div></div>
                                            <div class="col-12"><div class="small text-secondary">Dokumen pendukung</div>@if ($row['has_supporting_document'])@if ($row['can_preview_supporting_document'])<button type="button" class="btn btn-sm btn-outline-primary mt-1" data-bs-toggle="modal" data-bs-target="#supporting-{{ $rowKey }}">Preview dokumen pendukung</button>@else<a href="{{ route('workspace.hris.supporting-document', ['type' => $row['type'], 'id' => $item->getKey(), 'step' => $row['step'], 'download' => 1]) }}" class="btn btn-sm btn-outline-primary mt-1">Unduh dokumen pendukung</a>@endif@else<div class="text-secondary mt-1">Dokumen pendukung tidak tersedia atau belum diupload.</div>@endif</div>
                                        </div>
                                    </div>
                                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button></div>
                                </div>
                            </div>
                        </div>

                        <div class="modal fade" id="reject-{{ $rowKey }}" tabindex="-1" aria-labelledby="reject-title-{{ $rowKey }}" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header"><h5 class="modal-title" id="reject-title-{{ $rowKey }}">Tolak pengajuan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                                    <form id="reject-form-{{ $rowKey }}" method="POST" action="{{ route('workspace.hris.approve', [$row['type'], $item->getKey(), $row['step'], ...request()->except('partial')]) }}" data-workspace-ajax-mutation data-workspace-ajax-decision>
                                        @csrf
                                        <div class="modal-body"><p class="text-secondary">Berikan alasan penolakan untuk {{ $item->employee?->full_name ?? 'pemohon' }}.</p><label class="form-label" for="reject-comment-{{ $rowKey }}">Alasan penolakan <span class="text-danger">*</span></label><textarea id="reject-comment-{{ $rowKey }}" name="comment" form="reject-form-{{ $rowKey }}" class="form-control" rows="4" required maxlength="2000"></textarea><input type="hidden" name="action" value="reject" form="reject-form-{{ $rowKey }}"></div>
                                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" form="reject-form-{{ $rowKey }}" class="btn btn-danger">Tolak pengajuan</button></div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        @if (in_array($row['type'], ['leave', 'overtime'], true) || ($row['type'] === 'claim' && in_array($row['step'], ['manager', 'finance'], true)))
                            <div class="modal fade" id="revision-{{ $rowKey }}" tabindex="-1" aria-labelledby="revision-title-{{ $rowKey }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header"><h5 class="modal-title" id="revision-title-{{ $rowKey }}">Minta revisi pengajuan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                                        <form id="revision-form-{{ $rowKey }}" method="POST" action="{{ route('workspace.hris.approve', [$row['type'], $item->getKey(), $row['step'], ...request()->except('partial')]) }}" data-workspace-ajax-mutation data-workspace-ajax-decision>
                                            @csrf
                                            <div class="modal-body">
                                                <p class="text-secondary mb-3">Pilih jenis revisi dan jelaskan perubahan yang harus dilakukan pemohon.</p>
                                                <div class="workspace-revision-info mb-3">
                                                    <button type="button" class="workspace-revision-info-toggle" data-bs-toggle="collapse" data-bs-target="#revision-guide-{{ $rowKey }}" aria-expanded="false" aria-controls="revision-guide-{{ $rowKey }}">
                                                        <span class="workspace-revision-info-title mb-0">Panduan jenis revisi</span><span class="workspace-revision-info-chevron" aria-hidden="true">⌄</span>
                                                    </button>
                                                    <div id="revision-guide-{{ $rowKey }}" class="collapse">
                                                        <div class="workspace-revision-info-content">
                                                            <div class="workspace-revision-info-item"><strong>Revisi substansi</strong><span>Perubahan tanggal, jumlah hari, jenis, atau isi utama. Pengajuan akan kembali meminta persetujuan Atasan.</span></div>
                                                            <div class="workspace-revision-info-item"><strong>Revisi administrasi</strong><span>Perbaikan dokumen atau keterangan tanpa mengubah isi utama. Pengajuan kembali ke tahap yang meminta revisi.</span></div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <label class="form-label" for="revision-type-{{ $rowKey }}">Jenis revisi <span class="text-danger">*</span></label>
                                                <select id="revision-type-{{ $rowKey }}" name="revision_type" form="revision-form-{{ $rowKey }}" class="form-select mb-3" required><option value="substantive">Revisi substansi</option><option value="administrative">Revisi administrasi</option></select>
                                                <label class="form-label" for="revision-comment-{{ $rowKey }}">Catatan revisi <span class="text-danger">*</span></label>
                                                <textarea id="revision-comment-{{ $rowKey }}" name="comment" form="revision-form-{{ $rowKey }}" class="form-control" rows="4" required minlength="1" maxlength="2000" placeholder="Jelaskan perubahan yang harus dilakukan pemohon."></textarea>
                                                <input type="hidden" name="action" value="request_revision" form="revision-form-{{ $rowKey }}">
                                            </div>
                                            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" form="revision-form-{{ $rowKey }}" class="btn btn-warning">Kirim permintaan revisi</button></div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @empty
                        <tr class="workspace-table-empty-row"><td colspan="6" class="text-center text-secondary py-5">Tidak ada pengajuan yang menunggu tindakan Anda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white workspace-list-pagination"><div class="workspace-pagination-summary">Menampilkan <strong>{{ $approvalRows->firstItem() ?? 0 }}</strong>–<strong>{{ $approvalRows->lastItem() ?? 0 }}</strong> dari <strong>{{ $approvalRows->total() }}</strong> pengajuan</div>{{ $approvalRows->onEachSide(1)->links() }}</div>
    </div>
@endsection

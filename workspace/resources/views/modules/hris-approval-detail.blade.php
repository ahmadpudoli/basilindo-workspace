@extends('layouts.app', ['title' => 'Detail persetujuan HRIS'])

@section('content')
    <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="text-uppercase text-secondary small fw-semibold mb-2">Kehadiran &amp; claim</div>
            <h1 class="h3 mb-1">Detail persetujuan</h1>
            <p class="text-secondary mb-0">{{ $isHistoryOnly ? 'Riwayat pengajuan yang pernah Anda tangani. Halaman ini hanya untuk melihat detail.' : 'Tinjau detail pengajuan sebelum memberikan keputusan.' }}</p>
        </div>
        <a href="{{ $backUrl ?? route('workspace.hris.approvals') }}" class="btn btn-sm workspace-sm-navigation-button workspace-sm-navigation-button--previous" aria-label="Kembali ke daftar" title="Kembali ke daftar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m0 0 6-6m-6 6 6 6"/></svg></a>
    </div>

    @if($isHistoryOnly)
        <div class="alert alert-info" role="status">Anda pernah terlibat pada tahap {{ $stage }}. Status pengajuan saat ini: {{ $model->status_label ?? ucfirst(str_replace('_', ' ', $model->status)) }}. Keputusan pada halaman ini tidak dapat diubah.</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-warning workspace-alert" role="alert">
            <ul class="mb-0 ps-3">
                @foreach (array_unique($errors->all()) as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card border-0 shadow-sm mb-4 {{ $type === 'claim' ? 'approval-claim-card' : '' }} {{ $type === 'leave' ? 'approval-leave-card' : '' }}" data-approval-history-only="{{ $isHistoryOnly ? 'true' : 'false' }}">
                <div class="card-header d-flex justify-content-between align-items-center {{ $type === 'leave' ? 'approval-leave-header' : '' }}">
                    <div>
                        @if($type === 'leave')
                            <div class="approval-leave-heading">
                                <span class="approval-leave-type-icon {{ $model->type === 'sick' ? 'is-sick' : 'is-leave' }}" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="3.5" y="5" width="17" height="16" rx="3" stroke="currentColor" stroke-width="1.7"/><path d="M7.5 3v4M16.5 3v4M4 9.5h16M12 12v5m-2.5-2.5h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span>
                                <div><div class="approval-leave-kicker">Pengajuan {{ $typeLabel }}</div><h2 class="h5 mb-1">{{ $model->employee?->full_name ?? '-' }}</h2><div class="approval-leave-number">No. {{ $model->request_number }}</div></div>
                            </div>
                        @else
                            <div class="text-uppercase text-secondary small fw-semibold">Pengajuan {{ $typeLabel }}</div>
                            <h2 class="h5 mb-0">{{ $model->employee?->full_name ?? '-' }}</h2>
                            <div class="small text-primary mt-1">Nomor pengajuan: {{ $model->request_number }}</div>
                        @endif
                    </div>
                    <span class="badge rounded-pill {{ $isHistoryOnly ? 'text-bg-light border text-secondary' : (in_array($step, ['hr', 'finance', 'final'], true) ? 'text-bg-info' : 'text-bg-warning') }}">{{ $isHistoryOnly ? 'Riwayat · '.$stage : 'Tahap '.$stage }}</span>
                </div>
                <div class="card-body py-3">
                    @if($type === 'leave')
                        <div class="approval-leave-overview" aria-label="Ringkasan pengajuan">
                            <div class="approval-leave-overview-item"><span class="approval-leave-overview-icon is-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="3.2" stroke="currentColor" stroke-width="1.7"/><path d="M5.5 20c.5-3.3 2.7-5 6.5-5s6 1.7 6.5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><div><small>Pemohon</small><strong>{{ $model->employee?->full_name ?? '-' }}</strong><span>NIP: {{ $model->employee?->employee_number ?: '—' }}</span></div></div>
                            <div class="approval-leave-overview-item"><span class="approval-leave-overview-icon is-violet" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M3.5 20h17M5 20V7l7-3 7 3v13M9 9h1m4 0h1m-6 4h1m4 0h1m-5 7v-4h3v4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><div><small>Perusahaan</small><strong>{{ $model->employee?->company?->name ?? '-' }}</strong><span>Unit kerja pemohon</span></div></div>
                            <div class="approval-leave-overview-item"><span class="approval-leave-overview-icon is-amber" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.7"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><div><small>Diajukan</small><strong>{{ ($model->submitted_at ?? $model->created_at)?->format('d M Y') ?? '-' }}</strong><span>{{ ($model->submitted_at ?? $model->created_at)?->format('H:i') ?? '' }} WIB</span></div></div>
                            <div class="approval-leave-overview-item"><span class="approval-leave-overview-icon is-green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m5 12.5 4.2 4.2L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span><div><small>Status saat ini</small><strong>{{ $model->status_label ?? ucfirst(str_replace('_', ' ', $model->status ?? '-')) }}</strong><span>{{ $isHistoryOnly ? 'Anda pernah bertindak pada tahap '.$stage : 'Menunggu tahap '.$stage }}</span></div></div>
                        </div>
                        @if ($type === 'leave' && $model->holiday_workday_exception)
                            <div class="alert alert-warning py-2 mb-3">
                                <strong>Perlu verifikasi jadwal.</strong>
                                <span>Pemohon mengonfirmasi dijadwalkan bertugas pada tanggal libur berikut:</span>
                                @if ($holidayWorkdayDates->isNotEmpty())
                                    <ul class="mb-1 mt-1 ps-3">
                                        @foreach ($holidayWorkdayDates as $holiday)
                                            <li><strong>{{ $holiday->holiday_date?->format('d/m/Y') }}</strong> — {{ $holiday->name }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <span> tanggal libur yang dipilih.</span>
                                @endif
                                <span>Periksa jadwal piket atau konfirmasi atasan sebelum memberi keputusan.</span>
                            </div>
                        @endif
                        <section class="approval-leave-dates-panel" aria-labelledby="approval-leave-dates-title">
                            <div class="approval-leave-section-heading"><span class="approval-leave-section-icon is-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="3.5" y="5" width="17" height="16" rx="3" stroke="currentColor" stroke-width="1.7"/><path d="M7.5 3v4M16.5 3v4M4 9.5h16" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><div><h3 id="approval-leave-dates-title">Tanggal yang diajukan</h3><p>Periksa tanggal izin yang dimohon sebelum memberi keputusan.</p></div><span class="approval-leave-count">{{ $model->total_days ?? $model->dates->count() }} {{ ($model->total_days ?? $model->dates->count()) == 1 ? 'hari' : 'hari' }}</span></div>
                            <div class="approval-leave-date-list">
                                @forelse ($model->dates as $date)
                                    @php
                                        $holiday = $holidayWorkdayDates->get($date->leave_date?->toDateString());
                                    @endphp
                                    <div class="approval-leave-date-item">
                                        <span class="approval-leave-date-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13H4V6a1 1 0 0 1 1-1Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 13h2m4 0h2m-8 4h2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span>
                                        <strong>{{ $date->leave_date?->format('d/m/Y') ?? '-' }}</strong>
                                        <span>
                                            {{ $date->leave_date?->translatedFormat('l') ?? '' }}
                                            @if ($holiday)
                                                <span class="d-block text-warning-emphasis fw-semibold">Hari libur: {{ $holiday->name }} · Pemohon mengonfirmasi bertugas</span>
                                            @endif
                                        </span>
                                    </div>
                                @empty
                                    <div class="text-secondary small">Tanggal pengajuan tidak tersedia.</div>
                                @endforelse
                            </div>
                        </section>
                        <section class="approval-leave-reason" aria-label="Alasan pengajuan"><span class="approval-leave-reason-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M5 4.5h14A1.5 1.5 0 0 1 20.5 6v10a1.5 1.5 0 0 1-1.5 1.5h-8L5 21v-3.5H5A1.5 1.5 0 0 1 3.5 16V6A1.5 1.5 0 0 1 5 4.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M7.5 9h9m-9 4h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><div><small>Alasan pengajuan</small><p>{{ $model->reason ?: 'Pemohon tidak menyertakan keterangan tambahan.' }}</p></div></section>
                    @endif
                    @if ($type === 'overtime')
                        <dl class="approval-overtime-summary mb-0" aria-label="Informasi detail permohonan">
                            <div><dt>Pemohon</dt><dd>{{ $model->employee?->full_name ?? '-' }}</dd><small>NIP: {{ $model->employee?->employee_number ?: '—' }}</small></div>
                            <div><dt>Nomor pengajuan</dt><dd class="is-primary">{{ $model->request_number }}</dd></div>
                            <div><dt>Perusahaan</dt><dd>{{ $model->employee?->company?->name ?? '-' }}</dd></div>
                            <div><dt>Status</dt><dd>{{ ['pending_manager' => 'Menunggu Atasan', 'pending_hr' => 'Menunggu HR', 'needs_revision' => 'Perlu revisi', 'approved' => 'Disetujui HR', 'rejected' => 'Ditolak'][$model->status] ?? ($model->status_label ?? ucfirst(str_replace('_', ' ', $model->status ?? '-'))) }}</dd></div>
                            <div><dt>Diajukan</dt><dd>{{ ($model->created_at ?? $model->submitted_at)?->format('d/m/Y H:i') ?? '-' }}</dd></div>
                            <div><dt>Divisi / unit</dt><dd>{{ $model->organization_unit_name ?: '-' }}</dd></div>
                            <div><dt>Jenis / lokasi</dt><dd>{{ $model->overtime_type === 'external_project' ? 'External / Project' : 'Internal' }} · {{ $model->work_location ?: '-' }}</dd></div>
                            <div><dt>Total durasi</dt><dd>{{ intdiv($model->duration_minutes, 60) }} jam {{ $model->duration_minutes % 60 }} menit</dd></div>
                            @if($model->overtime_type === 'external_project')
                                @php($approvalReferenceType = $model->work_reference_type ?: ($model->opportunity_id ? 'opportunity' : ($model->project_id ? 'project' : 'none')))
                                @if($approvalReferenceType === 'project')
                                    @php($approvalClients = $model->project?->clients?->pluck('name')->filter()->unique()->join(', '))
                                    @php($approvalProjectStatus = $model->project?->end_date && $model->project->end_date->toDateString() < now()->toDateString() ? 'Selesai' : 'Aktif')
                                    <div><dt>Project</dt><dd>{{ $model->project?->name ?: $model->reference_name_snapshot ?: 'Project tidak tersedia' }}</dd></div>
                                    <div><dt>Client</dt><dd>{{ $approvalClients ?: 'Belum ditentukan' }}</dd></div>
                                    <div><dt>Status project</dt><dd>{{ $model->project ? $approvalProjectStatus : 'Informasi project tidak tersedia' }}</dd></div>
                                @elseif($approvalReferenceType === 'opportunity')
                                    <div><dt>Opportunity</dt><dd>{{ $model->opportunity?->name ?: $model->reference_name_snapshot ?: 'Opportunity tidak tersedia' }}</dd></div>
                                    <div><dt>Client</dt><dd>{{ $model->opportunity?->account?->name ?: 'Belum ditentukan' }}</dd></div>
                                    <div><dt>Status opportunity</dt><dd>{{ $model->opportunity ? app(\App\Modules\HRIS\Application\Services\OvertimeWorkReferenceService::class)->statusLabel($model->opportunity) : ($model->reference_status_snapshot ?: 'Informasi opportunity tidak tersedia') }}</dd></div>
                                    @if($model->opportunity?->project)
                                        <div><dt>Project terkait</dt><dd>{{ $model->opportunity->project->name }}</dd></div>
                                    @endif
                                @else
                                    <div><dt>Referensi pekerjaan</dt><dd>Belum dipilih</dd></div>
                                @endif
                            @endif
                            <div class="is-reason"><dt>Alasan</dt><dd>{{ $model->reason ?: '-' }}</dd></div>
                        </dl>
                    @endif
                    <div class="row g-3 {{ $type === 'claim' ? 'approval-claim-fields' : '' }}">
                        @if($type === 'claim')
                        <div class="col-md-6"><div class="small text-secondary">Pemohon</div><div class="fw-semibold">{{ $model->employee?->full_name ?? '-' }}</div><div class="small text-secondary">NIP: {{ $model->employee?->employee_number ?: '—' }}</div></div>
                        <div class="col-md-6"><div class="small text-secondary">Nomor pengajuan</div><div class="fw-semibold text-primary">{{ $model->request_number }}</div></div>
                        <div class="col-md-6"><div class="small text-secondary">Perusahaan</div><div class="fw-semibold">{{ $model->employee?->company?->name ?? '-' }}</div></div>
                        <div class="col-md-6"><div class="small text-secondary">Status</div><div class="fw-semibold">{{ $model->status_label ?? ucfirst(str_replace('_', ' ', $model->status ?? '-')) }}</div></div>
                        <div class="col-md-6"><div class="small text-secondary">Diajukan</div><div class="fw-semibold">{{ ($model->created_at ?? $model->submitted_at)?->format('d/m/Y H:i') ?? '-' }}</div></div>
                        @endif

                        @if ($type === 'overtime')
                            <div class="col-12"><div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Tanggal</th><th>Jenis hari</th><th>Jam</th><th>Durasi</th><th>Pekerjaan</th></tr></thead><tbody>@foreach($model->entries as $entry)<tr><td>{{ $entry->work_date?->format('d/m/Y') }}</td><td><span class="badge {{ $entry->day_type === 'holiday' ? 'text-bg-danger' : 'text-bg-light' }}">{{ $entry->day_type === 'holiday' ? 'Hari Libur' : 'Hari Kerja' }}</span></td><td>{{ substr($entry->start_time,0,5) }}–{{ substr($entry->end_time,0,5) }}</td><td>{{ $entry->duration_minutes }} menit</td><td>{{ $entry->work_description }}</td></tr>@endforeach</tbody></table></div></div>
                        @elseif ($type === 'claim')
                            <div class="col-12"><section class="approval-claim-purpose"><span>Keperluan</span><strong>{{ $model->purpose ?: 'Tidak ada keterangan keperluan.' }}</strong></section></div>
                            <div class="col-12"><div class="approval-claim-context">
                                <div class="approval-claim-context-item"><span>Jenis</span><strong>{{ $model->type === 'cash_advance' ? 'Cash advance' : 'Reimbursement' }}</strong></div>
                                <div class="approval-claim-context-item"><span>Cakupan</span><strong>{{ $model->expense_scope === 'external_project' ? 'Project / client' : 'Operasional internal' }}</strong></div>
                                @if($model->expense_scope === 'external_project')
                                    <div class="approval-claim-context-item approval-claim-context-project"><span>Project / referensi</span><strong>{{ $model->reference_name_snapshot ?: $model->project?->name ?: '—' }}</strong></div>
                                    <div class="approval-claim-context-item"><span>Nomor PO</span><strong>{{ $model->po_number ?: '—' }}</strong></div>
                                @endif
                                <div class="approval-claim-context-item"><span>Kategori</span><strong>{{ $model->category ?: '—' }}</strong></div>
                                <div class="approval-claim-context-item approval-claim-context-total"><span>Total</span><strong>{{ $model->currency ?? 'IDR' }} {{ $model->amount !== null ? number_format((float) $model->amount, 2, ',', '.') : '—' }}</strong></div>
                            </div></div>
                            @if($model->relationLoaded('expenseItems') && $model->expenseItems->isNotEmpty())
                                <div class="col-12"><div class="approval-claim-items-heading"><div><span>Rincian biaya</span><small>{{ $model->expenseItems->count() }} item pengeluaran</small></div></div><div class="table-responsive approval-claim-items-table"><table class="table align-middle mb-0"><thead><tr><th>#</th><th>Tanggal nota</th><th>Kategori & deskripsi</th><th class="text-end">Nominal</th><th class="text-end">Bukti</th></tr></thead><tbody>@foreach($model->expenseItems as $item)<tr><td><span class="approval-claim-line-number">{{ $item->line_number }}</span></td><td class="text-nowrap">{{ $item->receipt_date?->format('d/m/Y') ?: '—' }}</td><td><strong class="d-block">{{ $item->category ?: 'Pengeluaran' }}</strong><small class="text-secondary">{{ $item->description ?: 'Tanpa deskripsi' }}</small></td><td class="text-end text-nowrap fw-semibold">{{ $item->currency }} {{ number_format((float) $item->amount, 2, ',', '.') }}</td><td class="text-end">@if($item->attachments->isNotEmpty())<button type="button" class="btn btn-sm btn-outline-primary approval-claim-preview-trigger" data-bs-toggle="modal" data-bs-target="#approval-claim-receipt-modal" data-attachments="{{ json_encode($item->attachments->map(fn ($proof, $index) => ['label' => 'Lampiran '.($index + 1), 'name' => $proof->original_name ?: 'Lampiran '.($index + 1), 'mime' => $proof->mime_type, 'url' => route('workspace.hris.claims.expense-items.attachments.show', ['claim' => $model, 'item' => $item, 'attachment' => $proof, 'preview' => 1]), 'downloadUrl' => route('workspace.hris.claims.expense-items.attachments.show', ['claim' => $model, 'item' => $item, 'attachment' => $proof])])->values(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" data-line="{{ $item->line_number }}" data-receipt-date="{{ $item->receipt_date?->format('d/m/Y') ?: '—' }}" data-activity-date="{{ $item->activity_date?->format('d/m/Y') ?: '—' }}" data-category="{{ $item->category }}" data-description="{{ $item->description }}" data-currency="{{ $item->currency }}" data-amount="{{ number_format((float) $item->amount, 2, ',', '.') }}" data-reference="{{ $item->attachment_reference ?: '—' }}">Preview</button>@else<span class="text-secondary">—</span>@endif</td></tr>@endforeach</tbody></table></div></div>
                            @endif
                            <div class="col-12">
                                    <div class="accordion approval-claim-history" id="approval-claim-history-accordion">
                                        <div class="accordion-item border rounded-3 overflow-hidden">
                                            <h3 class="accordion-header" id="approval-claim-history-heading">
                                                <button class="accordion-button collapsed approval-claim-history-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#approval-claim-history-panel" aria-expanded="false" aria-controls="approval-claim-history-panel">
                                                    <span class="approval-claim-history-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 8v4l2.5 1.5M20 12a8 8 0 1 1-2.34-5.66M20 4v5h-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                                    <span class="approval-claim-history-copy"><strong>Riwayat pengajuan</strong><small>{{ $approvalTimeline->count() }} aktivitas <span aria-hidden="true">·</span> timeline approval dan revisi</small></span>
                                                </button>
                                            </h3>
                                            <div id="approval-claim-history-panel" class="accordion-collapse collapse" aria-labelledby="approval-claim-history-heading" data-bs-parent="#approval-claim-history-accordion">
                                                <div class="accordion-body approval-claim-history-body">
                                                    <div class="workspace-detail-timeline">
                                                        @forelse ($approvalTimeline as $entry)
                                                            <div class="workspace-detail-timeline-item {{ $entry['state'] }}"><span class="workspace-detail-timeline-dot">{{ $entry['action'] === 'reject' ? '×' : (in_array($entry['action'], ['request_revision', 'resubmitted'], true) ? '↻' : '✓') }}</span><div><strong>{{ $entry['label'] }} · {{ $entry['step'] }}</strong><small>{{ $entry['actor'] }} · {{ $entry['at']?->format('d/m/Y H:i') }} WIB</small>@if($entry['comment'])<div class="claim-detail-history-note">{{ $entry['comment'] }}</div>@endif</div></div>
                                                        @empty
                                                            <div class="text-secondary small">Belum ada aktivitas pengajuan.</div>
                                                        @endforelse
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                            </div>
                        @endif

                        @if ($type === 'leave')
                        <div class="col-12">
                            <div class="small text-secondary">Dokumen pendukung</div>
                            @if ($hasSupportingDocument)
                                @if ($canPreviewSupportingDocument)
                                    <button type="button" class="btn btn-sm btn-outline-primary mt-1" data-bs-toggle="modal" data-bs-target="#approval-supporting-document-modal">Buka dokumen pendukung</button>
                                @else
                                    <a href="{{ route('workspace.hris.supporting-document', ['type' => $type, 'id' => $model->getKey(), 'step' => $step, 'download' => 1, 'history' => $isHistoryOnly ? 1 : null]) }}" class="btn btn-sm btn-outline-primary mt-1">Unduh dokumen pendukung</a>
                                @endif
                            @else
                                <div class="text-secondary mt-1">Dokumen pendukung tidak tersedia atau belum diupload.</div>
                            @endif
                        </div>
                        @endif
                    </div>
                </div>
            </section>
            @if (in_array($type, ['leave', 'overtime'], true))
                @php
                    $historyId = 'approval-timeline-'.$model->getKey();
                    $currentStatusBadge = match ($model->status) {
                        'approved' => 'is-success',
                        'rejected', 'cancelled' => 'is-danger',
                        'needs_revision' => 'is-info',
                        'pending_manager', 'pending_hr' => 'is-warning',
                        default => 'is-secondary',
                    };
                @endphp
                <section class="accordion approval-request-history" id="{{ $historyId }}">
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="{{ $historyId }}-heading"><button class="accordion-button collapsed approval-request-history-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $historyId }}-panel" aria-expanded="false" aria-controls="{{ $historyId }}-panel"><span class="approval-request-history-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 8v4l2.5 1.5M20 12a8 8 0 1 1-2.34-5.66M20 4v5h-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="approval-request-history-copy"><strong>Timeline pengajuan</strong><small>{{ $model->approvalEvents->count() + 1 }} aktivitas · Riwayat proses dan keputusan</small></span><span class="approval-request-history-current {{ $currentStatusBadge }}"><i></i>{{ $model->status_label ?? ucfirst(str_replace('_', ' ', $model->status)) }}</span></button></h2>
                        <div id="{{ $historyId }}-panel" class="accordion-collapse collapse" aria-labelledby="{{ $historyId }}-heading">
                    <div class="card-body approval-request-history-body">
                        <div class="workspace-detail-timeline">
                            <div class="workspace-detail-timeline-item is-done"><span class="workspace-detail-timeline-dot">✓</span><div><strong>Pengajuan dibuat</strong><small>{{ ($model->created_at ?? $model->submitted_at)?->format('d/m/Y H:i') }} WIB
                                @if ($model->reason)
                                    <br>Alasan pengajuan: {{ $model->reason }}
                                @endif
                            </small></div></div>
                            @forelse ($model->approvalEvents as $event)
                                @php
                                    $eventStage = $event->step === 'manager' ? 'Atasan' : 'HR';
                                    $eventLabel = match ($event->action) {
                                        'approve' => 'Disetujui oleh '.$eventStage,
                                        'reject' => 'Ditolak oleh '.$eventStage,
                                        'request_revision' => 'Revisi diminta oleh '.$eventStage,
                                        'resubmitted' => 'Pengajuan dikirim ulang',
                                        default => ucfirst(str_replace('_', ' ', $event->action)),
                                    };
                                    $eventState = match ($event->action) {
                                        'reject' => 'is-danger',
                                        'request_revision', 'resubmitted' => 'is-warning',
                                        default => 'is-done',
                                    };
                                @endphp
                                <div class="workspace-detail-timeline-item {{ $eventState }}"><span class="workspace-detail-timeline-dot">{{ $event->action === 'approve' ? '✓' : ($event->action === 'reject' ? '×' : '↻') }}</span><div><strong>{{ $eventLabel }}</strong><small>{{ $event->created_at?->format('d/m/Y H:i') }} WIB · {{ $event->actor?->name ?? 'Pengguna' }}
                                    @if ($event->comment)
                                        <br>Keterangan: {{ $event->comment }}
                                    @endif
                                </small></div></div>
                            @empty
                                <div class="text-secondary small">Belum ada aktivitas approval.</div>
                            @endforelse
                        </div>
                    </div>
                        </div>
                    </div>
                </section>
            @endif
        </div>

        @if($canAct)
        <div class="col-lg-4">
            <section class="card border-0 shadow-sm">
                <div class="card-header"><strong>Tindakan approval</strong><div class="small text-secondary">Tolak dan minta revisi memerlukan alasan.</div></div>
                <div class="card-body d-grid gap-3">
                    <div class="border rounded-3 p-3 bg-light-subtle">
                        <div class="fw-semibold mb-1">Setujui pengajuan</div>
                        <div class="small text-secondary mb-3">Pengajuan akan diteruskan ke tahap berikutnya.</div>
                        <form method="POST" action="{{ route('workspace.hris.approve', [$type, $model->getKey(), $step]) }}" data-confirm="Setujui pengajuan {{ $typeLabel }} dari {{ $model->employee?->full_name ?? 'pemohon' }}?" data-confirm-action="Setujui pengajuan" data-confirm-comment="optional">
                            @csrf
                            <input type="hidden" name="action" value="approve">
                            <button class="btn btn-primary w-100">Setujui pengajuan</button>
                        </form>
                    </div>

                    <div class="border rounded-3 p-3">
                        <div class="fw-semibold text-danger mb-1">Tolak pengajuan</div>
                        <div class="small text-secondary mb-3">Pengajuan akan dihentikan dan alasan wajib diberikan.</div>
                        <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#approval-reject-modal">Tolak pengajuan</button>
                    </div>

                    @if (in_array($type, ['leave', 'overtime'], true) || ($type === 'claim' && in_array($step, ['manager', 'finance', 'final'], true)))
                        <div class="border rounded-3 p-3">
                            <div class="fw-semibold text-warning-emphasis mb-1">Minta revisi</div>
                            <div class="small text-secondary mb-3">Pemohon akan diminta memperbaiki pengajuan sebelum diproses kembali.</div>
                            <button type="button" class="btn btn-outline-warning w-100" data-bs-toggle="modal" data-bs-target="#approval-revision-modal">Minta revisi</button>
                        </div>
                    @endif
                </div>
            </section>
        </div>
        @else
        <div class="col-lg-4"><div class="alert alert-light border mb-0"><strong>Mode riwayat</strong><div class="small text-secondary mt-1">Pengajuan ini tidak lagi menunggu keputusan Anda.</div></div></div>
        @endif
    </div>

    @if ($type === 'claim')
        <div class="modal fade" id="approval-claim-receipt-modal" tabindex="-1" aria-labelledby="approval-claim-receipt-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-xl claim-verification-modal">
                <div class="modal-content">
                    @include('modules.partials.workspace-modal-header', ['title' => 'Preview Bukti Nota', 'titleId' => 'approval-claim-receipt-title', 'number' => $model->request_number, 'icon' => 'document', 'titleClass' => 'h6'])
                    <div class="modal-body"><div class="claim-verification-grid">
                        <section class="claim-verification-details"><h3 class="h6 mb-3">Rincian biaya</h3><dl class="claim-verification-list" data-approval-claim-item-fields></dl></section>
                        <section class="claim-verification-document"><div class="claim-image-viewer" data-claim-image-viewer><ul class="nav nav-tabs mb-3" data-approval-claim-tabs role="tablist" aria-label="Lampiran bukti"></ul><div class="claim-image-zoom-toolbar" data-claim-image-zoom-toolbar hidden><button type="button" class="btn btn-sm btn-outline-secondary" data-claim-zoom-out aria-label="Perkecil gambar">−</button><span data-claim-zoom-level aria-live="polite">100%</span><button type="button" class="btn btn-sm btn-outline-secondary" data-claim-zoom-in aria-label="Perbesar gambar">+</button><button type="button" class="btn btn-sm btn-outline-secondary" data-claim-zoom-reset>Sesuaikan</button></div><div class="claim-preview-frame-container" data-approval-claim-panel aria-busy="false"><iframe class="claim-attachment-preview-frame" data-approval-claim-frame title="Preview Bukti Nota" referrerpolicy="no-referrer"></iframe><div class="claim-preview-loading" data-approval-claim-loading role="status" aria-live="polite" hidden><span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>Memuat lampiran…</span></div><div class="claim-preview-load-error" data-approval-claim-error role="alert" hidden>Lampiran membutuhkan waktu terlalu lama untuk dimuat. Pilih tab lagi untuk mencoba kembali.</div></div></div></section>
                    </div></div>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById('approval-claim-receipt-modal');
                if (!modal) return;
                const frame = modal.querySelector('[data-approval-claim-frame]');
                const pdfHost = modal.querySelector('[data-approval-claim-pdf-host]') || document.createElement('div');
                if (!pdfHost.isConnected) { pdfHost.dataset.approvalClaimPdfHost = ''; pdfHost.hidden = true; frame.after(pdfHost); }
                const fields = modal.querySelector('[data-approval-claim-item-fields]');
                const tabs = modal.querySelector('[data-approval-claim-tabs]');
                const panel = modal.querySelector('[data-approval-claim-panel]');
                const loading = modal.querySelector('[data-approval-claim-loading]');
                const error = modal.querySelector('[data-approval-claim-error]');
                let attachments = [];
                let loadToken = 0;
                let loadTimer;
                const selectAttachment = (index) => {
                    const attachment = attachments[index];
                    if (!attachment) return;
                    tabs.querySelectorAll('[data-approval-claim-index]').forEach((tab) => {
                        const active = Number(tab.dataset.approvalClaimIndex) === index;
                        tab.classList.toggle('active', active);
                        tab.setAttribute('aria-selected', String(active));
                        tab.tabIndex = active ? 0 : -1;
                    });
                    const token = ++loadToken;
                    window.clearTimeout(loadTimer);
                    panel.setAttribute('aria-busy', 'true');
                    loading.hidden = false;
                    error.hidden = true;
                    frame.title = `Preview ${attachment.label}`;
                    const isPdf = String(attachment.mime || '').toLowerCase() === 'application/pdf' || /\.pdf(?:$|[?#])/i.test(attachment.url || '');
                    if (isPdf) {
                        window.clearTimeout(loadTimer);
                        panel.setAttribute('aria-busy', 'false');
                        loading.hidden = true;
                        frame.src = 'about:blank';
                        frame.hidden = true;
                        pdfHost.hidden = false;
                        window.workspacePdfViewer.mount(pdfHost, attachment.url, attachment.downloadUrl || attachment.url);
                    } else {
                        window.workspacePdfViewer.destroy(pdfHost.firstElementChild);
                        pdfHost.replaceChildren();
                        pdfHost.hidden = true;
                        frame.hidden = false;
                        frame.src = attachment.url;
                    }
                    const nameTerm = [...fields.querySelectorAll('dt')].find((term) => term.textContent === 'Nama file');
                    if (nameTerm?.nextElementSibling) nameTerm.nextElementSibling.textContent = attachment.name || attachment.label;
                    loadTimer = window.setTimeout(() => { if (token === loadToken && panel.getAttribute('aria-busy') === 'true') { loading.hidden = true; error.hidden = false; panel.setAttribute('aria-busy', 'false'); } }, 20000);
                };
                frame.addEventListener('load', () => {
                    if (frame.src === 'about:blank') return;
                    window.clearTimeout(loadTimer);
                    loading.hidden = true;
                    error.hidden = true;
                    panel.setAttribute('aria-busy', 'false');
                });
                document.querySelectorAll('.approval-claim-preview-trigger').forEach((trigger) => trigger.addEventListener('click', () => {
                    try { attachments = JSON.parse(trigger.dataset.attachments || '[]'); } catch { attachments = []; }
                    if (document.querySelector('[data-approval-history-only="true"]')) {
                        attachments = attachments.map((attachment) => {
                            for (const key of ['url', 'downloadUrl']) {
                                if (!attachment[key]) continue;
                                const url = new URL(attachment[key], window.location.href);
                                url.searchParams.set('history', '1');
                                attachment[key] = url.toString();
                            }
                            return attachment;
                        });
                    }
                    tabs.replaceChildren(...attachments.map((attachment, index) => {
                        const item = document.createElement('li'); item.className = 'nav-item'; item.setAttribute('role', 'presentation');
                        const isImage = String(attachment.mime || '').toLowerCase().startsWith('image/');
                        const isPdf = String(attachment.mime || '').toLowerCase() === 'application/pdf' || /\.pdf(?:$|[?#])/i.test(attachment.url || '');
                        const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg'); icon.setAttribute('viewBox', '0 0 24 24'); icon.setAttribute('aria-hidden', 'true'); icon.classList.add('claim-detail-preview-tab-icon');
                        icon.innerHTML = isImage ? '<rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="m5 17 5-4 3 2 3.2-3 3.8 3"/>' : '<path d="M7 3.5h7l4.5 4.7v12.3H7z"/><path d="M14 3.8v5h4.2"/><text x="8.2" y="16.8" stroke="none" fill="currentColor" font-size="5.2" font-weight="700">PDF</text>';
                        const button = document.createElement('button'); button.type = 'button'; button.className = `nav-link d-inline-flex align-items-center gap-2${index === 0 ? ' active' : ''}`; button.setAttribute('role', 'tab'); button.setAttribute('aria-selected', String(index === 0)); button.setAttribute('aria-label', `${attachment.label || `Lampiran ${index + 1}`}, ${isImage ? 'gambar' : (isPdf ? 'PDF' : 'file')}`); button.tabIndex = index === 0 ? 0 : -1; button.dataset.approvalClaimIndex = String(index); button.append(icon, document.createTextNode(attachment.label || `Lampiran ${index + 1}`));
                        item.append(button); return item;
                    }));
                    tabs.onclick = (event) => { const tab = event.target.closest('[data-approval-claim-index]'); if (tab) selectAttachment(Number(tab.dataset.approvalClaimIndex)); };
                    const details = [['Tanggal nota', trigger.dataset.receiptDate], ['Tanggal kegiatan', trigger.dataset.activityDate], ['Kategori biaya', trigger.dataset.category], ['Nominal', `${trigger.dataset.currency} ${trigger.dataset.amount}`], ['Referensi nota', trigger.dataset.reference], ['Deskripsi', trigger.dataset.description], ['Nama file', attachments[0]?.name || 'Lampiran 1']];
                    fields.replaceChildren(...details.flatMap(([label, value]) => { const dt = document.createElement('dt'); dt.className = 'claim-verification-label'; dt.textContent = label; const dd = document.createElement('dd'); dd.className = 'claim-verification-value'; dd.textContent = value || '—'; return [dt, dd]; }));
                    if (attachments.length) selectAttachment(0);
                }));
                modal.addEventListener('hidden.bs.modal', () => { ++loadToken; window.clearTimeout(loadTimer); window.workspacePdfViewer.destroy(pdfHost.firstElementChild); pdfHost.replaceChildren(); pdfHost.hidden = true; frame.src = 'about:blank'; frame.hidden = false; tabs.replaceChildren(); attachments = []; loading.hidden = true; error.hidden = true; panel.setAttribute('aria-busy', 'false'); });
            });
        </script>
    @endif

    @if ($type === 'leave' && $hasSupportingDocument && $canPreviewSupportingDocument)
        <div class="modal fade" id="approval-supporting-document-modal" tabindex="-1" aria-labelledby="approval-supporting-document-title" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content">
                    @include('modules.partials.workspace-modal-header', ['title' => 'Dokumen pendukung', 'titleId' => 'approval-supporting-document-title', 'number' => $model->request_number, 'icon' => 'document', 'titleClass' => 'h6'])
                    <div class="modal-body p-0" style="min-height: 70vh">
                        @if ($supportingMimeType === 'application/pdf')
                            @include('modules.partials.pdf-viewer', [
                                'url' => route('workspace.hris.supporting-document', ['type' => $type, 'id' => $model->getKey(), 'step' => $step, 'preview' => 1, 'history' => $isHistoryOnly ? 1 : null]),
                                'downloadUrl' => route('workspace.hris.supporting-document', ['type' => $type, 'id' => $model->getKey(), 'step' => $step, 'history' => $isHistoryOnly ? 1 : null]),
                            ])
                        @else
                            @include('modules.partials.image-zoom-viewer', ['src' => route('workspace.hris.supporting-document', ['type' => $type, 'id' => $model->getKey(), 'step' => $step, 'preview' => 1, 'history' => $isHistoryOnly ? 1 : null]), 'title' => 'Dokumen pendukung'])
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($canAct)
    <div class="modal fade" id="approval-reject-modal" tabindex="-1" aria-labelledby="approval-reject-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title" id="approval-reject-title">Tolak pengajuan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <form method="POST" action="{{ route('workspace.hris.approve', [$type, $model->getKey(), $step]) }}">
                    @csrf
                    <div class="modal-body"><p class="text-secondary">Berikan alasan penolakan untuk {{ $model->employee?->full_name ?? 'pemohon' }}.</p><label class="form-label">Alasan penolakan <span class="text-danger">*</span></label><textarea name="comment" class="form-control" rows="4" required maxlength="2000" placeholder="Jelaskan alasan penolakan."></textarea><input type="hidden" name="action" value="reject"></div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Tolak pengajuan</button></div>
                </form>
            </div>
        </div>
    </div>

    @if (in_array($type, ['leave', 'overtime'], true) || ($type === 'claim' && in_array($step, ['manager', 'finance', 'final'], true)))
        <div class="modal fade" id="approval-revision-modal" tabindex="-1" aria-labelledby="approval-revision-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title" id="approval-revision-title">Minta revisi pengajuan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                    <form method="POST" action="{{ route('workspace.hris.approve', [$type, $model->getKey(), $step]) }}">
                        @csrf
                        <div class="modal-body">
                            <p class="text-secondary mb-3">Pilih jenis revisi dan jelaskan perubahan yang harus dilakukan pemohon.</p>
                            <div class="workspace-revision-info mb-3">
                                <button type="button" class="workspace-revision-info-toggle" data-bs-toggle="collapse" data-bs-target="#approval-revision-guide" aria-expanded="false" aria-controls="approval-revision-guide"><span class="workspace-revision-info-title mb-0">Panduan jenis revisi</span><span class="workspace-revision-info-chevron" aria-hidden="true">⌄</span></button>
                                <div id="approval-revision-guide" class="collapse"><div class="workspace-revision-info-content"><div class="workspace-revision-info-item"><strong>Revisi substansi</strong><span>{{ $type === 'claim' ? ($step === 'final' ? 'Perubahan keperluan, rincian biaya, kategori, atau nominal. Pengajuan akan diperiksa ulang oleh Atasan dan Finance, lalu kembali ke Approver final bila masih memenuhi ambang.' : 'Perubahan keperluan, referensi pekerjaan, rincian biaya, kategori, atau nominal. Pengajuan kembali ke Atasan untuk diperiksa ulang.') : 'Perubahan tanggal, jumlah hari, jenis, atau isi utama. Pengajuan akan kembali meminta persetujuan Atasan.' }}</span></div><div class="workspace-revision-info-item"><strong>Revisi administrasi</strong><span>{{ $type === 'claim' ? ($step === 'final' ? 'Perbaikan bukti atau keterangan administratif tanpa mengubah substansi. Setelah dikirim ulang, pengajuan kembali langsung ke Approver final; persetujuan Atasan dan Finance tetap tercatat.' : 'Perbaikan dokumen bukti atau keterangan administratif. Pengajuan kembali ke tahap yang meminta revisi.') : 'Perbaikan dokumen atau keterangan tanpa mengubah isi utama. Pengajuan kembali ke tahap yang meminta revisi.' }}</span></div></div></div>
                            </div>
                            <label class="form-label">Jenis revisi <span class="text-danger">*</span></label><select name="revision_type" class="form-select mb-3" required><option value="substantive">Revisi substansi</option><option value="administrative">Revisi administrasi</option></select>
                            <label class="form-label">Catatan revisi <span class="text-danger">*</span></label><textarea name="comment" class="form-control" rows="4" required maxlength="2000" placeholder="Jelaskan perubahan yang harus dilakukan pemohon."></textarea><input type="hidden" name="action" value="request_revision">
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-warning">Kirim permintaan revisi</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endif
    @endif
@endsection

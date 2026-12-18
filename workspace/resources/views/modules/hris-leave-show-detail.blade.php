@extends('layouts.app', ['title' => 'Detail Cuti dan Sakit'])

@section('content')
    @php
        $statusClass = match ($leaveRequest->status) {
            'approved' => 'success',
            'rejected' => 'danger',
            'needs_revision' => 'warning',
            default => 'primary',
        };
    @endphp

    <div class="workspace-leave-detail-hero">
        <div>
            <div class="workspace-form-kicker">Kehadiran</div>
            <h1 class="h3 mb-1">Detail pengajuan</h1>
            <p class="text-secondary mb-0">
                {{ $leaveRequest->type === 'leave' ? 'Cuti' : 'Sakit' }} · {{ $leaveRequest->employee?->full_name ?? '-' }}
            </p>
        </div>
        <div class="d-flex gap-2 workspace-leave-detail-actions">
            @if ($leaveRequest->status === 'approved')
                @can('print', $leaveRequest)
                    <a href="{{ route('workspace.hris.leave-requests.print', $leaveRequest) }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm"><svg class="me-1" width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 8V3.5h10V8M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2M7 14h10v6.5H7V14Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M17.5 11.5h.01" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>Cetak dokumen</a>
                @endcan
            @endif
            @if ($showRequesterActions && $leaveRequest->status === 'needs_revision')
                <a href="{{ route('workspace.hris.leave-requests.edit', $leaveRequest) }}" class="btn btn-primary btn-sm">Revisi pengajuan</a>
            @endif
            <a href="{{ $detailContext === 'summary' ? route('workspace.hris.leave-summary') : route('workspace.hris.leave-requests') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
        </div>
    </div>

    <div class="workspace-leave-detail-summary">
        <div class="workspace-leave-detail-stat"><span>Jumlah hari</span><strong>{{ $leaveRequest->total_days }}</strong><small>hari diajukan</small></div>
        <div class="workspace-leave-detail-stat"><span>Status</span><strong><span class="badge text-bg-{{ $statusClass }}">{{ $leaveRequest->status_label }}</span></strong><small>status saat ini</small></div>
        <div class="workspace-leave-detail-stat"><span>Diajukan</span><strong>{{ ($leaveRequest->created_at ?? $leaveRequest->submitted_at)?->format('d/m/Y') }}</strong><small>{{ ($leaveRequest->created_at ?? $leaveRequest->submitted_at)?->format('H:i') }} WIB</small></div>
    </div>

    <div class="row g-3 workspace-leave-detail-panels">
        <div class="col-lg-7">
            <section class="card workspace-leave-detail-card h-100">
                <div class="card-header"><span class="workspace-detail-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="3.5" y="5" width="17" height="16" rx="3" stroke="currentColor" stroke-width="1.7"/><path d="M7.5 3v4M16.5 3v4M4 9.5h16M8 13h2m4 0h2m-8 4h2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><div><strong>Tanggal pengajuan</strong><small>Daftar tanggal yang dipilih</small></div></div>
                <div class="card-body">
                    <div class="workspace-leave-requester-context" aria-label="Informasi karyawan pemohon">
                        <div class="workspace-leave-requester-item is-requester"><span class="workspace-leave-requester-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="3.4" stroke="currentColor" stroke-width="1.7"/><path d="M5.5 20c.5-3.3 2.7-5 6.5-5s6 1.7 6.5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><div><small>Pemohon</small><strong>{{ $leaveRequest->employee?->full_name ?? '-' }}</strong><span>NIP: {{ $leaveRequest->employee?->employee_number ?? '-' }}</span></div></div>
                        <div class="workspace-leave-requester-item"><small>Perusahaan</small><strong>{{ $leaveRequest->employee?->company?->name ?? '-' }}</strong></div>
                        <div class="workspace-leave-requester-item"><small>Unit / jabatan</small><strong>{{ $leaveRequest->employee?->organizationUnit?->name ?? $leaveRequest->employee?->job_title ?? '-' }}</strong></div>
                    </div>
                    <div class="workspace-leave-date-list">
                        @forelse ($leaveRequest->dates as $index => $date)
                            @php
                                $holidayInfo = $holidayDates->get($date->leave_date?->toDateString());
                            @endphp
                            <div class="workspace-leave-date-item">
                                <span>{{ $index + 1 }}</span>
                                <strong>{{ $date->leave_date?->format('d/m/Y') }}</strong>
                                <small>
                                    {{ $date->leave_date?->translatedFormat('l') }}
                                    @if ($holidayInfo)
                                        <span class="d-block text-warning-emphasis fw-semibold">Hari libur: {{ $holidayInfo->name }}</span>
                                        @if ($leaveRequest->holiday_workday_exception)
                                            <span class="d-block text-info-emphasis fw-semibold">Pemohon mengonfirmasi bertugas/kerja</span>
                                        @endif
                                    @endif
                                </small>
                            </div>
                        @empty
                            <p class="text-secondary mb-0">Belum ada tanggal.</p>
                        @endforelse
                    </div>
                    <hr>
                    <div class="workspace-detail-reason"><span>Alasan pengajuan</span><p>{{ $leaveRequest->reason ?: 'Tidak ada alasan.' }}</p></div>
                    @if ($hasSupportingDocument)
                        <div class="workspace-leave-supporting-document">
                            <div class="workspace-leave-supporting-copy"><span class="workspace-detail-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M7 3.75h7l4 4v12.5H6a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2h1Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M14 4v4h4M8 13h8m-8 3.5h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><div><strong>Dokumen pendukung</strong><small>Surat pendukung pengajuan tersedia.</small></div></div>
                            @if ($canPreviewSupportingDocument)
                                <button type="button" class="btn btn-sm btn-outline-primary workspace-leave-document-action" data-bs-toggle="modal" data-bs-target="#supporting-document-modal"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg>Lihat dokumen</button>
                            @else
                                <a href="{{ route('workspace.hris.leave-requests.supporting-document', $leaveRequest) }}" class="btn btn-sm btn-outline-primary workspace-leave-document-action"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5v11m0 0 4-4m-4 4-4-4M5 16v4h14v-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>Unduh dokumen</a>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        </div>
        <div class="col-lg-5">
            @php
                $timelineId = 'leave-approval-timeline-'.$leaveRequest->getKey();
            @endphp
            <section class="card workspace-leave-detail-card workspace-leave-timeline-card h-100">
                <h2 class="card-header p-0 mb-0">
                    <button class="workspace-leave-timeline-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $timelineId }}" aria-expanded="true" aria-controls="{{ $timelineId }}">
                        <span class="workspace-detail-icon is-timeline" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 8v4l2.5 1.5M20 12a8 8 0 1 1-2.34-5.66M20 4v5h-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        <span class="workspace-leave-timeline-title"><strong>Timeline approval</strong><small>Riwayat proses pengajuan</small></span>
                        <span class="workspace-leave-timeline-count">{{ $leaveRequest->approvalEvents->count() + 1 }} aktivitas</span>
                        <svg class="workspace-leave-timeline-chevron" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </h2>
                <div class="collapse show" id="{{ $timelineId }}">
                <div class="card-body workspace-leave-timeline-body">
                    <div class="workspace-detail-timeline">
                        <div class="workspace-detail-timeline-item is-done">
                            <span class="workspace-detail-timeline-dot">✓</span>
                            <div><strong>Pengajuan dibuat</strong><small>{{ ($leaveRequest->created_at ?? $leaveRequest->submitted_at)?->format('d/m/Y H:i') }} WIB{{ $leaveRequest->reason ? ' · Alasan pengajuan: '.$leaveRequest->reason : '' }}</small></div>
                        </div>
                        @forelse ($leaveRequest->approvalEvents as $event)
                            <div class="workspace-detail-timeline-item {{ $event->action === 'reject' ? 'is-danger' : ($event->action === 'request_revision' ? 'is-warning' : 'is-done') }}">
                                <span class="workspace-detail-timeline-dot">{{ $event->action === 'approve' ? '✓' : ($event->action === 'reject' ? '×' : '↻') }}</span>
                                <div><strong>{{ $event->action === 'request_revision' ? 'Meminta revisi' : ($event->action === 'resubmitted' ? 'Pengajuan dikirim ulang' : ($event->step === 'manager' ? 'Approval atasan' : 'Approval HR')) }}</strong><small>{{ $event->created_at?->format('d/m/Y H:i') }} WIB{{ $event->comment ? ' · Keterangan: '.$event->comment : '' }}</small></div>
                            </div>
                        @empty
                            <div class="text-secondary small">Belum ada aktivitas approval.</div>
                        @endforelse
                    </div>
                </div>
                </div>
            </section>
        </div>
    </div>

    @if ($hasSupportingDocument && $canPreviewSupportingDocument)
            <div class="modal fade" id="supporting-document-modal" tabindex="-1" aria-labelledby="supporting-document-title" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content">@include('modules.partials.workspace-modal-header', ['title' => 'Dokumen pendukung', 'titleId' => 'supporting-document-title', 'number' => $leaveRequest->request_number, 'icon' => 'document', 'titleClass' => 'h6'])<div class="modal-body p-0" style="min-height:70vh">
                    @if ($supportingMimeType === 'application/pdf')
                        @include('modules.partials.pdf-viewer', [
                            'url' => route('workspace.hris.leave-requests.supporting-document', [$leaveRequest, 'preview' => 1]),
                            'downloadUrl' => route('workspace.hris.leave-requests.supporting-document', $leaveRequest),
                        ])
                    @else
                        @include('modules.partials.image-zoom-viewer', ['src' => route('workspace.hris.leave-requests.supporting-document', [$leaveRequest, 'preview' => 1]), 'title' => 'Dokumen pendukung'])
                    @endif
                </div></div></div>
            </div>
    @endif
@endsection

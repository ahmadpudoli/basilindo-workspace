@extends('layouts.app', ['title' => 'Ajukan Cuti atau Sakit'])
@section('content')
@php($dateRows = old('dates', ['']))
@php($hasHrApprover = $hrApprovers->isNotEmpty())
@php($isDraft = isset($leaveRequest) && $leaveRequest->status === 'draft')
@php($isRevision = isset($leaveRequest) && $leaveRequest->status === 'needs_revision')
@php($collectiveHolidaysForInfo = $collectiveHolidays)
@php($collectiveHolidays = collect())
@if($isDraft || $isRevision)
    @php($dateRows = old('dates', $leaveRequest->dates->pluck('leave_date')->map(fn ($date) => $date->format('Y-m-d'))->all()))
@endif
<div class="mb-4"><div class="text-uppercase text-secondary small fw-semibold mb-2">Kehadiran</div><h1 class="h3 mb-1">{{ $isRevision ? 'Revisi pengajuan cuti atau sakit' : ($isDraft ? 'Edit draft cuti atau sakit' : 'Ajukan cuti atau sakit') }}</h1><p class="text-secondary mb-0">{{ $isRevision ? 'Perbaiki data sesuai catatan revisi, lalu kirim ulang untuk diproses.' : 'Lengkapi data pengajuan. Tanggal yang beririsan dengan pengajuan aktif akan ditolak.' }}</p></div>
@if($isRevision)<div class="alert alert-warning workspace-alert mb-3"><strong>Alasan revisi:</strong> {{ $leaveRequest->revision_reason ?: 'Periksa kembali data pengajuan.' }}<br><small>Diminta oleh {{ $leaveRequest->revision_requested_role === 'hr' ? 'HR' : 'atasan' }}</small></div>@endif
<form method="POST" action="{{ ($isDraft || $isRevision) ? route('workspace.hris.leave-requests.resubmit', $leaveRequest) : route('workspace.hris.leave-requests.store') }}" enctype="multipart/form-data" class="card card-body workspace-leave-form workspace-leave-form-columns" data-leave-form data-client-validation="leave-request" data-workspace-ajax-mutation data-ajax-loading="Menyimpan pengajuan..." data-confirm="Kirim pengajuan cuti/sakit untuk diproses atasan? Setelah dikirim, draft tidak dapat dihapus lagi." data-confirm-value="submit" data-confirm-action="Kirim pengajuan" data-has-supporting-document="{{ isset($hasSupportingDocument) && $hasSupportingDocument ? '1' : '0' }}" data-remaining-leave="{{ max(0, $quota - $usedLeave) }}" data-holidays='@json($blockedHolidays->map(fn ($holiday) => ['date' => $holiday->holiday_date->toDateString(), 'name' => $holiday->name, 'type' => $holiday->type])->values())' novalidate>
@csrf
@if($isDraft || $isRevision) @method('PUT') @endif
<div class="alert alert-danger d-none mb-0" data-workspace-mutation-error role="alert"></div>
<div class="workspace-leave-column">
<section class="workspace-form-section mb-4"><h2 class="h6 mb-3">Informasi pengajuan</h2><div class="workspace-floating-field"><input id="leave-request-number" class="form-control" value="{{ $requestNumber }}" readonly><label for="leave-request-number" class="form-label">Nomor pengajuan</label></div><div class="form-text mt-2">Nomor menggunakan master penomoran perusahaan dan dikunci saat pengajuan dikirim.</div></section>
<section class="workspace-date-panel">
    <div class="workspace-leave-quota" data-quota-panel><div><span>Kuota cuti {{ $year }}</span><strong>{{ $quota }} hari</strong></div><div><span>Sudah disetujui</span><strong>{{ $usedLeave }} hari</strong></div><div><span>Sisa cuti</span><strong>{{ max(0, $quota - $usedLeave) }} hari</strong></div><div><span>Sakit tercatat</span><strong>{{ $sickDays }} hari</strong></div></div>
    <div class="workspace-leave-section-heading workspace-date-heading"><h2>Tanggal pengajuan <span class="text-danger">*</span></h2><button type="button" class="btn btn-outline-primary btn-sm" data-add-leave-date>+ Tambah tanggal</button></div>
    <div class="workspace-leave-dates" data-date-list>@foreach($dateRows as $index => $date)<div class="workspace-leave-date-row" data-date-row><span class="workspace-leave-date-index">{{ $index + 1 }}</span><input type="date" name="dates[]" class="form-control" value="{{ $date }}" aria-label="Tanggal pengajuan {{ $index + 1 }}"><button type="button" class="btn btn-outline-secondary btn-sm" data-remove-leave-date>Hapus</button></div>@endforeach</div>
    @error('dates')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <div class="invalid-feedback d-block" data-date-error hidden></div>
    <div class="workspace-holiday-workday-confirmation mt-2" data-holiday-workday-confirmation hidden><div class="form-check"><input class="form-check-input" id="holiday-workday-exception" name="holiday_workday_exception" type="checkbox" value="1" @checked(old('holiday_workday_exception', isset($leaveRequest) && $leaveRequest->holiday_workday_exception))><label class="form-check-label fw-semibold" for="holiday-workday-exception">Saya dijadwalkan bertugas pada tanggal libur yang dipilih.</label></div><div class="form-text">Approver akan memeriksa jadwal piket atau konfirmasi atasan secara manual.</div>@error('holiday_workday_exception')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
    <div class="form-text">Tanggal dapat diisi mundur. Hari libur hanya dapat diajukan jika Anda dijadwalkan bertugas dan mengonfirmasi di atas. Untuk cuti, jumlah tanggal tidak boleh melebihi sisa kuota.</div>
    @if($collectiveHolidaysForInfo->isNotEmpty())<div class="accordion workspace-leave-holidays mt-3" id="leave-holidays-info-{{ $year }}"><div class="accordion-item"><h3 class="accordion-header" id="leave-holidays-info-heading-{{ $year }}"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#leave-holidays-info-panel-{{ $year }}" aria-expanded="false" aria-controls="leave-holidays-info-panel-{{ $year }}"><span><strong>Cuti bersama {{ $year }}</strong><small>{{ $collectiveHolidaysForInfo->count() }} hari tidak mengurangi kuota cuti tahunan</small></span></button></h3><div id="leave-holidays-info-panel-{{ $year }}" class="accordion-collapse collapse" aria-labelledby="leave-holidays-info-heading-{{ $year }}" data-bs-parent="#leave-holidays-info-{{ $year }}"><div class="accordion-body"><ul>@foreach($collectiveHolidaysForInfo as $holiday)<li>{{ $holiday->holiday_date->format('d/m/Y') }} — {{ $holiday->name }}</li>@endforeach</ul><small>Cuti bersama tidak mengurangi kuota cuti tahunan.</small></div></div></div></div>@endif
    {{-- Legacy collective-leave panel is intentionally suppressed; informational panel above reflects current quota policy. --}}
</section>
<section class="workspace-leave-section workspace-leave-reason-section"><div class="workspace-leave-section-heading"><h2>Alasan <span class="text-danger">*</span></h2></div><textarea name="reason" class="form-control" rows="4" maxlength="2000" placeholder="Tuliskan alasan pengajuan..." aria-describedby="reason-error">{{ old('reason', ($isDraft || $isRevision) ? $leaveRequest->reason : null) }}</textarea><div class="invalid-feedback d-block" id="reason-error" data-reason-error hidden></div></section>
</div>
<div class="workspace-leave-column">
<section class="workspace-form-section workspace-leave-section workspace-leave-type-section"><div class="workspace-leave-section-heading"><div><h2>Jenis pengajuan <span class="text-danger">*</span></h2><p>Pilih jenis pengajuan yang akan diproses.</p></div></div><div class="workspace-leave-type-grid"><label class="workspace-choice-card workspace-choice-card-leave"><input type="radio" name="type" value="leave" @checked(old('type', 'leave') === 'leave') data-leave-type aria-label="Cuti"><span class="workspace-choice-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="3.5" y="4.5" width="17" height="16" rx="3" stroke="currentColor" stroke-width="1.8"/><path d="M7.5 3.5v3M16.5 3.5v3M3.5 9h17M8 13h3M8 17h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><span class="workspace-choice-content"><strong>Cuti</strong><small>Menggunakan kuota cuti tahunan.</small></span><span class="workspace-choice-check" aria-hidden="true">✓</span></label><label class="workspace-choice-card workspace-choice-card-sick"><input type="radio" name="type" value="sick" @checked(old('type') === 'sick') data-leave-type aria-label="Sakit"><span class="workspace-choice-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M9 4.5h6a2 2 0 0 1 2 2v1h1.5A2.5 2.5 0 0 1 21 10v8.5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V10a2.5 2.5 0 0 1 2.5-2.5H7v-1a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8"/><path d="M12 11v5M9.5 13.5h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><span class="workspace-choice-content"><strong>Sakit</strong><small>Tidak mengurangi kuota, wajib melampirkan surat.</small></span><span class="workspace-choice-check" aria-hidden="true">✓</span></label></div></section>
<section class="workspace-leave-section workspace-leave-document-section"><div class="workspace-leave-section-heading"><h2>Dokumen pendukung <span class="text-danger {{ old('type', ($isDraft || $isRevision) ? $leaveRequest->type : 'leave') === 'sick' && !($hasSupportingDocument ?? false) ? '' : 'd-none' }}" data-supporting-required>*</span></h2></div>@if(($isDraft || $isRevision) && ($hasSupportingDocument ?? false))<div class="workspace-approval-panel workspace-supporting-document-compact mb-2"><div class="workspace-supporting-document-meta"><strong>Dokumen tersimpan</strong><span>{{ $supportingMimeType ?: 'Dokumen pendukung' }}</span></div><div class="workspace-supporting-document-actions">@if($canPreviewSupportingDocument)<button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#leave-draft-supporting-document-modal">Tampilkan</button>@endif<a href="{{ route('workspace.hris.leave-requests.supporting-document', $leaveRequest) }}" class="btn btn-sm btn-outline-secondary">Unduh</a></div></div>@elseif(($isDraft || $isRevision) && ($supportingDocumentMissing ?? false))<div class="alert alert-warning py-2 px-3 mb-2" role="status">File dokumen pendukung tidak ditemukan di penyimpanan, sehingga belum dapat ditampilkan atau diunduh. Unggah ulang file di bawah ini untuk melampirkannya kembali.</div>@elseif(($isDraft || $isRevision))<div class="alert alert-info py-2 px-3 mb-2" role="status">Belum ada dokumen pendukung tersimpan pada pengajuan ini. Unggah file di bawah ini agar dapat dilihat setelah tersimpan.</div>@endif<input type="file" name="supporting_document" class="form-control" accept=".pdf,.jpg,.jpeg,.png" data-supporting-document aria-describedby="supporting-document-error"><div class="form-text">{{ (($isDraft || $isRevision) && ($hasSupportingDocument ?? false)) ? 'Opsional. Upload file baru jika ingin mengganti dokumen sebelumnya.' : 'Wajib untuk sakit. PDF/JPG/PNG, maksimal 5 MB.' }}</div><div class="invalid-feedback d-block" id="supporting-document-error" data-document-error hidden></div></section>
<section class="workspace-leave-section workspace-leave-employee-section"><div class="workspace-leave-section-heading"><h2>Informasi karyawan</h2></div><div class="workspace-employee-summary"><div><span>Nama</span><strong>{{ $employee->full_name }}</strong></div><div><span>NIP</span><strong>{{ $employee->employee_number }}</strong></div><div><span>Jabatan</span><strong>{{ $employee->job_title ?? 'Belum diatur' }}</strong></div><div><span>Perusahaan</span><strong>{{ $employee->company?->name ?? '-' }}</strong></div></div></section>
<section class="workspace-leave-section workspace-leave-manager-section"><div class="workspace-leave-section-heading"><h2>Informasi atasan</h2></div><div class="workspace-approval-panel">@if($employee->manager)<strong>{{ $employee->manager->full_name }}</strong><span>{{ $employee->manager->job_title ?? 'Atasan langsung' }} · {{ $employee->manager->employee_number }}</span>@else<span class="text-danger">Atasan langsung belum dikonfigurasi.</span>@endif</div></section>
<section class="workspace-leave-section workspace-leave-hr-section"><div class="workspace-leave-section-heading"><h2>Informasi HR</h2></div><div class="workspace-approval-panel {{ $hasHrApprover ? '' : 'is-missing' }}">@forelse($hrApprovers as $approver)<div class="workspace-approval-person"><span class="workspace-approval-avatar">{{ \App\Support\NameFormatter::initials($approver->user?->name, 2, '?') }}</span><span><strong>{{ \App\Support\NameFormatter::normalize($approver->user?->name) }}</strong><small>{{ $approver->user?->email }}</small></span></div>@empty<span class="text-danger">Approver HR belum dikonfigurasi untuk perusahaan ini.</span>@endforelse</div></section>
</div>
<div class="card-footer workspace-submit-actions"><a href="{{ route('workspace.hris.leave-requests') }}" class="btn btn-sm workspace-submit-action workspace-submit-action--cancel"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"/></svg><span>Batal</span></a><button class="btn btn-sm workspace-submit-action workspace-submit-action--draft" type="submit" name="action" value="draft"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h12l3 3v13H4V5a1 1 0 0 1 1-1Z"/><path d="M8 4v6h8V4M8 20v-6h8v6"/></svg><span>{{ $isRevision ? 'Simpan perubahan' : 'Simpan draft' }}</span></button><button class="btn btn-sm workspace-submit-action workspace-submit-action--primary" type="submit" name="action" value="submit" @disabled(!$hasHrApprover)><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 3 10 14"/><path d="m21 3-7 18-4-7-7-4 18-7Z"/></svg><span>{{ $isRevision ? 'Kirim revisi' : 'Kirim pengajuan' }}</span></button></div>
</form>
@if(($isDraft || $isRevision) && ($hasSupportingDocument ?? false) && ($canPreviewSupportingDocument ?? false))
<div class="modal fade" id="leave-draft-supporting-document-modal" tabindex="-1" aria-labelledby="leave-draft-supporting-document-title" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content">@include('modules.partials.workspace-modal-header', ['title' => 'Preview dokumen', 'titleId' => 'leave-draft-supporting-document-title', 'kicker' => 'Dokumen pendukung', 'icon' => 'document'])<div class="modal-body p-0" style="min-height:70vh">@if($supportingMimeType === 'application/pdf')
@include('modules.partials.pdf-viewer', ['url' => route('workspace.hris.leave-requests.supporting-document', [$leaveRequest, 'preview' => 1]), 'downloadUrl' => route('workspace.hris.leave-requests.supporting-document', $leaveRequest)])
@else
@include('modules.partials.image-zoom-viewer', ['src' => route('workspace.hris.leave-requests.supporting-document', [$leaveRequest, 'preview' => 1]), 'title' => 'Dokumen pendukung'])
@endif</div></div></div></div>
@endif
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-leave-form]');
    if (!form) return;
    const [leftColumn, rightColumn] = form.querySelectorAll('.workspace-leave-column');
    const numberSection = form.querySelector('#leave-request-number')?.closest('.workspace-form-section');
    const typeSection = form.querySelector('.workspace-leave-type-section');
    const documentSection = form.querySelector('.workspace-leave-document-section');
    const datePanel = form.querySelector('.workspace-date-panel');
    const reasonSection = form.querySelector('.workspace-leave-reason-section');
    const employeeSection = form.querySelector('.workspace-leave-employee-section');
    const managerSection = form.querySelector('.workspace-leave-manager-section');
    const hrSection = form.querySelector('.workspace-leave-hr-section');

    if (leftColumn && rightColumn && numberSection && typeSection && documentSection && datePanel && reasonSection && employeeSection && managerSection && hrSection) {
        const accordion = document.createElement('div');
        accordion.className = 'accordion workspace-claim-info-accordion workspace-leave-info-accordion mt-3';
        accordion.id = 'leave-request-information';
        accordion.innerHTML = `<div class="accordion-item border rounded-3 overflow-hidden">
            <h2 class="accordion-header" id="leave-request-information-heading">
                <button class="accordion-button fw-semibold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#leave-request-information-panel" aria-expanded="false" aria-controls="leave-request-information-panel">
                    <span class="workspace-claim-info-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="9" cy="8" r="3" stroke="currentColor" stroke-width="1.7"/><path d="M3.5 19v-1.2A4.8 4.8 0 0 1 8.3 13h1.4a4.8 4.8 0 0 1 4.8 4.8V19M16 5.5a3 3 0 0 1 0 5.8M16.5 13.2a4.5 4.5 0 0 1 4 4.5V19" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <span>Informasi karyawan dan alur persetujuan</span>
                </button>
            </h2>
            <div id="leave-request-information-panel" class="accordion-collapse collapse" aria-labelledby="leave-request-information-heading" data-bs-parent="#leave-request-information"><div class="accordion-body p-3"></div></div>
        </div>`;
        const accordionBody = accordion.querySelector('.accordion-body');
        accordionBody.append(employeeSection, managerSection, hrSection);
        leftColumn.append(typeSection, documentSection, accordion);
        rightColumn.append(datePanel, reasonSection);
    }

    const list = form.querySelector('[data-date-list]');
    const addButton = form.querySelector('[data-add-leave-date]');
    const typeInputs = [...form.querySelectorAll('[data-leave-type]')];
    const documentInput = form.querySelector('[data-supporting-document]');
    const reasonInput = form.querySelector('[name="reason"]');
    const dateError = form.querySelector('[data-date-error]');
    const documentError = form.querySelector('[data-document-error]');
    const reasonError = form.querySelector('[data-reason-error]');
    const remaining = Number(form.dataset.remainingLeave || 0);
    const hasPreviousDocument = form.dataset.hasSupportingDocument === '1';
    const holidays = JSON.parse(form.dataset.holidays || '[]');
    const holidayByDate = new Map(holidays.map((holiday) => [holiday.date, holiday]));

    const setError = (input, message) => {
        input?.classList.toggle('is-invalid', Boolean(message));
        input?.setAttribute('aria-invalid', message ? 'true' : 'false');
        if (input?.matches('[name="dates[]"]')) {
            const visibleDate = input.previousElementSibling?.querySelector('.workspace-localized-date-input');
            visibleDate?.classList.toggle('is-invalid', Boolean(message));
            visibleDate?.setAttribute('aria-invalid', message ? 'true' : 'false');
        }
    };
    const setMessage = (element, message) => {
        element.textContent = message || '';
        element.hidden = !message;
        element.classList.toggle('d-block', Boolean(message));
    };
    const selectedDocumentPreview = document.createElement('div');
    selectedDocumentPreview.className = 'workspace-attachment-selection-preview';
    selectedDocumentPreview.hidden = true;
    selectedDocumentPreview.setAttribute('aria-live', 'polite');
    documentInput.insertAdjacentElement('afterend', selectedDocumentPreview);
    documentInput.classList.add('claim-native-file-input');
    documentInput.tabIndex = -1;
    documentInput.setAttribute('aria-label', 'Pilih dokumen dari perangkat');
    const attachmentPicker = document.createElement('div');
    attachmentPicker.className = 'd-flex flex-wrap gap-2 mt-2';
    const makePickerButton = (label, attribute, icon) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-sm claim-item-file-button';
        button.setAttribute(attribute, '');
        button.innerHTML = icon;
        button.append(document.createTextNode(label));
        return button;
    };
    const chooseFileButton = makePickerButton('Pilih file', 'data-choose-leave-file', '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v5h14v-5"/></svg>');
    const takePhotoButton = makePickerButton('Ambil foto', 'data-capture-leave-photo', '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h3l1.5-2h7L17 8h3v11H4z"/><circle cx="12" cy="13" r="3.2"/></svg>');
    attachmentPicker.append(chooseFileButton, takePhotoButton);
    documentInput.insertAdjacentElement('afterend', attachmentPicker);
    const cameraModal = document.createElement('div');
    cameraModal.className = 'modal fade';
    cameraModal.tabIndex = -1;
    cameraModal.setAttribute('aria-labelledby', 'leave-camera-title');
    cameraModal.setAttribute('aria-hidden', 'true');
    cameraModal.innerHTML = '<div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-6" id="leave-camera-title">Ambil foto dokumen</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body"><video class="claim-camera-video w-100 rounded-3" autoplay playsinline></video><div class="alert alert-warning mt-3 mb-0" hidden></div></div><div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-primary btn-sm" disabled>Ambil foto</button></div></div></div>';
    document.body.append(cameraModal);
    const cameraVideo = cameraModal.querySelector('video');
    const cameraError = cameraModal.querySelector('.alert');
    const captureButton = cameraModal.querySelector('.modal-footer .btn-primary');
    let cameraStream = null;
    const stopCamera = () => {
        cameraStream?.getTracks().forEach((track) => track.stop());
        cameraStream = null;
        cameraVideo.srcObject = null;
        captureButton.disabled = true;
    };
    cameraModal.addEventListener('hidden.bs.modal', stopCamera);
    chooseFileButton.addEventListener('click', () => {
        try {
            if (typeof documentInput.showPicker === 'function') documentInput.showPicker();
            else documentInput.click();
        } catch {
            documentInput.click();
        }
    });
    takePhotoButton.addEventListener('click', async () => {
        cameraError.hidden = true;
        bootstrap.Modal.getOrCreateInstance(cameraModal).show();
        try {
            if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                throw new Error('Perangkat atau browser tidak menyediakan akses kamera. Gunakan tombol Pilih file.');
            }
            cameraStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            cameraVideo.srcObject = cameraStream;
            await cameraVideo.play();
            captureButton.disabled = false;
        } catch (error) {
            cameraError.hidden = false;
            cameraError.textContent = error.name === 'NotAllowedError'
                ? 'Izin kamera ditolak. Izinkan akses kamera pada browser, atau gunakan Pilih file.'
                : (error.message || 'Kamera tidak dapat diakses. Gunakan Pilih file.');
        }
    });
    captureButton.addEventListener('click', () => {
        if (!cameraVideo.videoWidth || !cameraStream) return;
        const canvas = document.createElement('canvas');
        canvas.width = cameraVideo.videoWidth;
        canvas.height = cameraVideo.videoHeight;
        canvas.getContext('2d')?.drawImage(cameraVideo, 0, 0, canvas.width, canvas.height);
        canvas.toBlob((blob) => {
            if (!blob) {
                cameraError.hidden = false;
                cameraError.textContent = 'Foto tidak dapat diproses. Silakan coba lagi.';
                return;
            }
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], `dokumen-pendukung-${Date.now()}.jpg`, { type: 'image/jpeg' }));
            documentInput.files = transfer.files;
            documentInput.dispatchEvent(new Event('change', { bubbles: true }));
            bootstrap.Modal.getOrCreateInstance(cameraModal).hide();
        }, 'image/jpeg', .88);
    });
    let selectedDocumentPreviewUrl = null;
    let compressionNotice = '';
    const compressionProcessedFiles = new WeakSet();
    const isImageFile = (file) => file.type.startsWith('image/') || /\.(jpe?g|png)$/i.test(file.name);
    const compressImageWithoutResizing = async (file) => {
        if (!isImageFile(file)) return file;
        try {
            const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
            const canvas = document.createElement('canvas');
            canvas.width = bitmap.width;
            canvas.height = bitmap.height;
            const context = canvas.getContext('2d');
            if (!context) {
                bitmap.close();
                return file;
            }
            context.drawImage(bitmap, 0, 0);
            bitmap.close();
            const outputType = file.type === 'image/png' || /\.png$/i.test(file.name) ? 'image/png' : 'image/jpeg';
            const compressedBlob = await new Promise((resolve) => canvas.toBlob(resolve, outputType, outputType === 'image/jpeg' ? .92 : undefined));
            if (!compressedBlob || compressedBlob.size >= file.size) return file;
            return new File([compressedBlob], file.name, { type: outputType, lastModified: file.lastModified });
        } catch {
            return file;
        }
    };
    const renderSelectedDocument = () => {
        if (selectedDocumentPreviewUrl) URL.revokeObjectURL(selectedDocumentPreviewUrl);
        selectedDocumentPreviewUrl = null;
        selectedDocumentPreview.replaceChildren();
        const file = documentInput.files?.[0];
        selectedDocumentPreview.hidden = !file;
        if (!file) return;

        if (isImageFile(file)) {
            selectedDocumentPreviewUrl = URL.createObjectURL(file);
            const thumbnail = document.createElement('img');
            thumbnail.className = 'workspace-attachment-selection-thumbnail';
            thumbnail.src = selectedDocumentPreviewUrl;
            thumbnail.alt = `Pratinjau ${file.name}`;
            selectedDocumentPreview.append(thumbnail);
        } else if (file.type === 'application/pdf' || /\.pdf$/i.test(file.name)) {
            const fileIcon = document.createElement('span');
            fileIcon.className = 'workspace-document-file-icon';
            fileIcon.textContent = 'PDF';
            selectedDocumentPreview.append(fileIcon);
            window.workspaceRenderPdfThumbnail(file).then((thumbnailUrl) => {
                if (documentInput.files?.[0] !== file) return;
                const thumbnail = document.createElement('img');
                thumbnail.className = 'workspace-attachment-selection-thumbnail';
                thumbnail.src = thumbnailUrl;
                thumbnail.alt = `Pratinjau ${file.name}`;
                fileIcon.replaceWith(thumbnail);
            }).catch(() => {});
        } else {
            const fileIcon = document.createElement('span');
            fileIcon.className = 'workspace-document-file-icon';
            fileIcon.textContent = 'PDF';
            selectedDocumentPreview.append(fileIcon);
        }

        const metadata = document.createElement('div');
        metadata.className = 'workspace-attachment-selection-metadata';
        const filename = document.createElement('strong');
        filename.textContent = file.name;
        const size = document.createElement('span');
        size.textContent = `${(file.size / (1024 * 1024)).toFixed(2)} MB`;
        metadata.append(filename, size);
        if (compressionNotice) {
            const compressionStatus = document.createElement('span');
            compressionStatus.textContent = compressionNotice;
            metadata.append(compressionStatus);
        }

        const removeButton = document.createElement('button');
        removeButton.className = 'btn btn-sm btn-outline-danger workspace-attachment-selection-remove';
        removeButton.type = 'button';
        removeButton.textContent = 'Hapus file';
        removeButton.setAttribute('aria-label', `Hapus lampiran ${file.name}`);
        removeButton.addEventListener('click', () => {
            documentInput.value = '';
            renderSelectedDocument();
            validate();
        });
        selectedDocumentPreview.append(metadata, removeButton);
    };
    const selectedType = () => form.querySelector('[data-leave-type]:checked')?.value;
    const dateInputs = () => [...list.querySelectorAll('input[name="dates[]"]')];
    const holidayWorkdayConfirmation = form.querySelector('[data-holiday-workday-confirmation]');
    const holidayWorkdayCheckbox = form.querySelector('[name="holiday_workday_exception"]');
    const syncHolidayWorkdayConfirmation = () => {
        const hasHolidayDate = dateInputs().some((input) => input.value && holidayByDate.has(input.value));
        holidayWorkdayConfirmation.hidden = !hasHolidayDate;
        if (!hasHolidayDate) {
            holidayWorkdayCheckbox.checked = false;
            holidayWorkdayCheckbox.classList.remove('is-invalid');
            holidayWorkdayCheckbox.setAttribute('aria-invalid', 'false');
        }
        return hasHolidayDate;
    };

    const refresh = () => {
        dateInputs().forEach((input, index) => {
            const row = input.closest('[data-date-row]');
            row.querySelector('.workspace-leave-date-index').textContent = index + 1;
            row.querySelector('[data-remove-leave-date]').disabled = list.children.length === 1;
            input.setAttribute('aria-label', `Tanggal pengajuan ${index + 1}`);
            row.querySelector('.workspace-localized-date-input')?.setAttribute('aria-label', `Tanggal pengajuan ${index + 1}`);
        });
        const sick = selectedType() === 'sick';
        form.querySelector('[data-supporting-required]').classList.toggle('d-none', !sick);
        form.querySelector('[data-quota-panel]').classList.toggle('opacity-50', sick);
        addButton.disabled = false;
        syncHolidayWorkdayConfirmation();
    };

    const validate = () => {
        let firstInvalid = null;
        const fail = (input, message, messageElement = null) => {
            setError(input, message);
            if (messageElement) setMessage(messageElement, message);
            if (!firstInvalid) firstInvalid = input;
        };
        const dates = dateInputs();
        const values = dates.map((input) => input.value).filter(Boolean);
        const type = selectedType();
        const reason = reasonInput.value.trim();
        const hasHolidayDate = syncHolidayWorkdayConfirmation();

        dates.forEach((input) => setError(input, ''));
        setMessage(dateError, '');
        setError(documentInput, '');
        setMessage(documentError, '');
        setError(reasonInput, '');
        setMessage(reasonError, '');

        if (!type) fail(typeInputs[0], 'Pilih jenis pengajuan.');
        const emptyDate = dates.find((input) => !input.value);
        if (emptyDate) {
            fail(emptyDate, 'Semua baris tanggal wajib diisi.', dateError);
        } else if (values.length === 0) {
            fail(dates[0], 'Pilih minimal satu tanggal pengajuan.', dateError);
        } else if (values.length !== new Set(values).size) {
            const seen = new Set();
            const duplicate = dates.find((input) => seen.has(input.value) || !seen.add(input.value));
            fail(duplicate || dates[0], 'Tanggal pengajuan tidak boleh duplikat.', dateError);
        } else if (type === 'leave' && values.length > remaining) {
            fail(dates[remaining] || dates[0], `Jumlah tanggal tidak boleh melebihi sisa kuota (${remaining} hari).`, dateError);
        }
        if (hasHolidayDate && !holidayWorkdayCheckbox.checked) fail(holidayWorkdayCheckbox, 'Konfirmasikan bahwa Anda dijadwalkan bertugas pada tanggal libur yang dipilih.', dateError);

        if (!reason) fail(reasonInput, 'Alasan pengajuan wajib diisi.', reasonError);
        if (reason.length > 2000) fail(reasonInput, 'Alasan maksimal 2.000 karakter.', reasonError);

        const file = documentInput.files[0];
        if (type === 'sick' && !file && !hasPreviousDocument) fail(documentInput, 'Surat pendukung wajib diunggah untuk pengajuan sakit.', documentError);
        if (file && (!/\.(pdf|jpe?g|png)$/i.test(file.name) || file.size > 5 * 1024 * 1024)) {
            fail(documentInput, 'Dokumen harus PDF/JPG/PNG dan maksimal 5 MB.', documentError);
        }
        return firstInvalid;
    };

    documentInput.addEventListener('change', async () => {
        const file = documentInput.files?.[0];
        if (!file) {
            compressionNotice = '';
            renderSelectedDocument();
            validate();
            return;
        }
        if (!isImageFile(file) || compressionProcessedFiles.has(file)) {
            renderSelectedDocument();
            validate();
            return;
        }

        const isPng = file.type === 'image/png' || /\.png$/i.test(file.name);
        compressionNotice = isPng
            ? 'Mengompres PNG secara lossless; resolusi asli dipertahankan.'
            : 'Mengompres JPEG pada kualitas tinggi 92%; resolusi asli dipertahankan.';
        renderSelectedDocument();
        const optimizedFile = await compressImageWithoutResizing(file);
        if (documentInput.files?.[0] !== file) return;
        compressionProcessedFiles.add(file);
        if (optimizedFile !== file) {
            const transfer = new DataTransfer();
            transfer.items.add(optimizedFile);
            documentInput.files = transfer.files;
            compressionProcessedFiles.add(optimizedFile);
            const reduction = Math.round((1 - optimizedFile.size / file.size) * 100);
            compressionNotice = isPng
                ? `Ukuran dikurangi ${reduction}% dengan kompresi PNG lossless; resolusi asli dipertahankan.`
                : `Ukuran dikurangi ${reduction}% pada kualitas JPEG 92%; resolusi asli dipertahankan.`;
            documentInput.dispatchEvent(new Event('change', { bubbles: true }));
            return;
        }

        compressionNotice = 'Kompresi dicoba; file asli dipertahankan karena hasil tidak lebih kecil.';
        renderSelectedDocument();
        validate();
    });

    addButton.addEventListener('click', () => {
        if (addButton.disabled) return;
        const row = list.querySelector('[data-date-row]').cloneNode(true);
        const dateSource = row.querySelector('input[name="dates[]"]') || row.querySelector('input[type="date"]');
        if (!dateSource) return;
        dateSource.value = '';
        dateSource.classList.remove('is-invalid');
        dateSource.removeAttribute('aria-invalid');
        const visibleDate = row.querySelector('.workspace-localized-date-input');
        if (visibleDate) {
            visibleDate.value = '';
            visibleDate.classList.remove('is-invalid');
            visibleDate.removeAttribute('aria-invalid');
        }
        list.append(row);
        window.workspaceInitializeDateInputs?.(row);
        refresh();
    });
    list.addEventListener('click', (event) => {
        if (event.target.matches('[data-remove-leave-date]') && list.children.length > 1) {
            event.target.closest('[data-date-row]').remove();
            refresh();
        }
    });
    typeInputs.forEach((input) => input.addEventListener('change', () => {
        refresh();
        validate();
    }));
    form.addEventListener('input', (event) => {
        if (event.target.matches('input[type="date"]')) syncHolidayWorkdayConfirmation();
        if (event.target.matches('input[type="date"], [name="reason"], [data-supporting-document]')) validate();
    });
    form.addEventListener('change', (event) => {
        if (event.target.matches('[name="dates[]"], [name="holiday_workday_exception"]')) validate();
    });
    form.addEventListener('submit', (event) => {
        const firstInvalid = validate();
        if (firstInvalid) {
            event.preventDefault();
            const focusTarget = firstInvalid === documentInput ? chooseFileButton : firstInvalid;
            focusTarget.focus({ preventScroll: true });
            focusTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
    refresh();
});
</script>
@if($isDraft || $isRevision)
<script>
document.addEventListener('DOMContentLoaded', () => {
    const existingType = @json($leaveRequest->type);
    const existingReason = @json($leaveRequest->reason);
    const type = document.querySelector(`[data-leave-type][value="${existingType}"]`);
    const reason = document.querySelector('[name="reason"]');
    if (type) type.checked = true;
    if (reason && !reason.value) reason.value = existingReason || '';
});
</script>
@endif
@endsection

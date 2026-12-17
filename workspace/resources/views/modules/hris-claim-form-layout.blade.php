@extends('layouts.app', ['title' => $isDraft ? 'Edit draft reimbursement' : 'Ajukan reimbursement'])
@section('content')
@php
    $isRevision = $isRevision ?? false;
    $claimItems = old('items', count($draftItems ?? []) > 0 ? $draftItems : [['receipt_date'=>'','activity_date'=>'','category'=>'','description'=>'','currency'=>'IDR','amount'=>'','attachment_reference'=>'','attachments'=>[]]]);
    foreach ($claimItems as &$claimItem) {
        $claimItem['attachments'] = array_values(array_filter((array) ($claimItem['attachments'] ?? []), fn ($proof): bool => is_array($proof) && filled($proof['id'] ?? null)));
    }
    unset($claimItem);
    if ($isDraft) {
        foreach ($claimItems as $itemIndex => &$claimItem) {
            $savedDraftItem = collect($draftItems)->firstWhere('id', $claimItem['id'] ?? null) ?? ($draftItems[$itemIndex] ?? []);
            $claimItem['attachment_object_key'] ??= $savedDraftItem['attachment_object_key'] ?? null;
            $storedAttachments = $savedDraftItem['attachments'] ?? [];
            $submittedAttachments = array_values(array_filter((array) ($claimItem['attachments'] ?? []), 'is_array'));
            $submittedAttachmentIds = collect($submittedAttachments)->pluck('id')->filter()->map(fn ($id): string => (string) $id)->all();
            $storedAttachmentIds = collect($storedAttachments)->pluck('id')->filter()->map(fn ($id): string => (string) $id)->all();
            $hasStoredSelection = array_intersect($submittedAttachmentIds, $storedAttachmentIds) !== [];
            if (! filter_var($claimItem['remove_attachment'] ?? false, FILTER_VALIDATE_BOOLEAN) && ! $hasStoredSelection) {
                $pendingAttachments = array_values(array_filter($submittedAttachments, fn ($proof): bool => filled($proof['token'] ?? null)));
                $claimItem['attachments'] = array_merge($storedAttachments, $pendingAttachments);
            }
        }
        unset($claimItem);
    }
    $expenseScope = old('expense_scope', $claimData['expense_scope'] ?? 'internal');
    $referenceType = old('work_reference_type', $claimData['work_reference_type'] ?? 'none');
    $hasFinanceApprover = $financeApprovers->isNotEmpty();
    $hasFinalApprover = $finalApprovers->isNotEmpty();
@endphp
<div class="mb-4"><div class="text-uppercase text-secondary small fw-semibold mb-2">Reimbursement</div><h1 class="h3 mb-1">{{ $isRevision ? 'Revisi pengajuan reimbursement' : ($isDraft ? 'Edit draft reimbursement' : 'Ajukan reimbursement') }}</h1><p class="text-secondary mb-0">{{ $isRevision ? 'Perbaiki data sesuai catatan approver, lalu kirim kembali untuk pemeriksaan.' : 'Lengkapi data pengajuan. Total biaya dihitung otomatis oleh sistem.' }}</p></div>
@if($isRevision)<div class="alert alert-warning workspace-alert mb-3"><strong>Revisi {{ $claim->revision_type === 'administrative' ? 'administrasi' : 'substansi' }} diminta oleh {{ ['manager' => 'Atasan', 'finance' => 'Finance', 'final' => 'Approver final'][$claim->revision_requested_role] ?? 'Atasan' }}.</strong><div class="mt-1">{{ $claim->revision_reason }}</div></div>@endif
@if(session('status'))<div class="alert alert-success workspace-alert mb-3" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-danger workspace-alert mb-3"><strong>Periksa kembali data pengajuan:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="alert alert-danger workspace-alert mb-3 d-none" role="alert" data-claim-ajax-errors></div>
<form method="POST" action="{{ $claimAction }}" class="card card-body workspace-leave-form workspace-leave-form-columns" id="claim-form" data-client-validation="hris-claim" data-workspace-ajax-mutation data-attachment-upload-url="{{ $isDraft ? route('workspace.hris.claims.attachments.update', $claim) : route('workspace.hris.claims.attachments.store') }}" data-confirm="{{ $isRevision ? 'Kirim kembali revisi reimbursement untuk diproses sesuai jenis revisi.' : 'Kirim pengajuan reimbursement untuk diproses atasan? Setelah dikirim, draft tidak dapat dihapus lagi.' }}" data-confirm-value="submit" data-confirm-action="{{ $isRevision ? 'Kirim revisi' : 'Kirim pengajuan' }}" novalidate>
@csrf @if($isDraft) @method('PUT') @endif
<input type="hidden" name="employee_id" value="{{ $employee->id }}">
<div class="workspace-leave-column">
<section class="workspace-form-section mb-4"><h2 class="h6 mb-3">Informasi pengajuan</h2><div class="workspace-claim-type-info"><span class="workspace-claim-type-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M7 3.75h8l3 3v13.5l-2-1.5-2 1.5-2-1.5-2 1.5-2-1.5-2 1.5V5.75A2 2 0 0 1 7 3.75Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M9 9h5M9 12.5h6M9 16h3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><span><strong>Reimbursement</strong><small>Penggantian biaya yang sudah dikeluarkan.</small></span><span class="badge rounded-pill text-bg-primary-subtle text-primary-emphasis">Pengajuan biaya</span></div><input type="hidden" name="type" value="reimbursement"><div class="workspace-floating-field"><input id="claim-request-number" class="form-control" value="{{ $requestNumber }}" readonly><label for="claim-request-number" class="form-label">Nomor pengajuan</label></div><div class="form-text mt-2">Nomor menggunakan master penomoran perusahaan dan dikunci saat pengajuan dikirim.</div></section>
<section class="workspace-leave-section"><div class="workspace-leave-section-heading"><div><h2>Rincian biaya <span class="text-danger">*</span></h2><p>Satu pengajuan dapat memiliki beberapa nota.</p></div><button type="button" class="btn btn-outline-primary btn-sm claim-add-item-button" id="add-claim-item"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tambah rincian</button></div><div id="claim-items">
@foreach($claimItems as $index => $item)
<div class="border rounded-3 p-3 mb-3 claim-item" data-collapsed="{{ $loop->first ? 'false' : 'true' }}" data-has-existing-attachment="{{ filled($item['attachment_object_key'] ?? null) || !empty($item['attachments'] ?? []) ? 'true' : 'false' }}">
    <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item['id'] ?? '' }}">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 claim-item-heading"><span class="badge rounded-pill bg-primary-subtle text-primary" data-claim-item-title>Rincian {{ $loop->iteration }}</span><div class="d-flex align-items-center gap-2"><button type="button" class="btn btn-sm claim-item-toggle" data-claim-item-toggle aria-expanded="{{ $loop->first ? 'true' : 'false' }}"><svg class="claim-item-toggle-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg><span data-claim-toggle-label>{{ $loop->first ? 'Sembunyikan' : 'Tampilkan' }} rincian {{ $loop->iteration }}</span></button><button type="button" class="btn btn-sm claim-item-remove remove-claim-item"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg><span>Hapus</span></button></div></div>
    <div class="small text-secondary mb-3" data-claim-item-summary hidden></div>
    <div data-claim-item-body @if(!$loop->first) hidden @endif>
    <div class="row g-3">
        <div class="col-md-6"><div class="workspace-floating-field"><input type="date" name="items[{{ $index }}][receipt_date]" value="{{ $item['receipt_date'] ?? '' }}" class="form-control" required><label class="form-label">Tanggal nota <span class="text-danger">*</span></label></div></div>
        <div class="col-md-6"><div class="workspace-floating-field"><input type="date" name="items[{{ $index }}][activity_date]" value="{{ $item['activity_date'] ?? '' }}" class="form-control"><label class="form-label">Tanggal kegiatan</label></div></div>
        <div class="col-md-6"><div class="workspace-floating-field"><select name="items[{{ $index }}][expense_category_id]" class="form-select" required><option value="">Pilih kategori biaya</option>@foreach($expenseCategories as $category)<option value="{{ $category->id }}" @selected((string) old("items.{$index}.expense_category_id", $item['expense_category_id'] ?? '') === (string) $category->id)>{{ $category->name }}@unless($category->is_active && ! $category->archived_at) (Diarsipkan)@endunless</option>@endforeach</select><label class="form-label">Kategori biaya <span class="text-danger">*</span></label></div></div>
        <div class="col-md-6"><div class="workspace-floating-field"><select name="items[{{ $index }}][currency]" class="form-select"><option value="IDR" selected>IDR</option></select><label class="form-label">Mata uang</label></div></div>
        <div class="col-md-6"><div class="workspace-floating-field"><input type="text" inputmode="decimal" autocomplete="off" data-amount-input name="items[{{ $index }}][amount]" value="{{ old("items.{$index}.amount", $item['amount'] ?? '') }}" class="form-control" placeholder="0,00" required><label class="form-label">Nominal <span class="text-danger">*</span></label></div></div>
        <div class="col-md-6"><div class="workspace-floating-field"><input name="items[{{ $index }}][attachment_reference]" value="{{ old("items.{$index}.attachment_reference", $item['attachment_reference'] ?? '') }}" class="form-control" placeholder="Contoh: INV-2026-00123"><label class="form-label">Referensi nota <span class="text-secondary">(Opsional)</span></label></div></div>
        <div class="col-12"><div class="workspace-floating-field"><textarea name="items[{{ $index }}][description]" class="form-control workspace-claim-compact-textarea" rows="2" required>{{ old("items.{$index}.description", $item['description'] ?? '') }}</textarea><label class="form-label">Deskripsi <span class="text-danger">*</span></label></div></div>
        <div class="col-12"><div class="claim-attachment-field"><div class="small fw-semibold mb-2">Bukti nota <span class="text-danger">*</span></div><input type="hidden" name="items[{{ $index }}][attachment_token]" value="{{ old("items.{$index}.attachment_token", '') }}" data-claim-attachment-token><input type="hidden" name="items[{{ $index }}][remove_attachment]" value="0" data-claim-remove-marker>@foreach(($item['attachments'] ?? []) as $proofIndex => $proof)<input type="hidden" name="items[{{ $index }}][attachments][{{ $proofIndex }}][id]" value="{{ $proof['id'] ?? '' }}" data-claim-existing-attachment>@endforeach<input type="file" class="claim-native-file-input" aria-label="Pilih file lampiran" tabindex="-1" accept=".pdf,application/pdf,image/*" data-claim-attachment-input><div class="d-flex flex-wrap gap-2"><button type="button" class="btn btn-sm claim-item-file-button" data-choose-claim-file><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v5h14v-5"/></svg>Pilih file</button><button type="button" class="btn btn-sm claim-item-file-button" data-capture-claim-photo><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h3l1.5-2h7L17 8h3v11H4z"/><circle cx="12" cy="13" r="3.2"/></svg>Ambil foto</button><label class="btn btn-sm claim-item-file-button mb-0"><input type="file" class="claim-native-file-input" aria-label="Pilih lampiran tambahan" tabindex="-1" accept=".pdf,application/pdf,image/*" multiple data-claim-extra-input>Tambah bukti (hingga 2 file)</label></div><div class="claim-attachment-preview mt-2" data-claim-attachment-preview @if(blank($item['attachment_object_key'] ?? null)) hidden @endif @if($isDraft && filled($item['attachment_object_key'] ?? null) && data_get($draftItems ?? [], $index.'.id')) data-existing-preview-url="{{ route('workspace.hris.claims.expense-items.attachment', ['claim' => $claim, 'item' => data_get($draftItems, $index.'.id'), 'preview' => 1]) }}" @endif></div><div class="form-text" data-claim-attachment-name>{{ old("items.{$index}.attachment_token") ? 'Bukti nota siap diunggah.' : (filled($item['attachment_object_key'] ?? null) ? 'Bukti sudah terlampir.' : 'Bukti nota wajib · PDF atau gambar, maksimal 5 MB.') }} Maksimal 3 file per rincian, maksimal 5 MB per file.</div><div class="small mt-2" data-claim-existing-list>@foreach(($item['attachments'] ?? []) as $proof)<span class="badge rounded-pill text-bg-light me-1 mb-1" data-existing-proof-row><a class="text-decoration-none" target="_blank" rel="noopener" href="{{ route('workspace.hris.claims.expense-items.attachments.show', ['claim' => $claim, 'item' => $item['id'] ?? $item['id'] ?? data_get($draftItems ?? [], $index.'.id'), 'attachment' => $proof['id'], 'preview' => 1]) }}">{{ \Illuminate\Support\Str::limit($proof['original_name'] ?: 'Bukti nota tersimpan', 24) }}</a> <button type="button" class="btn-close ms-1" data-remove-existing-proof="{{ $proof['id'] }}" aria-label="Hapus bukti"></button></span>@endforeach</div><div class="small mt-2" data-claim-extra-list></div></div></div>
    </div>
    </div>
</div>
@endforeach
</div><div class="border-top pt-3 d-flex justify-content-between"><span class="fw-semibold">Total pengajuan</span><strong id="claim-total">IDR 0,00</strong></div></section>
</div>
<div class="workspace-leave-column">
<section class="workspace-leave-section workspace-claim-scope-section"><div class="workspace-leave-section-heading"><div><h2>Keperluan <span class="text-danger">*</span></h2><p>Pilih konteks penggunaan biaya.</p></div></div><div class="workspace-claim-scope-grid"><label class="workspace-claim-scope-card is-internal"><input type="radio" name="expense_scope" value="internal" @checked($expenseScope === 'internal')><span class="workspace-claim-scope-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M3.5 10.5 12 4l8.5 6.5v9a.5.5 0 0 1-.5.5h-16a.5.5 0 0 1-.5-.5v-9Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M9 20v-6h6v6M7.5 10h.01M16.5 10h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><span class="workspace-claim-scope-copy"><strong>Operasional internal</strong><small>Biaya untuk kegiatan dan kebutuhan internal perusahaan.</small></span><span class="workspace-claim-scope-check" aria-hidden="true">✓</span></label><label class="workspace-claim-scope-card is-external"><input type="radio" name="expense_scope" value="external_project" @checked($expenseScope === 'external_project')><span class="workspace-claim-scope-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M3.5 20V6.5A1.5 1.5 0 0 1 5 5h5l2 2h7A1.5 1.5 0 0 1 20.5 8.5V20" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M3.5 11h17M8 15h3M8 18h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><span class="workspace-claim-scope-copy"><strong>Project atau client</strong><small>Biaya terkait project atau opportunity tertentu.</small></span><span class="workspace-claim-scope-check" aria-hidden="true">✓</span></label></div><div id="claim-reference-field" class="mt-3" @if($expenseScope !== 'external_project') hidden @endif><label class="form-label fw-semibold">Referensi pekerjaan</label><div class="d-flex flex-wrap gap-3 mb-3"><label><input type="radio" name="work_reference_type" value="project" @checked($referenceType === 'project')> Project</label><label><input type="radio" name="work_reference_type" value="opportunity" @checked($referenceType === 'opportunity')> Opportunity</label><label><input type="radio" name="work_reference_type" value="none" @checked($referenceType === 'none')> Tanpa referensi</label></div><div id="claim-project-field" @if($referenceType !== 'project' || $expenseScope !== 'external_project') hidden @endif><select name="project_id" class="form-select"><option value="">Pilih project</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected((string) old('project_id', $claimData['project_id'] ?? '') === (string) $project->id)>{{ $project->name }}</option>@endforeach</select><div class="form-text">Project lintas perusahaan tersedia untuk pengajuan reimbursement.</div></div><div id="claim-opportunity-field" @if($referenceType !== 'opportunity' || $expenseScope !== 'external_project') hidden @endif><select name="opportunity_id" class="form-select"><option value="">Pilih opportunity</option>@foreach($opportunities as $opportunity)<option value="{{ $opportunity->id }}" @selected((string) old('opportunity_id', $claimData['opportunity_id'] ?? '') === (string) $opportunity->id)>{{ $opportunity->name }}</option>@endforeach</select><div class="form-text">Opportunity lintas perusahaan tersedia untuk pengajuan reimbursement.</div></div></div></section>
<section id="claim-po-number-field" class="workspace-leave-section" @if($expenseScope !== 'external_project') hidden @endif><div class="workspace-floating-field"><input name="po_number" value="{{ old('po_number', $claimData['po_number'] ?? '') }}" class="form-control" maxlength="100"><label class="form-label">Nomor PO</label></div></section>
<section class="workspace-leave-section"><div class="workspace-leave-section-heading"><h2>Tujuan atau keterangan</h2></div><div class="workspace-floating-field"><textarea name="purpose" class="form-control workspace-claim-compact-textarea" rows="2" maxlength="2000">{{ old('purpose', $claimData['purpose'] ?? '') }}</textarea><label class="form-label">Keterangan umum</label></div></section>
<div class="accordion workspace-claim-info-accordion" id="claim-information-accordion">
    <div class="accordion-item border rounded-3 overflow-hidden">
        <h2 class="accordion-header" id="claim-information-heading"><button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#claim-information-content" aria-expanded="false" aria-controls="claim-information-content"><span class="workspace-claim-info-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="9" cy="8" r="3" stroke="currentColor" stroke-width="1.7"/><path d="M3.5 19v-1.2A4.8 4.8 0 0 1 8.3 13h1.4a4.8 4.8 0 0 1 4.8 4.8V19M16 5.5a3 3 0 0 1 0 5.8M16.5 13.2a4.5 4.5 0 0 1 4 4.5V19" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Informasi karyawan dan alur persetujuan</span></button></h2>
        <div id="claim-information-content" class="accordion-collapse collapse" aria-labelledby="claim-information-heading" data-bs-parent="#claim-information-accordion">
            <div class="accordion-body p-3">
                <section class="workspace-leave-section workspace-leave-employee-section"><div class="workspace-leave-section-heading"><h2>Informasi karyawan</h2></div><div class="workspace-employee-summary"><div><span>Nama</span><strong>{{ $employee->full_name }}</strong></div><div><span>NIP</span><strong>{{ $employee->employee_number }}</strong></div><div><span>Jabatan</span><strong>{{ $employee->job_title ?? 'Belum diatur' }}</strong></div><div><span>Perusahaan</span><strong>{{ $employee->company?->name ?? '-' }}</strong></div></div></section>
                <section class="workspace-leave-section workspace-leave-manager-section"><div class="workspace-leave-section-heading"><h2>Informasi atasan</h2></div><div class="workspace-approval-panel">@if($employee->manager)<strong>{{ $employee->manager->full_name }}</strong><span>{{ $employee->manager->job_title ?? 'Atasan langsung' }} · {{ $employee->manager->employee_number }}</span>@else<span class="text-danger">Atasan langsung belum dikonfigurasi.</span>@endif</div></section>
                <section class="workspace-leave-section"><div class="workspace-leave-section-heading"><h2>Informasi Finance</h2></div><div class="workspace-approval-panel {{ $hasFinanceApprover ? '' : 'is-missing' }}">@forelse($financeApprovers as $approver)<div class="workspace-approval-person"><span class="workspace-approval-avatar">{{ \App\Support\NameFormatter::initials($approver->user?->name, 2, '?') }}</span><span><strong>{{ \App\Support\NameFormatter::normalize($approver->user?->name) }}</strong><small>{{ $approver->user?->email }}</small></span></div>@empty<span class="text-danger">Approver Finance belum dikonfigurasi.</span>@endforelse</div></section>
                <section class="workspace-leave-section"><div class="workspace-leave-section-heading"><h2>Informasi approver final</h2></div><div class="workspace-approval-panel {{ $hasFinalApprover ? '' : 'is-missing' }}">@forelse($finalApprovers as $approver)<div class="workspace-approval-person"><span class="workspace-approval-avatar">{{ \App\Support\NameFormatter::initials($approver->user?->name, 2, '?') }}</span><span><strong>{{ \App\Support\NameFormatter::normalize($approver->user?->name) }}</strong><small>{{ $approver->user?->email }}</small></span></div>@empty<span class="text-secondary">Tidak diperlukan atau belum dikonfigurasi sesuai threshold.</span>@endforelse</div></section>
            </div>
        </div>
    </div>
</div>
<aside class="claim-finance-reminder" role="note" aria-label="Pengingat bukti reimbursement"><span class="claim-finance-reminder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 3.5 2.8 20h18.4L12 3.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M12 9v5m0 2.5h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><span><strong>Penting</strong><span>Bukti reimbursement, seperti nota, kuitansi, struk, dan bukti lainnya, harap disimpan dan diserahkan kepada Finance pada akhir bulan pengajuan.</span></span></aside>
</div>
<div class="card-footer workspace-submit-actions"><a href="{{ route('workspace.hris.claims') }}" class="btn btn-sm workspace-submit-action workspace-submit-action--cancel"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"/></svg><span>Batal</span></a><button class="btn btn-sm workspace-submit-action workspace-submit-action--draft" type="submit" name="action" value="draft"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h12l3 3v13H4V5a1 1 0 0 1 1-1Z"/><path d="M8 4v6h8V4M8 20v-6h8v6"/></svg><span>{{ $isRevision ? 'Simpan perubahan' : 'Simpan draft' }}</span></button><button class="btn btn-sm workspace-submit-action workspace-submit-action--primary" type="submit" name="action" value="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 3 10 14"/><path d="m21 3-7 18-4-7-7-4 18-7Z"/></svg><span>{{ $isRevision ? 'Kirim revisi' : 'Kirim pengajuan' }}</span></button></div>
</form>
<div class="modal fade" id="claim-camera-modal" tabindex="-1" aria-labelledby="claim-camera-title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-6" id="claim-camera-title">Ambil foto lampiran</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body"><video class="claim-camera-video w-100 rounded-3" data-claim-camera-video autoplay playsinline></video><div class="alert alert-warning mt-3 mb-0" data-claim-camera-error hidden></div></div><div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-primary btn-sm" data-take-claim-photo disabled>Ambil foto</button></div></div></div></div>
<div class="modal fade" id="claim-attachment-preview-modal" tabindex="-1" aria-labelledby="claim-attachment-preview-title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-xl claim-verification-modal"><div class="modal-content">@include('modules.partials.workspace-modal-header', ['title' => 'Preview Bukti Nota', 'titleId' => 'claim-attachment-preview-title', 'number' => $requestNumber, 'icon' => 'document', 'titleClass' => 'h6'])<div class="modal-body"><div class="claim-verification-grid"><section class="claim-verification-details"><h3 class="h6 mb-3">Rincian biaya</h3><dl class="claim-verification-list" data-claim-preview-details></dl></section><section class="claim-verification-document"><h3 class="h6 mb-3">Dokumen bukti</h3><div class="claim-image-viewer" data-claim-image-viewer><div class="claim-image-zoom-toolbar" data-claim-image-zoom-toolbar hidden><button type="button" class="btn btn-sm btn-outline-secondary" data-claim-zoom-out aria-label="Perkecil gambar">−</button><span data-claim-zoom-level aria-live="polite">100%</span><button type="button" class="btn btn-sm btn-outline-secondary" data-claim-zoom-in aria-label="Perbesar gambar">+</button><button type="button" class="btn btn-sm btn-outline-secondary" data-claim-zoom-reset>Sesuaikan</button></div><iframe class="claim-attachment-preview-frame" data-claim-preview-frame title="Preview Bukti Nota" referrerpolicy="no-referrer"></iframe></div></section></div></div></div></div></div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('claim-form');
    const referenceDetails = @json($referenceDetails);
    const columns = form.querySelectorAll('.workspace-leave-column');
    const leftColumn = columns[0];
    const rightColumn = columns[1];
    const expenseDetails = leftColumn?.querySelector('#claim-items')?.closest('section');
    const expenseScope = rightColumn?.querySelector('.workspace-claim-scope-section');
    const poNumber = rightColumn?.querySelector('#claim-po-number-field');
    const purpose = rightColumn?.querySelector('[name="purpose"]')?.closest('section');
    const approvalInfo = rightColumn?.querySelector('.workspace-claim-info-accordion');
    if (leftColumn && rightColumn && expenseDetails && expenseScope && purpose && approvalInfo) {
        leftColumn.append(expenseScope);
        if (poNumber) leftColumn.append(poNumber);
        leftColumn.append(approvalInfo);
        rightColumn.append(purpose, expenseDetails);
    }
    const syncReference = () => {
        const external = form.querySelector('[name="expense_scope"]:checked')?.value === 'external_project';
        const reference = form.querySelector('[name="work_reference_type"]:checked')?.value || 'none';
        const referenceField = document.getElementById('claim-reference-field');
        const poNumberField = document.getElementById('claim-po-number-field');
        const poNumber = poNumberField.querySelector('[name="po_number"]');
        poNumberField.hidden = !external;
        poNumber.disabled = !external;
        const projectField = document.getElementById('claim-project-field');
        const opportunityField = document.getElementById('claim-opportunity-field');
        referenceField.hidden = !external;
        projectField.hidden = !external || reference !== 'project';
        opportunityField.hidden = !external || reference !== 'opportunity';
        projectField.querySelector('select').disabled = !external || reference !== 'project';
        opportunityField.querySelector('select').disabled = !external || reference !== 'opportunity';
    };
    form.querySelectorAll('[name="expense_scope"], [name="work_reference_type"]').forEach((input) => input.addEventListener('change', syncReference));
    syncReference();
    const list=document.getElementById('claim-items'), add=document.getElementById('add-claim-item'), total=document.getElementById('claim-total');
    if(!list||!add||!total)return;
    let nextIndex=Math.max(-1,...[...list.querySelectorAll('.claim-item [name^="items["]')].map(field=>Number(field.name.match(/^items\[(\d+)\]/)?.[1] ?? -1)))+1;
    const parseAmount = (value) => {
        const raw = String(value || '');
        const normalized = raw.includes(',') ? raw.replace(/\./g, '').replace(',', '.') : (/^\d+\.\d{1,2}$/.test(raw) ? raw : raw.replace(/\./g, ''));
        const amount = Number(normalized);
        return Number.isFinite(amount) ? amount : 0;
    };
    const formatAmount = (value) => value === '' ? '' : parseAmount(value).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const formatDate = (value) => {
        if (!value) return 'Tanggal belum diisi';
        const [year, month, day] = value.split('-').map(Number);
        return new Date(year, month - 1, day).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
    };
    const refresh=()=>{
        let amount=0;
        list.querySelectorAll('[data-amount-input]').forEach(input=>amount+=parseAmount(input.value));
        total.textContent=`IDR ${amount.toLocaleString('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2})}`;
        list.querySelectorAll('.claim-item').forEach((row,index)=>{
            row.querySelector('[data-claim-item-title]').textContent=`Rincian ${index+1}`;
            const toggle=row.querySelector('[data-claim-item-toggle]');
            const collapsed=row.dataset.collapsed==='true';
            row.dataset.collapsed=collapsed?'true':'false';
            row.querySelector('[data-claim-item-body]').hidden=collapsed;
            row.querySelector('[data-claim-item-summary]').hidden=!collapsed;
            toggle.setAttribute('aria-expanded',String(!collapsed));
            toggle.querySelector('[data-claim-toggle-label]').textContent=`${collapsed?'Tampilkan':'Sembunyikan'} rincian ${index+1}`;
            if(collapsed){
                const category=row.querySelector('[name$="[expense_category_id]"]');
                const categoryLabel=category?.selectedOptions?.[0]?.textContent?.trim() || 'Kategori belum dipilih';
                const amountInput=row.querySelector('[data-amount-input]');
                const amountLabel=amountInput?.value ? `IDR ${formatAmount(amountInput.value)}` : 'Nominal belum diisi';
                const attachment=row.querySelector('[data-claim-attachment-input]')?.files?.[0] || row.querySelector('[data-claim-attachment-token]')?.value || row.dataset.hasExistingAttachment==='true';
                const receiptDate=formatDate(row.querySelector('[name$="[receipt_date]"]')?.value);
                row.querySelector('[data-claim-item-summary]').textContent=`${receiptDate} · ${categoryLabel} · ${amountLabel} · ${attachment?'Bukti terlampir':'Bukti belum dilampirkan'}`;
            }
        });
    };
    list.querySelectorAll('[data-amount-input]').forEach(input=>{input.value=formatAmount(input.value);input.addEventListener('focus',()=>{input.value=input.value.replace(/\./g,'')});input.addEventListener('input',()=>{let value=input.value.replace(/[^0-9,]/g,'');const comma=value.indexOf(',');if(comma!==-1)value=value.slice(0,comma+1)+value.slice(comma+1).replace(/,/g,'').slice(0,2);input.value=value;refresh()});input.addEventListener('blur',()=>{input.value=formatAmount(input.value);refresh()})});
    list.addEventListener('input',refresh);
    list.addEventListener('change',refresh);
    add.addEventListener('click',()=>{const row=list.querySelector('.claim-item').cloneNode(true);row.dataset.collapsed='false';row.dataset.hasExistingAttachment='false';row.querySelectorAll('input,textarea').forEach(field=>{field.value='';field.name=field.name.replace(/items\[\d+\]/,`items[${nextIndex}]`)});row.querySelectorAll('select').forEach(field=>{field.value=field.name.includes('[currency]')?'IDR':'';field.name=field.name.replace(/items\[\d+\]/,`items[${nextIndex}]`)});row.querySelector('[data-claim-item-body]').hidden=false;row.querySelector('[data-claim-item-summary]').hidden=true;const preview=row.querySelector('[data-claim-attachment-preview]');preview.replaceChildren();preview.hidden=true;delete preview.dataset.filePreviewUrl;delete preview.dataset.existingPreviewUrl;row.querySelector('[data-claim-remove-marker]').value='0';row.querySelector('[data-claim-attachment-name]').textContent='Bukti nota wajib · PDF atau gambar, maksimal 5 MB.';list.append(row);const amountInput=row.querySelector('[data-amount-input]');amountInput.addEventListener('focus',()=>{amountInput.value=amountInput.value.replace(/\./g,'')});amountInput.addEventListener('input',()=>{let value=amountInput.value.replace(/[^0-9,]/g,'');const comma=value.indexOf(',');if(comma!==-1)value=value.slice(0,comma+1)+value.slice(comma+1).replace(/,/g,'').slice(0,2);amountInput.value=value;refresh()});amountInput.addEventListener('blur',()=>{amountInput.value=formatAmount(amountInput.value);refresh()});nextIndex+=1;refresh()});
    list.addEventListener('click',event=>{const toggle=event.target.closest('[data-claim-item-toggle]');if(toggle){const row=toggle.closest('.claim-item');row.dataset.collapsed=row.dataset.collapsed==='true'?'false':'true';refresh();return}if(event.target.closest('.remove-claim-item')&&list.children.length>1){const row=event.target.closest('.claim-item');const preview=row.querySelector('[data-claim-attachment-preview]');if(preview.dataset.filePreviewUrl?.startsWith('blob:'))URL.revokeObjectURL(preview.dataset.filePreviewUrl);preview.querySelectorAll('[data-preview-object-url]').forEach(image=>URL.revokeObjectURL(image.dataset.previewObjectUrl));row.remove();refresh()}});
    const cameraModal = document.getElementById('claim-camera-modal');
    const attachmentPreviewModal = document.getElementById('claim-attachment-preview-modal');
    const attachmentPreviewFrame = attachmentPreviewModal?.querySelector('[data-claim-preview-frame]');
    const attachmentPreviewPdfHost = attachmentPreviewModal?.querySelector('[data-claim-preview-pdf-host]') || document.createElement('div');
    if (attachmentPreviewModal && !attachmentPreviewPdfHost.isConnected) { attachmentPreviewPdfHost.dataset.claimPreviewPdfHost = ''; attachmentPreviewPdfHost.hidden = true; attachmentPreviewFrame?.after(attachmentPreviewPdfHost); }
    const attachmentPreviewDetails = attachmentPreviewModal?.querySelector('[data-claim-preview-details]');
    const cameraVideo = cameraModal?.querySelector('[data-claim-camera-video]');
    const cameraError = cameraModal?.querySelector('[data-claim-camera-error]');
    let activeCameraInput = null;
    let cameraStream = null;
    const stopCamera = () => { cameraStream?.getTracks().forEach((track) => track.stop()); cameraStream = null; if (cameraVideo) cameraVideo.srcObject = null; };
    const formatFileSize = (bytes) => bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    const displayAttachmentName = (name) => String(name || 'Lampiran bukti').replace(/^bukti-nota(?=$|[-_.])/i, 'lampiran');
    const compressClaimImage = async (file) => {
        if (!file?.type?.startsWith('image/')) return file;
        if (typeof createImageBitmap !== 'function') return file;

        let bitmap;
        try { bitmap = await createImageBitmap(file); } catch { return file; }
        try {
        let maxDimension = 2400;
        let quality = 0.84;
        let bestBlob = null;
        for (let attempt = 0; attempt < 20; attempt++) {
            const ratio = Math.min(1, maxDimension / Math.max(bitmap.width, bitmap.height));
            const width = Math.max(1, Math.round(bitmap.width * ratio));
            const height = Math.max(1, Math.round(bitmap.height * ratio));
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const context = canvas.getContext('2d', { alpha: false });
            if (!context) return file;
            context.fillStyle = '#fff';
            context.fillRect(0, 0, width, height);
            context.drawImage(bitmap, 0, 0, width, height);
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
            if (!blob) break;
            if (!bestBlob || blob.size < bestBlob.size) bestBlob = blob;
            if (blob.size <= 1.5 * 1024 * 1024) { bestBlob = blob; break; }

            if (quality > 0.68) {
                quality = Math.max(0.68, Math.round((quality - 0.08) * 100) / 100);
            } else if (maxDimension > 1600) {
                maxDimension = Math.max(1600, Math.round(maxDimension * 0.85));
                quality = 0.78;
            } else break;
        }
        if (!bestBlob || bestBlob.size >= file.size) return file;

        const baseName = (file.name.replace(/\.[^.]+$/, '') || 'lampiran').replace(/^bukti-nota(?=$|[-_.])/i, 'lampiran');
        return new File([bestBlob], `${baseName}.jpg`, { type: 'image/jpeg', lastModified: file.lastModified });
        } finally {
            bitmap.close?.();
        }
    };
    const pdfThumbnailCache = new WeakMap();
    const getPdfThumbnail = (file) => {
        if (!pdfThumbnailCache.has(file)) pdfThumbnailCache.set(file, window.workspaceRenderPdfThumbnail(file));
        return pdfThumbnailCache.get(file);
    };
    const isPdfFile = (file) => file?.type === 'application/pdf' || /\.pdf$/i.test(file?.name || '');
    const appendPdfThumbnail = async (formData, file) => {
        if (!isPdfFile(file)) return null;
        const dataUrl = await getPdfThumbnail(file);
        const thumbnail = await (await fetch(dataUrl)).blob();
        formData.append('thumbnail', thumbnail, 'lampiran-thumbnail.jpg');
        return dataUrl;
    };
    window.workspaceGetClaimPdfThumbnail = getPdfThumbnail;
    window.workspaceAppendClaimPdfThumbnail = appendPdfThumbnail;
    const renderAttachment = (row, file = null) => {
        const preview = row.querySelector('[data-claim-attachment-preview]');
        const label = row.querySelector('[data-claim-attachment-name]');
        if (preview.dataset.filePreviewUrl?.startsWith('blob:')) URL.revokeObjectURL(preview.dataset.filePreviewUrl);
        delete preview.dataset.filePreviewUrl;
        preview.querySelectorAll('[data-preview-object-url]').forEach((image) => URL.revokeObjectURL(image.dataset.previewObjectUrl));
        preview.replaceChildren();
        preview.hidden = !file && row.dataset.hasExistingAttachment !== 'true';
        if (preview.hidden) { label.textContent = 'Bukti nota wajib · PDF atau gambar, maksimal 5 MB.'; return; }
        if (file) preview.dataset.filePreviewUrl = URL.createObjectURL(file);
        else if (preview.dataset.existingPreviewUrl) preview.dataset.filePreviewUrl = preview.dataset.existingPreviewUrl;
        preview.dataset.fileName = file?.name || 'Lampiran bukti';
        const addImage = (src, objectUrl = false, pdf = false) => { const image = document.createElement('img'); image.className = `claim-attachment-thumbnail${pdf ? ' is-pdf-thumbnail' : ''}`; image.alt = 'Pratinjau bukti nota'; image.src = src; if (objectUrl) image.dataset.previewObjectUrl = src; preview.insertBefore(image, preview.firstChild); };
        if (file?.type?.startsWith('image/')) addImage(preview.dataset.filePreviewUrl);
        else if (isPdfFile(file)) getPdfThumbnail(file).then((thumbnail) => { if (preview.isConnected && preview.dataset.fileName === file.name) addImage(thumbnail, false, true); }).catch(() => {});
        else if (!file && preview.dataset.existingPreviewUrl) {
            fetch(preview.dataset.existingPreviewUrl, { credentials: 'same-origin' }).then((response) => response.ok ? response.blob() : null).then(async (blob) => { if (!blob || !preview.isConnected || row.dataset.hasExistingAttachment !== 'true') return; if (blob.type.startsWith('image/')) addImage(URL.createObjectURL(blob), true); else if (blob.type === 'application/pdf' || /\.pdf$/i.test(preview.dataset.fileName || '')) addImage(await window.workspaceRenderPdfThumbnail?.(blob), false, true); }).catch(() => {});
        }
        const detail = document.createElement('span'); detail.className = 'claim-attachment-file'; detail.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3.75h8l4 4V20a.25.25 0 0 1-.25.25h-11.5A.25.25 0 0 1 6 20V4a.25.25 0 0 1 .25-.25Z" stroke="currentColor" stroke-width="1.6"/><path d="M14 4v4h4M9 13h6M9 16h6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg><span></span>';
        detail.querySelector('span').textContent = displayAttachmentName(file?.name || 'Lampiran bukti'); preview.append(detail);
        const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'btn btn-sm btn-outline-danger'; remove.dataset.removeClaimAttachment = ''; remove.setAttribute('aria-label', 'Hapus lampiran'); remove.title = 'Hapus lampiran'; remove.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 7h15M9 7V4.5h6V7m-8.5 0 .8 13h9.4l.8-13M10 10.5v6m4-6v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>'; preview.append(remove);
        const view = document.createElement('button'); view.type = 'button'; view.className = 'btn btn-sm btn-outline-primary'; view.dataset.previewClaimAttachment = ''; view.setAttribute('aria-label', 'Lihat bukti nota'); view.title = 'Lihat bukti'; view.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg>'; preview.append(view);
        if (file) label.textContent = `${displayAttachmentName(file.name)} · siap dilampirkan`;
        else if (label.textContent.includes('wajib') || !label.textContent) label.textContent = 'Bukti sudah terlampir.';
    };
    list.querySelectorAll('.claim-item').forEach((row) => { if (row.dataset.hasExistingAttachment === 'true' && !row.querySelector('[data-claim-existing-attachment]')) renderAttachment(row); });
    cameraModal?.addEventListener('hidden.bs.modal', stopCamera);
    attachmentPreviewModal?.addEventListener('hidden.bs.modal', () => { window.workspacePdfViewer.destroy(attachmentPreviewPdfHost.firstElementChild); attachmentPreviewPdfHost.replaceChildren(); attachmentPreviewPdfHost.hidden = true; if (attachmentPreviewFrame) { attachmentPreviewFrame.src = 'about:blank'; attachmentPreviewFrame.hidden = false; } });
    cameraModal?.querySelector('[data-take-claim-photo]')?.addEventListener('click', () => {
        if (!cameraVideo?.videoWidth || !activeCameraInput) return;
        const canvas = document.createElement('canvas'); canvas.width = cameraVideo.videoWidth; canvas.height = cameraVideo.videoHeight;
        canvas.getContext('2d')?.drawImage(cameraVideo, 0, 0, canvas.width, canvas.height);
        canvas.toBlob((blob) => {
            if (!blob) { cameraError.hidden = false; cameraError.textContent = 'Foto tidak dapat diproses. Silakan coba lagi.'; return; }
            const file = new File([blob], `lampiran-${Date.now()}.jpg`, { type: 'image/jpeg' });
            try { const transfer = new DataTransfer(); transfer.items.add(file); activeCameraInput.files = transfer.files; activeCameraInput.dispatchEvent(new Event('change', { bubbles: true })); bootstrap.Modal.getOrCreateInstance(cameraModal).hide(); }
            catch { cameraError.hidden = false; cameraError.textContent = 'Browser belum mendukung pengambilan foto langsung. Gunakan tombol pilih file.'; }
        }, 'image/jpeg', .88);
    });
    form.addEventListener('click', async (event) => {
        const row = event.target.closest('.claim-item');
        const panel = event.target.closest('.claim-attachment-field');
        const panelIndex = panel && row ? [...row.querySelectorAll('.claim-attachment-field')].indexOf(panel) : 0;
        const input = panelIndex > 0 ? panel?.querySelector('[data-claim-extra-input]') : row?.querySelector('[data-claim-attachment-input]');
        if (!input) return;
        if (event.target.closest('[data-choose-claim-file]')) {
            input.removeAttribute('capture');
            try { if (typeof input.showPicker === 'function') input.showPicker(); else input.click(); }
            catch { input.click(); }
            return;
        }
        if (event.target.closest('[data-capture-claim-photo]')) {
            activeCameraInput = input;
            if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) { input.setAttribute('capture', 'environment'); input.click(); return; }
            cameraError.hidden = true; cameraError.textContent = ''; cameraModal.querySelector('[data-take-claim-photo]').disabled = true;
            bootstrap.Modal.getOrCreateInstance(cameraModal).show();
            try { if (!navigator.mediaDevices?.getUserMedia) throw new Error('Browser tidak menyediakan akses kamera.'); cameraStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false }); cameraVideo.srcObject = cameraStream; await cameraVideo.play(); cameraModal.querySelector('[data-take-claim-photo]').disabled = false; }
            catch (error) { cameraError.hidden = false; cameraError.textContent = error.name === 'NotAllowedError' ? 'Izin kamera ditolak. Izinkan akses kamera pada browser, atau gunakan pilih file.' : `${error.message || 'Kamera tidak dapat diakses.'} Anda tetap dapat menggunakan pilih file.`; }
        }
        if (event.target.closest('[data-remove-claim-attachment]')) {
            const preview = row.querySelector('[data-claim-attachment-preview]'); if (preview.dataset.filePreviewUrl?.startsWith('blob:')) URL.revokeObjectURL(preview.dataset.filePreviewUrl); delete preview.dataset.filePreviewUrl; preview.querySelectorAll('[data-preview-object-url]').forEach((image) => URL.revokeObjectURL(image.dataset.previewObjectUrl)); preview.replaceChildren(); preview.hidden = true;
            input.value = ''; row.querySelector('[data-claim-attachment-token]').value = ''; row.querySelector('[data-claim-existing-attachment]')?.remove(); row.querySelector('[data-claim-remove-marker]').value = '1'; row.dataset.hasExistingAttachment = String(row.querySelectorAll('[data-claim-existing-attachment]').length > 0 || row.querySelectorAll('[data-claim-extra-token]').length > 0); row.querySelector('[data-claim-attachment-name]').textContent = 'Bukti nota wajib · PDF atau gambar, maksimal 5 MB.';
        }
        if (event.target.closest('[data-preview-claim-attachment]')) {
            const attachmentPreview = panel?.querySelector('[data-claim-attachment-preview]') || row.querySelector('[data-claim-attachment-preview]');
            const previewControl = event.target.closest('[data-preview-claim-attachment]');
            const previewUrl = previewControl?.dataset.previewUrl || attachmentPreview?.dataset.filePreviewUrl;
            if (!previewUrl || !attachmentPreviewFrame) return;
            const getValue = (suffix) => row.querySelector(`[name$="[${suffix}]"]`)?.value?.trim() || '—';
            const category = row.querySelector('[name$="[expense_category_id]"]');
            const values = [
                ['Tanggal nota', getValue('receipt_date')],
                ['Tanggal kegiatan', getValue('activity_date')],
                ['Kategori biaya', category?.selectedOptions?.[0]?.textContent?.trim() || '—'],
                ['Nominal', `${getValue('currency')} ${getValue('amount')}`],
                ['Referensi nota', getValue('attachment_reference')],
                ['Deskripsi', getValue('description')],
                ['Nama file', previewControl?.dataset.previewFilename || attachmentPreview?.dataset.fileName || row.querySelector('[data-claim-attachment-input]')?.files?.[0]?.name || 'Lampiran bukti'],
            ];
            attachmentPreviewDetails?.replaceChildren(...values.flatMap(([label, value]) => {
                const term = document.createElement('dt'); term.className = 'claim-verification-label'; term.textContent = label;
                const description = document.createElement('dd'); description.className = 'claim-verification-value'; description.textContent = value;
                return [term, description];
            }));
            const previewFilename = previewControl?.dataset.previewFilename || attachmentPreview?.dataset.fileName || '';
            const isPdf = /\.pdf(?:$|[?#])/i.test(previewFilename) || /\.pdf(?:$|[?#])/i.test(previewUrl);
            if (isPdf) {
                attachmentPreviewFrame.src = 'about:blank';
                attachmentPreviewFrame.hidden = true;
                attachmentPreviewPdfHost.hidden = false;
                let downloadUrl = previewUrl;
                try { const parsedDownloadUrl = new URL(previewUrl, window.location.href); parsedDownloadUrl.searchParams.delete('preview'); downloadUrl = parsedDownloadUrl.href; } catch { /* Blob URLs can be used as the direct download target. */ }
                const pdfViewer = window.workspacePdfViewer.mount(attachmentPreviewPdfHost, previewUrl, downloadUrl);
                if (pdfViewer && previewUrl.startsWith('blob:')) pdfViewer.querySelector('[data-pdf-download]')?.setAttribute('download', previewFilename || 'dokumen.pdf');
            } else {
                window.workspacePdfViewer.destroy(attachmentPreviewPdfHost.firstElementChild);
                attachmentPreviewPdfHost.replaceChildren();
                attachmentPreviewPdfHost.hidden = true;
                attachmentPreviewFrame.hidden = false;
                attachmentPreviewFrame.src = previewUrl;
            }
            bootstrap.Modal.getOrCreateInstance(attachmentPreviewModal).show();
        }
    });
    form.addEventListener('change', (event) => {
        if (!event.target.matches('[data-claim-attachment-input]')) return;
        const row = event.target.closest('.claim-item');
        const input = event.target;
        const file = input.files?.[0];
        const panel = input.closest('.claim-attachment-field');
        row.querySelector('[data-claim-attachment-token]').value = '';
        const attachmentName = row.querySelector('[data-claim-attachment-name-input]'); if (attachmentName) attachmentName.value = '';
        if (file && panel) {
            panel.querySelector('[data-claim-existing-attachment]')?.remove();
            panel.querySelectorAll('[data-claim-extra-token], [data-claim-extra-name], [data-existing-proof-row], [data-claim-extra-entry]').forEach((field) => field.remove());
        }
        row.dataset.hasExistingAttachment = String([...row.querySelectorAll('[data-claim-existing-attachment]')].some((field) => field.value) || [...row.querySelectorAll('[data-claim-extra-token]')].some((field) => field.value));
        row.querySelector('[data-claim-remove-marker]').value = '0';
        row.querySelectorAll('.client-validation-error').forEach((error) => error.remove());
        if (!file) { renderAttachment(row); return; }

        const preparationId = Number(row.dataset.attachmentPreparationId || 0) + 1;
        row.dataset.attachmentPreparationId = String(preparationId);
        row.dataset.attachmentProcessing = 'true';
        row.querySelector('[data-claim-attachment-name]').textContent = file.type.startsWith('image/') ? 'Mengoptimalkan ukuran gambar…' : 'Bukti nota siap diunggah.';
        row.attachmentPreparation = compressClaimImage(file).then((preparedFile) => {
            if (row.dataset.attachmentPreparationId !== String(preparationId) || input.files?.[0] !== file) return;
            if (preparedFile !== file) {
                try { const transfer = new DataTransfer(); transfer.items.add(preparedFile); input.files = transfer.files; }
                catch { row.querySelector('[data-claim-attachment-name]').textContent = 'Gambar tidak dapat diganti dengan versi hasil kompresi; file asli akan digunakan.'; renderAttachment(row, file); return; }
            }
            renderAttachment(row, preparedFile);
            row.querySelector('[data-claim-attachment-name]').textContent = preparedFile !== file
                ? `${displayAttachmentName(preparedFile.name)} · ${formatFileSize(file.size)} → ${formatFileSize(preparedFile.size)}`
                : (file.type.startsWith('image/') ? `${displayAttachmentName(file.name)} · ukuran asli ${formatFileSize(file.size)}` : `${displayAttachmentName(file.name)} · siap dilampirkan`);
        }).catch(() => {
            if (row.dataset.attachmentPreparationId !== String(preparationId)) return;
            renderAttachment(row, file);
            row.querySelector('[data-claim-attachment-name]').textContent = `${displayAttachmentName(file.name)} · gambar tidak dapat dikompres browser, file asli akan digunakan`;
        }).finally(() => {
            if (row.dataset.attachmentPreparationId === String(preparationId)) delete row.dataset.attachmentProcessing;
        });
    });
    const uploadAndSubmit = async (submitter, submit) => {
        await Promise.all([...list.querySelectorAll('.claim-item')].map((row) => row.attachmentPreparation).filter(Boolean));
        const pending = [...list.querySelectorAll('.claim-item')].map((row) => ({
            row,
            file: row.querySelector('[data-claim-attachment-input]')?.files?.[0],
            tokenField: row.querySelector('[data-claim-attachment-token]'),
        })).filter((item) => item.file && !item.tokenField?.value);
        if (!pending.length) { submit(); return; }
        const buttons = [...form.querySelectorAll('button[type="submit"]')];
        const attachmentControls = [...form.querySelectorAll('#add-claim-item, .remove-claim-item, [data-choose-claim-file], [data-capture-claim-photo]')];
        window.dispatchEvent(new CustomEvent('workspace:show-loading', { detail: submitter?.value === 'draft' ? 'Menyimpan draft...' : 'Mengirim pengajuan...' }));
        buttons.forEach((button) => { button.disabled = true; });
        attachmentControls.forEach((button) => { button.disabled = true; });
        const token = form.querySelector('[name="_token"]')?.value || '';
        try {
            for (let index = 0; index < pending.length; index++) {
                const item = pending[index];
                const label = item.row.querySelector('[data-claim-attachment-name]');
                label.textContent = `Mengunggah bukti ${index + 1} dari ${pending.length}…`;
                const body = new FormData();
                body.append('file', item.file);
                await appendPdfThumbnail(body, item.file);
                const response = await fetch(form.dataset.attachmentUploadUrl, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' }, credentials: 'same-origin' });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.token) throw new Error(result.message || Object.values(result.errors || {}).flat()[0] || 'Bukti nota gagal diunggah. Coba kembali.');
                item.tokenField.value = result.token;
                let nameField = item.row.querySelector('[data-claim-attachment-name-input]');
                if (!nameField) { nameField = document.createElement('input'); nameField.type = 'hidden'; nameField.name = item.tokenField.name.replace('[attachment_token]', '[attachment_name]'); nameField.dataset.claimAttachmentNameInput = ''; item.tokenField.after(nameField); }
                nameField.value = result.name;
                item.row.dataset.hasExistingAttachment = 'true';
                label.textContent = `${result.name} · siap dikirim`;
            }
            submit();
        } catch (error) {
            window.dispatchEvent(new CustomEvent('workspace:hide-loading'));
            const alert = document.createElement('div');
            alert.className = 'invalid-feedback d-block client-validation-error mt-2';
            alert.textContent = error.message;
            pending.find((item) => !item.tokenField?.value)?.row.querySelector('.claim-attachment-field')?.append(alert);
            delete form.dataset.confirmHandled;
            form.querySelector('[data-workspace-confirm-value]')?.remove();
            buttons.forEach((button) => { button.disabled = false; });
            attachmentControls.forEach((button) => { button.disabled = false; });
        }
    };
    const sendClaimAjax = async (submitter) => {
        const buttons = [...form.querySelectorAll('button[type="submit"]')];
        const errorBox = document.querySelector('[data-claim-ajax-errors]');
        errorBox?.classList.add('d-none');
        if (errorBox) errorBox.replaceChildren();
        form.querySelectorAll('.claim-server-error, .is-invalid').forEach((node) => node.classList.contains('claim-server-error') ? node.remove() : node.classList.remove('is-invalid'));
        form.querySelectorAll('[data-claim-submit-action]').forEach((field) => field.remove());
        if (submitter?.name && submitter.value) {
            const action = document.createElement('input'); action.type = 'hidden'; action.name = submitter.name; action.value = submitter.value; action.dataset.claimSubmitAction = 'true'; form.append(action);
        }
        buttons.forEach((button) => { button.disabled = true; });
        window.dispatchEvent(new CustomEvent('workspace:show-loading', { detail: submitter?.value === 'draft' ? 'Menyimpan draft...' : 'Mengirim pengajuan...' }));
        try {
            const response = await fetch(new URL(form.getAttribute('action') || window.location.href, window.location.href), { method: (form.getAttribute('method') || 'POST').toUpperCase(), body: new FormData(form), credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const payload = await response.json().catch(() => ({}));
            if (response.ok && payload.redirect_url) {
                if (typeof payload.message === 'string') {
                    const destination = new URL(payload.redirect_url, window.location.href);
                    try {
                        window.sessionStorage.setItem('workspace.claim-mutation-feedback', JSON.stringify({ path: destination.pathname, message: payload.message }));
                    } catch (_) {}
                }
                window.location.assign(payload.redirect_url);
                return;
            }
            const errors = payload.errors || {};
            const messages = Object.values(errors).flat();
            if (errorBox) {
                const heading = document.createElement('strong'); heading.textContent = 'Periksa kembali data pengajuan:'; errorBox.append(heading);
                if (messages.length) { const listErrors = document.createElement('ul'); listErrors.className = 'mb-0 mt-2'; messages.forEach((message) => { const item = document.createElement('li'); item.textContent = message; listErrors.append(item); }); errorBox.append(listErrors); }
                else { errorBox.append(document.createTextNode(payload.message || 'Data belum dapat disimpan. Periksa kembali form lalu coba lagi.')); }
                errorBox.classList.remove('d-none');
            }
            for (const [name, fieldMessages] of Object.entries(errors)) {
                const itemMatch = name.match(/^items\.(\d+)\.attachments/);
                const itemRow = itemMatch ? [...form.querySelectorAll('.claim-item')].find((row) => [...row.querySelectorAll('[name^="items["]')].some((element) => element.name.startsWith(`items[${itemMatch[1]}]`))) : null;
                const attachmentPanel = itemRow?.querySelector('.claim-attachment-field');
                const field = [...form.elements].find((element) => element.name === name);
                const target = attachmentPanel || field;
                target?.classList.add('is-invalid');
                const feedback = document.createElement('div'); feedback.className = 'invalid-feedback d-block claim-server-error mt-1'; feedback.textContent = fieldMessages?.[0] || 'Periksa kembali data ini.';
                (target?.closest('.workspace-floating-field') || target?.closest('.claim-attachment-field') || target?.parentElement || errorBox)?.append(feedback);
            }
            const firstError = form.querySelector('.claim-server-error');
            firstError?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch {
            if (errorBox) { errorBox.textContent = 'Koneksi gagal. Periksa jaringan lalu coba kembali.'; errorBox.classList.remove('d-none'); }
        } finally {
            window.dispatchEvent(new CustomEvent('workspace:hide-loading'));
            buttons.forEach((button) => { button.disabled = false; });
        }
    };
    form.querySelectorAll('button[type="submit"][name="action"]').forEach((button) => button.addEventListener('click', () => { form.dataset.claimAction = button.value; }));
    form.addEventListener('submit', (event) => {
        if (form.dataset.claimUploadComplete === 'true') return;
        const hasPendingFile = [...list.querySelectorAll('.claim-item')].some((row) => row.querySelector('[data-claim-attachment-input]')?.files?.[0] && !row.querySelector('[data-claim-attachment-token]')?.value);
        if (hasPendingFile) {
            event.preventDefault();
            uploadAndSubmit(event.submitter, () => sendClaimAjax(event.submitter));
            return;
        }
        event.preventDefault();
        sendClaimAjax(event.submitter);
    });
    form.addEventListener('workspace:before-confirmed-submit', (event) => {
        if (form.dataset.claimUploadComplete === 'true') return;
        const hasPendingFile = [...list.querySelectorAll('.claim-item')].some((row) => row.querySelector('[data-claim-attachment-input]')?.files?.[0] && !row.querySelector('[data-claim-attachment-token]')?.value);
        if (!hasPendingFile) return;
        event.preventDefault();
        uploadAndSubmit(event.detail.submitter, () => sendClaimAjax(event.detail.submitter));
    });
    refresh();
});
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('claim-form');
    if (!form) return;
    const referenceDetails = @json($referenceDetails);

    const makeReferenceDropdown = (select, label) => {
        if (!select || select.dataset.dropdownReady) return;
        const wrapper = document.createElement('div');
        wrapper.className = 'dropdown w-100';
        wrapper.dataset.opportunityTablePicker = '1';
        wrapper.innerHTML = `<button type="button" class="form-select text-start d-flex justify-content-between align-items-center" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"><span>${label}</span><span class="small text-secondary">▾</span></button><div class="dropdown-menu claim-reference-menu p-2"><div class="claim-reference-search"><span class="claim-reference-search-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4.2 4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><input type="search" class="form-control" placeholder="Cari referensi, perusahaan, client, atau status..." aria-label="Cari ${label.toLowerCase()}"></div><div class="table-responsive claim-reference-table-scroll"><table class="table table-sm align-middle mb-0"><thead><tr><th>Referensi</th><th>Perusahaan pemilik</th><th>Client</th><th>Status</th><th class="text-end">Pilih</th></tr></thead><tbody></tbody></table></div></div>`;
        const buttonLabel = wrapper.querySelector('button span');
        const body = wrapper.querySelector('tbody');
        const summary = document.createElement('div');
        summary.className = 'alert alert-primary-subtle border-primary-subtle mt-3 mb-3';
        summary.hidden = true;
        summary.innerHTML = '<div class="small text-secondary mb-1">Referensi terpilih</div><div class="fw-semibold mb-2" data-reference-summary-name>—</div><div class="d-flex flex-wrap gap-1 mb-2" data-reference-summary-badges></div><div class="small" data-reference-summary-client>Client: —</div><div class="small" data-reference-summary-contact>Kontak: —</div>';
        const renderSummary = (option) => {
            if (!option?.value) { summary.hidden = true; return; }
            const details = referenceDetails[String(option.value)] || { company: '—', client: '—', status: 'Aktif' };
            summary.hidden = false;
            summary.querySelector('[data-reference-summary-name]').textContent = option.textContent;
            summary.querySelector('[data-reference-summary-badges]').innerHTML = details.kind === 'opportunity' ? `<span class="badge rounded-pill text-bg-${details.classification === 'Sales' ? 'success' : details.classification === 'Dibatalkan' ? 'danger' : details.classification === 'Lost' ? 'warning text-dark' : details.classification === 'Diabaikan' ? 'secondary' : 'primary'}">${details.classification}</span><span class="badge rounded-pill text-bg-light">Stage: ${details.stage}</span><span class="badge rounded-pill text-bg-secondary">Closing: ${details.closing}</span>` : `<span class="badge rounded-pill text-bg-primary">${details.status}</span><span class="badge rounded-pill text-bg-light">Project</span>`;
            summary.querySelector('[data-reference-summary-client]').textContent = `Client: ${details.client}`;
            summary.querySelector('[data-reference-summary-contact]').textContent = `Kontak: ${details.contact || '—'}`;
        };
        [...select.options].forEach((option) => {
            if (!option.value) return;
            const row = document.createElement('tr');
            row.className = 'reference-choice-row';
            const details = referenceDetails[String(option.value)] || { company: '—', client: '—', status: 'Aktif' };
            row.innerHTML = `<td class="fw-semibold"></td><td class="text-secondary"></td><td class="text-secondary"></td><td><span class="badge rounded-pill text-bg-primary"></span></td>`;
            row.children[0].textContent = option.textContent;
            row.children[1].textContent = details.company;
            row.children[2].textContent = details.client;
            row.children[3].querySelector('.badge').textContent = details.status;
            row.addEventListener('click', () => {
                select.value = option.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                buttonLabel.textContent = option.textContent;
                renderSummary(option);
                bootstrap.Dropdown.getOrCreateInstance(wrapper.querySelector('button')).hide();
            });
            row.dataset.search = [option.textContent, details.company, details.client, details.status].join(' ').toLowerCase();
            body.append(row);
        });
        wrapper.querySelector('input[type="search"]').addEventListener('input', (event) => { const query = event.target.value.toLowerCase().trim(); body.querySelectorAll('tr').forEach((row) => { row.hidden = query !== '' && !row.dataset.search.includes(query); }); });
        select.classList.add('d-none');
        select.parentElement.insertBefore(wrapper, select);
        wrapper.parentElement.insertBefore(summary, select);
        const selected = select.options[select.selectedIndex];
        if (selected?.value) { buttonLabel.textContent = selected.textContent; renderSummary(selected); }
        select.dataset.dropdownReady = '1';
    };
    makeReferenceDropdown(document.querySelector('#claim-project-field select'), 'Pilih project');
    makeReferenceDropdown(document.querySelector('#claim-opportunity-field select'), 'Pilih opportunity');
    const ensureReferenceDropdowns = () => {
        makeReferenceDropdown(document.querySelector('#claim-project-field select'), 'Pilih project');
        makeReferenceDropdown(document.querySelector('#claim-opportunity-field select'), 'Pilih opportunity');
    };
    form.querySelectorAll('[name="work_reference_type"], [name="expense_scope"]').forEach((input) => input.addEventListener('change', () => window.setTimeout(ensureReferenceDropdowns, 0)));
    window.setTimeout(ensureReferenceDropdowns, 0);
});
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const select = document.querySelector('#claim-opportunity-field select');
    if (!select || select.parentElement.querySelector('[data-claim-opportunity-dropdown]') || select.previousElementSibling?.classList.contains('dropdown')) return;
    const referenceDetails = @json($referenceDetails);
    const wrapper = document.createElement('div');
    wrapper.className = 'dropdown w-100';
    wrapper.dataset.claimOpportunityDropdown = '1';
    wrapper.innerHTML = '<button type="button" class="form-select text-start d-flex justify-content-between align-items-center" data-bs-toggle="dropdown" data-bs-auto-close="outside"><span>Pilih opportunity</span><span class="small text-secondary">▾</span></button><div class="dropdown-menu p-2" style="min-width:min(820px, calc(100vw - 3rem)); max-height:420px; overflow-y:auto"><div class="input-group mb-2" style="display:flex!important; flex-wrap:nowrap!important"><span class="input-group-text">⌕</span><input type="search" class="form-control" placeholder="Cari opportunity, status, client, atau kontak..."></div><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>OPPORTUNITY</th><th>PERUSAHAAN PEMILIK</th><th>CLIENT</th><th>STATUS</th><th class="text-end">PILIH</th></tr></thead><tbody></tbody></table></div></div>';
    const body = wrapper.querySelector('tbody');
    const buttonLabel = wrapper.querySelector('button span');
    [...select.options].forEach((option) => {
        if (!option.value) return;
        const details = referenceDetails[String(option.value)] || { company: '—', client: '—', status: 'Prospek' };
        const row = document.createElement('tr');
        row.innerHTML = '<td class="fw-semibold"></td><td></td><td></td><td><span class="badge rounded-pill text-bg-primary"></span></td>';
        row.children[0].textContent = option.textContent;
        row.children[1].textContent = details.company;
        row.children[2].textContent = details.client;
        row.children[3].querySelector('.badge').textContent = details.status;
        row.dataset.search = `${option.textContent} ${details.company} ${details.client} ${details.status}`.toLowerCase();
        row.addEventListener('click', () => { select.value = option.value; select.dispatchEvent(new Event('change', { bubbles: true })); buttonLabel.textContent = option.textContent; bootstrap.Dropdown.getOrCreateInstance(wrapper.querySelector('button')).hide(); });
        body.append(row);
    });
    wrapper.querySelector('input[type="search"]').addEventListener('input', (event) => { const query = event.target.value.toLowerCase().trim(); body.querySelectorAll('tr').forEach((row) => { row.hidden = query !== '' && !row.dataset.search.includes(query); }); });
    select.classList.add('d-none');
    select.parentElement.insertBefore(wrapper, select);
    const selected = select.options[select.selectedIndex];
    if (selected?.value) buttonLabel.textContent = selected.textContent;
});
</script>
<script>
window.addEventListener('load', function () {
    const select = document.querySelector('#claim-opportunity-field select');
    const field = document.getElementById('claim-opportunity-field');
    if (!select || !field || field.querySelector('[data-opportunity-table-picker]')) return;
    const details = @json($referenceDetails);
    const picker = document.createElement('div');
    picker.dataset.opportunityTablePicker = '1';
    picker.className = 'dropdown w-100';
    picker.innerHTML = '<button type="button" class="form-select text-start d-flex justify-content-between align-items-center" data-bs-toggle="dropdown" data-bs-auto-close="outside"><span>Pilih opportunity</span><span>⌄</span></button><div class="dropdown-menu p-2" style="min-width:820px;max-width:calc(100vw - 3rem);max-height:420px;overflow-y:auto"><div class="input-group mb-2" style="display:flex!important;flex-wrap:nowrap!important"><span class="input-group-text">⌕</span><input class="form-control" type="search" placeholder="Cari opportunity, status, client, atau kontak..."></div><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>OPPORTUNITY</th><th>PERUSAHAAN PEMILIK</th><th>CLIENT</th><th>STATUS</th><th></th></tr></thead><tbody></tbody></table></div></div>';
    const body = picker.querySelector('tbody');
    const label = picker.querySelector('button span');
    Array.from(select.options).forEach(function (option) {
        if (!option.value) return;
        const item = details[String(option.value)] || { company: '—', client: '—', status: 'Prospek' };
        const row = document.createElement('tr');
        row.innerHTML = '<td class="fw-semibold"></td><td></td><td></td><td><span class="badge rounded-pill text-bg-primary"></span></td>';
        row.children[0].textContent = option.textContent;
        row.children[1].textContent = item.company;
        row.children[2].textContent = item.client;
        row.children[3].querySelector('.badge').textContent = item.status;
        row.dataset.search = (option.textContent + ' ' + item.company + ' ' + item.client + ' ' + item.status).toLowerCase();
        row.addEventListener('click', function () { select.value = option.value; label.textContent = option.textContent; select.dispatchEvent(new Event('change', { bubbles: true })); });
        body.appendChild(row);
    });
    picker.querySelector('input[type="search"]').addEventListener('input', function (event) { const query = event.target.value.toLowerCase().trim(); body.querySelectorAll('tr').forEach(function (row) { row.hidden = query !== '' && !row.dataset.search.includes(query); }); });
    select.classList.add('d-none');
    field.insertBefore(picker, select);
});
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const details = @json($referenceDetails);
    const statusClass = (value) => value === 'Sales' ? 'success' : value === 'Dibatalkan' ? 'danger' : value === 'Lost' ? 'warning text-dark' : value === 'Diabaikan' ? 'secondary' : 'primary';
    const renderOpportunity = () => {
        const field = document.getElementById('claim-opportunity-field');
        const select = field?.querySelector('select');
        if (!field || !select) return;

        field.querySelectorAll('.dropdown, .alert-primary-subtle, [data-reference-summary]').forEach((node) => node.remove());
        field.querySelectorAll('[data-bs-toggle="dropdown"]').forEach((node) => node.closest('.dropdown')?.remove());
        select.classList.remove('d-none');
        select.style.display = 'none';
        delete select.dataset.dropdownReady;

        const wrapper = document.createElement('div');
        wrapper.className = 'dropdown w-100';
        wrapper.dataset.opportunityTablePicker = '1';
        wrapper.innerHTML = '<button type="button" class="form-select text-start d-flex justify-content-between align-items-center" data-bs-toggle="dropdown" data-bs-auto-close="outside"><span>Pilih opportunity</span><span class="small text-secondary">⌄</span></button><div class="dropdown-menu claim-reference-menu p-2"><div class="claim-reference-search"><span class="claim-reference-search-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4.2 4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><input class="form-control" type="search" placeholder="Cari opportunity, status, client, atau kontak..." aria-label="Cari opportunity"></div><div class="table-responsive claim-reference-table-scroll"><table class="table table-sm align-middle mb-0"><thead><tr><th>OPPORTUNITY</th><th>PERUSAHAAN PEMILIK</th><th>CLIENT</th><th>STATUS</th></tr></thead><tbody></tbody></table></div></div>';
        const button = wrapper.querySelector('button');
        const label = wrapper.querySelector('button span');
        const body = wrapper.querySelector('tbody');
        const summary = document.createElement('div');
        summary.dataset.referenceSummary = '1';
        summary.className = 'alert alert-primary-subtle border-primary-subtle mt-3 mb-3';
        summary.hidden = true;
        summary.innerHTML = '<div class="small text-secondary mb-1">Referensi terpilih</div><div class="fw-semibold mb-2" data-summary-name>—</div><div class="d-flex flex-wrap gap-1 mb-2" data-summary-badges></div><div class="small" data-summary-client>Client: —</div><div class="small" data-summary-contact>Kontak: —</div>';
        const updateSummary = (option) => {
            const item = details[String(option.value)] || {};
            summary.hidden = !option.value;
            if (!option.value) return;
            summary.querySelector('[data-summary-name]').textContent = option.textContent;
            summary.querySelector('[data-summary-badges]').innerHTML = `<span class="badge rounded-pill text-bg-${statusClass(item.classification)}">${item.classification || 'Prospek'}</span><span class="badge rounded-pill text-bg-light">Stage: ${item.stage || '—'}</span><span class="badge rounded-pill text-bg-secondary">Closing: ${item.closing || '—'}</span>`;
            summary.querySelector('[data-summary-client]').textContent = `Client: ${item.client || '—'}`;
            summary.querySelector('[data-summary-contact]').textContent = `Kontak: ${item.contact || '—'}`;
        };
        [...select.options].forEach((option) => {
            if (!option.value) return;
            const item = details[String(option.value)] || {};
            const row = document.createElement('tr');
            row.className = 'reference-choice-row';
            row.innerHTML = '<td class="fw-semibold"></td><td class="text-secondary"></td><td class="text-secondary"></td><td></td>';
            row.children[0].textContent = option.textContent;
            row.children[1].textContent = item.company || '—';
            row.children[2].textContent = item.client || '—';
            row.children[3].innerHTML = `<span class="badge rounded-pill text-bg-${statusClass(item.classification)}">${item.classification || 'Prospek'}</span><span class="badge rounded-pill text-bg-light">Stage: ${item.stage || '—'}</span><span class="badge rounded-pill text-bg-secondary">Closing: ${item.closing || '—'}</span>`;
            row.dataset.search = [option.textContent, item.company, item.client, item.contact, item.classification, item.stage, item.closing].join(' ').toLowerCase();
            row.addEventListener('click', () => { select.value = option.value; label.textContent = option.textContent; updateSummary(option); select.dispatchEvent(new Event('change', { bubbles: true })); if (window.bootstrap) bootstrap.Dropdown.getOrCreateInstance(button).hide(); });
            body.append(row);
        });
        wrapper.querySelector('input').addEventListener('input', (event) => { const query = event.target.value.toLowerCase().trim(); body.querySelectorAll('tr').forEach((row) => { row.hidden = query !== '' && !row.dataset.search.includes(query); }); });
        select.classList.add('d-none');
        select.style.display = 'none';
        field.insertBefore(wrapper, select);
        field.insertBefore(summary, select);
        const selected = select.options[select.selectedIndex];
        if (selected?.value) { label.textContent = selected.textContent; updateSummary(selected); }
        select.dataset.dropdownReady = '1';
    };
    renderOpportunity();
});
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('claim-form');
    if (!form) return;
    const csrf = form.querySelector('[name="_token"]')?.value || '';
    const normalizeSavedAttachmentName = (name) => String(name || 'Lampiran bukti').replace(/^bukti-nota(?=$|[-_.])/i, 'lampiran');
    form.querySelectorAll('[data-claim-attachment-preview]').forEach((preview) => { preview.hidden = false; });
    const initializeAttachmentPanels = (scope) => {
    const claimItems = scope.matches?.('.claim-item') ? [scope] : [...scope.querySelectorAll('.claim-item')];
    claimItems.forEach((claimItem) => {
        const firstPanel = claimItem.querySelector('.claim-attachment-field');
        if (!firstPanel || firstPanel.dataset.panelized === 'true') return;
        firstPanel.dataset.panelized = 'true';
        const itemIndex = firstPanel.querySelector('[data-claim-attachment-token]')?.name.match(/^items\[(\d+)\]/)?.[1] || '0';
        let slotsField = claimItem.querySelector('[data-claim-attachment-slots]');
        if (!slotsField) { slotsField = document.createElement('input'); slotsField.type = 'hidden'; slotsField.name = `items[${itemIndex}][attachment_slots]`; slotsField.dataset.claimAttachmentSlots = ''; claimItem.append(slotsField); }
        const title = firstPanel.querySelector('.fw-semibold');
        if (title) title.innerHTML = 'Lampiran-1 <span class="text-danger">*</span>';
        firstPanel.querySelector('[data-claim-extra-input]')?.closest('label')?.setAttribute('hidden', 'hidden');
        const heading = document.createElement('div'); heading.className = 'claim-attachment-panel-heading';
        const removePanel = document.createElement('button'); removePanel.type = 'button'; removePanel.className = 'claim-delete-attachment-button'; removePanel.dataset.removeClaimAttachmentPanel = ''; removePanel.setAttribute('aria-label', 'Hapus lampiran'); removePanel.title = 'Hapus lampiran'; removePanel.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 7h14M9 7V4.5h6V7m-8 0 .8 13h8.4l.8-13M10 10v7m4-7v7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        const expandPanel = document.createElement('button'); expandPanel.type = 'button'; expandPanel.className = 'claim-expand-attachment-button'; expandPanel.dataset.toggleClaimAttachmentPanel = ''; expandPanel.setAttribute('aria-expanded', 'true'); expandPanel.setAttribute('aria-label', 'Ciutkan lampiran'); expandPanel.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
        const actions = document.createElement('div'); actions.className = 'claim-attachment-panel-actions'; actions.append(expandPanel, removePanel);
        if (title) { title.classList.remove('mb-2'); heading.append(title, actions); firstPanel.prepend(heading); }
        const body = document.createElement('div'); body.className = 'claim-attachment-panel-body'; body.dataset.claimPanelBody = '';
        [...firstPanel.children].forEach((child) => { if (child !== heading && !child.matches('input[type="hidden"], input[type="file"]')) body.append(child); });
        firstPanel.append(body);
        const panels = document.createElement('div'); panels.className = 'claim-attachment-panels';
        firstPanel.before(panels); panels.append(firstPanel);
        const add = document.createElement('button'); add.type = 'button'; add.className = 'btn btn-sm claim-add-attachment-button'; add.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tambah lampiran';
        const toolbar = document.createElement('div'); toolbar.className = 'claim-attachment-toolbar'; toolbar.append(add); panels.before(toolbar);
        const refreshPanels = () => {
            const currentPanels = [...panels.querySelectorAll('.claim-attachment-field')];
            slotsField.value = String(currentPanels.length);
            add.hidden = currentPanels.length >= 3;
            currentPanels.forEach((panel, index) => {
                const label = panel.querySelector('.fw-semibold'); if (label) label.innerHTML = `Lampiran-${index + 1} <span class="text-danger">*</span>`;
                const remove = panel.querySelector('[data-remove-claim-attachment-panel]'); if (remove) remove.hidden = currentPanels.length === 1;
            });
        };
        const savedProofRows = [...firstPanel.querySelectorAll('[data-existing-proof-row]')];
        if (savedProofRows.length > 0) {
            const savedIds = [...claimItem.querySelectorAll('[data-claim-existing-attachment]')];
            const distributeProof = (panel, proofRow, panelIndex) => {
                const link = proofRow.querySelector('a[href]');
                const attachmentId = link?.href.match(/\/attachments\/([^/?]+)/)?.[1];
                panel.querySelectorAll('[data-claim-existing-attachment]').forEach((field) => {
                    if (field.value !== attachmentId) field.remove();
                });
                const matchingId = savedIds.find((field) => field.value === attachmentId);
                if (matchingId && !panel.contains(matchingId)) panel.append(matchingId);
                panel.querySelectorAll('[data-existing-proof-row]').forEach((entry) => { if (entry !== proofRow) entry.remove(); });
                const preview = panel.querySelector('[data-claim-attachment-preview]');
                if (preview && proofRow.parentElement !== preview) preview.append(proofRow);
                panel.querySelector('[data-claim-existing-list]')?.replaceChildren();
                if (panelIndex > 0) {
                    panel.querySelectorAll('[data-claim-attachment-token], [data-claim-remove-marker]').forEach((field) => field.remove());
                    const input = panel.querySelector('[data-claim-extra-input]');
                    const inputLabel = input?.closest('label');
                    if (input && inputLabel) { inputLabel.before(input); inputLabel.remove(); input.removeAttribute('multiple'); }
                    input?.addEventListener('change', () => {
                        const source = claimItem.querySelector('[data-claim-extra-input]');
                        if (!source || source === input) return;
                        const transfer = new DataTransfer(); [...(input.files || [])].forEach((file) => transfer.items.add(file));
                        source.dataset.outputPanelIndex = String(panelIndex); source.files = transfer.files; input.value = ''; source.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                }
            };
            distributeProof(firstPanel, savedProofRows[0], 0);
            savedProofRows.slice(1).forEach((proofRow, offset) => {
                const panel = firstPanel.cloneNode(true);
                panel.dataset.panelized = 'true';
                const body = panel.querySelector('[data-claim-panel-body]');
                if (body) body.hidden = false;
                const expand = panel.querySelector('[data-toggle-claim-attachment-panel]');
                if (expand) { expand.setAttribute('aria-expanded', 'true'); expand.setAttribute('aria-label', 'Ciutkan lampiran'); }
                distributeProof(panel, proofRow, offset + 1);
                panels.append(panel);
            });
        }
        add.addEventListener('click', () => {
            const index = panels.querySelectorAll('.claim-attachment-field').length + 1;
            const panel = firstPanel.cloneNode(true); panel.dataset.panelized = 'true';
            const heading = panel.querySelector('.fw-semibold'); if (heading) heading.innerHTML = `Lampiran-${index} <span class="text-danger">*</span>`;
            const input = panel.querySelector('[data-claim-extra-input]');
            const inputLabel = input?.closest('label');
            if (input && inputLabel) { inputLabel.before(input); inputLabel.remove(); input.removeAttribute('multiple'); }
            const panelBody = panel.querySelector('[data-claim-panel-body]'); if (panelBody) panelBody.hidden = true;
            const panelExpand = panel.querySelector('[data-toggle-claim-attachment-panel]'); if (panelExpand) { panelExpand.setAttribute('aria-expanded', 'false'); panelExpand.setAttribute('aria-label', 'Buka lampiran'); }
            panel.querySelectorAll('input[type="hidden"]').forEach((field) => field.remove());
            panel.querySelectorAll('[data-existing-proof-row], [data-claim-extra-entry]').forEach((entry) => entry.remove());
            const preview = panel.querySelector('[data-claim-attachment-preview]'); if (preview) { preview.replaceChildren(); preview.hidden = false; delete preview.dataset.filePreviewUrl; delete preview.dataset.existingPreviewUrl; }
            const info = panel.querySelector('[data-claim-attachment-name]'); if (info) info.textContent = 'Bukti sudah terlampir. Maksimal 3 file per rincian, maksimal 5 MB per file.';
            const existingList = panel.querySelector('[data-claim-existing-list]'); existingList?.replaceChildren();
            const extraList = panel.querySelector('[data-claim-extra-list]'); extraList?.replaceChildren();
            input?.addEventListener('change', () => {
                const source = claimItem.querySelector('[data-claim-extra-input]');
                if (!source || source === input) return;
                const transfer = new DataTransfer(); [...(input.files || [])].forEach((file) => transfer.items.add(file));
                source.dataset.outputPanelIndex = String(index - 1); source.files = transfer.files; input.value = ''; source.dispatchEvent(new Event('change', { bubbles: true }));
            });
            panels.append(panel); refreshPanels();
        });
        refreshPanels();
    });
    };
    initializeAttachmentPanels(form);
    new MutationObserver((changes) => changes.flatMap((change) => [...change.addedNodes]).filter((node) => node.nodeType === 1 && node.matches('.claim-item')).forEach((claimItem) => {
        const panels = claimItem.querySelector('.claim-attachment-panels');
        if (panels) { const firstPanel = panels.querySelector('.claim-attachment-field'); const toolbar = panels.previousElementSibling; if (firstPanel) panels.replaceWith(firstPanel); if (toolbar?.classList.contains('claim-attachment-toolbar')) toolbar.remove(); }
        claimItem.querySelectorAll('.claim-attachment-field').forEach((panel) => {
            const body = panel.querySelector('[data-claim-panel-body]'); if (body) { while (body.firstChild) panel.insertBefore(body.firstChild, body); body.remove(); }
            const heading = panel.querySelector('.claim-attachment-panel-heading'); if (heading) { const title = heading.querySelector('.fw-semibold'); if (title) heading.replaceWith(title); else heading.remove(); }
            panel.querySelectorAll('[data-remove-claim-attachment-panel], [data-toggle-claim-attachment-panel]').forEach((button) => button.remove());
            delete panel.dataset.panelized;
        });
        initializeAttachmentPanels(claimItem);
    })).observe(form.querySelector('#claim-items'), { childList: true });
    form.addEventListener('click', (event) => {
        const expand = event.target.closest('[data-toggle-claim-attachment-panel]');
        if (expand) {
            const panel = expand.closest('.claim-attachment-field'); const body = panel?.querySelector('[data-claim-panel-body]');
            if (!body) return;
            body.hidden = !body.hidden; const expanded = !body.hidden;
            expand.setAttribute('aria-expanded', String(expanded)); expand.setAttribute('aria-label', expanded ? 'Ciutkan lampiran' : 'Buka lampiran');
            return;
        }
        const remove = event.target.closest('[data-remove-claim-attachment-panel]');
        if (!remove) return;
        const panel = remove.closest('.claim-attachment-field');
        const panels = panel?.closest('.claim-attachment-panels');
        if (!panel || !panels) return;
        const claimItem = panel.closest('.claim-item');
        const currentPanels = [...panels.querySelectorAll('.claim-attachment-field')];
        if (currentPanels.length > 1) {
            const nextPanel = currentPanels.find((current) => current !== panel);
            const proofRemove = panel.querySelector('[data-remove-existing-proof]');
            panel.querySelectorAll('[data-preview-object-url]').forEach((node) => URL.revokeObjectURL(node.dataset.previewObjectUrl));
            if (proofRemove) proofRemove.click();
            if (panel === currentPanels[0] && nextPanel) {
                panel.querySelectorAll('[data-claim-attachment-token], [data-claim-attachment-name-input], [data-claim-remove-marker]').forEach((field) => nextPanel.append(field));
            }
            panel.remove();
            if (claimItem) claimItem.dataset.hasExistingAttachment = String(countProofs(claimItem) > 0);
        } else {
            const target = claimItem || panel;
            target.querySelectorAll('[data-claim-existing-attachment], [data-claim-attachment-name-input], [data-claim-extra-token], [data-claim-extra-name]').forEach((field) => field.remove());
            const token = panel.querySelector('[data-claim-attachment-token]'); if (token) token.value = '';
            const marker = panel.querySelector('[data-claim-remove-marker]'); if (marker) marker.value = '1';
            target.querySelectorAll('input[type="file"]').forEach((input) => { input.value = ''; });
            target.querySelectorAll('[data-claim-existing-list], [data-claim-extra-list]').forEach((list) => list.replaceChildren());
            const preview = panel.querySelector('[data-claim-attachment-preview]'); if (preview) { preview.replaceChildren(); preview.hidden = false; }
            if (claimItem) claimItem.dataset.hasExistingAttachment = 'false';
        }
        const remainingPanels = [...panels.querySelectorAll('.claim-attachment-field')];
        const slotsField = claimItem?.querySelector('[data-claim-attachment-slots]');
        if (slotsField) slotsField.value = String(remainingPanels.length);
        const addButton = panels.previousElementSibling?.querySelector('.claim-add-attachment-button');
        if (addButton) addButton.hidden = remainingPanels.length >= 3;
        remainingPanels.forEach((current, index) => { const label = current.querySelector('.fw-semibold'); if (label) label.innerHTML = `Lampiran-${index + 1} <span class="text-danger">*</span>`; const button = current.querySelector('[data-remove-claim-attachment-panel]'); if (button) button.hidden = remainingPanels.length === 1; });
    });
    form.querySelectorAll('[data-existing-proof-row]').forEach((entry) => {
        entry.className = 'claim-proof-row';
        const link = entry.querySelector('a');
        if (link) link.textContent = normalizeSavedAttachmentName(link.textContent.trim() === 'Bukti nota tersimpan' ? 'Lampiran bukti' : link.textContent.trim());
        const remove = entry.querySelector('[data-remove-existing-proof]');
        if (remove) { remove.className = 'btn btn-sm btn-outline-danger'; remove.title = 'Hapus bukti'; remove.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 7h15M9 7V4.5h6V7m-8.5 0 .8 13h9.4l.8-13M10 10.5v6m4-6v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>'; }
        if (link && !entry.querySelector('[data-preview-claim-attachment]')) { const view = document.createElement('button'); view.type = 'button'; view.className = 'btn btn-sm btn-outline-primary'; view.dataset.previewClaimAttachment = ''; view.dataset.previewUrl = link.href; view.dataset.previewFilename = link.textContent.trim(); view.title = 'Lihat bukti'; view.setAttribute('aria-label', 'Lihat bukti'); view.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg>'; entry.append(view); }
        if (!entry.querySelector('.claim-proof-file-icon')) { const icon = document.createElement('span'); icon.className = 'claim-proof-file-icon'; icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3.75h12v16.5H6zM9 8h6M9 12h6M9 16h6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'; icon.setAttribute('aria-hidden', 'true'); entry.prepend(icon); }
        const fileLink = entry.querySelector('a[href]');
        if (fileLink && !entry.querySelector('.claim-attachment-thumbnail')) {
            const cachedThumbnailUrl = new URL(fileLink.href);
            cachedThumbnailUrl.searchParams.set('thumbnail', '1');
            fetch(cachedThumbnailUrl, { credentials: 'same-origin' }).then(async (thumbnailResponse) => {
                if (thumbnailResponse.status === 200) return { thumbnailUrl: cachedThumbnailUrl.toString() };
                const response = await fetch(fileLink.href, { credentials: 'same-origin' });
                return response.ok ? { blob: await response.blob() } : null;
            }).then(async (result) => {
                if (!result || !entry.isConnected) return;
                const thumbnail = document.createElement('img');
                thumbnail.className = 'claim-attachment-thumbnail'; thumbnail.alt = 'Thumbnail '+fileLink.textContent.trim();
                if (result.thumbnailUrl) {
                    thumbnail.classList.add('is-pdf-thumbnail');
                    thumbnail.src = result.thumbnailUrl;
                } else if (result.blob?.type === 'application/pdf' || /\.pdf$/i.test(fileLink.textContent.trim())) {
                    thumbnail.classList.add('is-pdf-thumbnail');
                    const dataUrl = await window.workspaceGetClaimPdfThumbnail(result.blob);
                    thumbnail.src = dataUrl;
                    const thumbnailBlob = await (await fetch(dataUrl)).blob();
                    const body = new FormData(); body.append('thumbnail', thumbnailBlob, 'lampiran-thumbnail.jpg');
                    const storeUrl = new URL(fileLink.href); storeUrl.pathname += '/thumbnail'; storeUrl.search = '';
                    fetch(storeUrl, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' }, credentials: 'same-origin' })
                        .then((response) => response.ok ? response.json() : null)
                        .then((saved) => { if (saved?.thumbnail_url && entry.isConnected) thumbnail.src = saved.thumbnail_url; }).catch(() => {});
                } else if (result.blob?.type.startsWith('image/')) {
                    const url = URL.createObjectURL(result.blob); thumbnail.src = url; thumbnail.dataset.previewObjectUrl = url;
                } else return;
                entry.querySelector('.claim-proof-file-icon')?.replaceWith(thumbnail);
            }).catch(() => {});
        }
    });
    const submitButtons = [...form.querySelectorAll('button[type="submit"]')];
    const formatFileSize = (bytes) => bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    const countProofs = (row) => [...row.querySelectorAll('[data-claim-existing-attachment]')].filter((field) => field.value).length + row.querySelectorAll('[data-claim-extra-token]').length + (row.querySelector('[data-claim-attachment-token]')?.value ? 1 : 0);
    const optimizeImage = async (file) => {
        if (!file.type.startsWith('image/') || !window.createImageBitmap) return file;
        try {
            const bitmap = await createImageBitmap(file);
            const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
            if (scale >= 1 && file.size <= 1.5 * 1024 * 1024) { bitmap.close(); return file; }
            const canvas = document.createElement('canvas'); canvas.width = Math.round(bitmap.width * scale); canvas.height = Math.round(bitmap.height * scale);
            canvas.getContext('2d')?.drawImage(bitmap, 0, 0, canvas.width, canvas.height); bitmap.close();
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', .88));
            return blob && blob.size < file.size ? new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' }) : file;
        } catch { return file; }
    };
    form.addEventListener('change', async (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || !input.matches('[data-claim-extra-input]')) return;
        const row = input.closest('.claim-item');
        const panelIndex = Number(input.dataset.outputPanelIndex || 0);
        const targetPanel = row.querySelectorAll('.claim-attachment-field')[panelIndex] || row.querySelector('.claim-attachment-field');
        const list = targetPanel.querySelector('[data-claim-extra-list]');
        delete input.dataset.outputPanelIndex;
        const files = [...(input.files || [])];
        const replacesOccupiedSlot = Boolean(targetPanel.querySelector('[data-claim-existing-attachment]')?.value || targetPanel.querySelector('[data-claim-extra-token]')?.value);
        const remaining = Math.max(0, 3 - countProofs(row) + (replacesOccupiedSlot ? 1 : 0) - (row.querySelector('[data-claim-attachment-input]')?.files?.length || 0));
        if (files.length > remaining) {
            input.value = '';
            list.textContent = `Rincian ini masih dapat ditambah ${remaining} file bukti.`;
            return;
        }
        if (files.some((file) => file.size > 5 * 1024 * 1024)) {
            input.value = '';
            list.textContent = 'Ukuran setiap file bukti maksimal 5 MB.';
            return;
        }
        if (!files.length) return;
        const rowIndex = row.querySelector('[data-claim-attachment-token]')?.name.match(/^items\[(\d+)\]/)?.[1] || '0';
        const firstIndex = [...row.querySelectorAll('[data-claim-existing-attachment]')].filter((field) => field.value).length + row.querySelectorAll('[data-claim-extra-token]').length + 1;
        row.dataset.extraUploading = 'true';
        submitButtons.forEach((button) => { button.disabled = true; });
        const targetPreview = targetPanel.querySelector('[data-claim-attachment-preview]');
        const targetInfo = targetPanel.querySelector('[data-claim-attachment-name]');
        if (targetInfo) targetInfo.textContent = 'Mengunggah bukti…';
        row.claimExtraUploads = (async () => {
            for (const [index, file] of files.entries()) {
                const preparedFile = await optimizeImage(file);
                const body = new FormData();
                body.append('file', preparedFile);
                const pdfThumbnail = await window.workspaceAppendClaimPdfThumbnail(body, preparedFile);
                const response = await fetch(form.dataset.attachmentUploadUrl, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' }, credentials: 'same-origin' });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.token) throw new Error(result.message || Object.values(result.errors || {}).flat()[0] || 'Bukti tambahan gagal diunggah.');
                targetPanel.querySelectorAll('[data-claim-existing-attachment], [data-claim-extra-token], [data-claim-extra-name], [data-existing-proof-row], [data-claim-extra-entry]').forEach((field) => field.remove());
                list.replaceChildren();
                const entry = document.createElement('div'); entry.className = 'claim-proof-row'; entry.dataset.claimExtraEntry = '';
                const token = document.createElement('input');
                token.type = 'hidden'; token.name = `items[${rowIndex}][attachments][${firstIndex + index}][token]`; token.value = result.token; token.dataset.claimExtraToken = '';
                const name = document.createElement('input');
                name.type = 'hidden'; name.name = `items[${rowIndex}][attachments][${firstIndex + index}][name]`; name.value = result.name; name.dataset.claimExtraName = '';
                entry.append(token, name); list.append(entry);
                if (!targetPreview) continue;
                targetPreview.querySelectorAll('[data-preview-object-url]').forEach((node) => URL.revokeObjectURL(node.dataset.previewObjectUrl));
                if (targetPreview.dataset.filePreviewUrl?.startsWith('blob:')) URL.revokeObjectURL(targetPreview.dataset.filePreviewUrl);
                targetPreview.replaceChildren(); targetPreview.hidden = false;
                const previewUrl = URL.createObjectURL(preparedFile); targetPreview.dataset.filePreviewUrl = previewUrl;
                if (preparedFile.type.startsWith('image/')) { const thumbnail = document.createElement('img'); thumbnail.className = 'claim-attachment-thumbnail'; thumbnail.alt = 'Pratinjau bukti nota'; thumbnail.src = previewUrl; thumbnail.dataset.previewObjectUrl = previewUrl; targetPreview.append(thumbnail); }
                else if (pdfThumbnail) { const thumbnail = document.createElement('img'); thumbnail.className = 'claim-attachment-thumbnail is-pdf-thumbnail'; thumbnail.alt = 'Pratinjau halaman pertama PDF'; thumbnail.src = pdfThumbnail; targetPreview.append(thumbnail); }
                const detail = document.createElement('span'); detail.className = 'claim-attachment-file'; detail.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3.75h8l4 4V20a.25.25 0 0 1-.25.25h-11.5A.25.25 0 0 1 6 20V4a.25.25 0 0 1 .25-.25Z" stroke="currentColor" stroke-width="1.6"/><path d="M14 4v4h4M9 13h6M9 16h6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg><span></span>';
                detail.querySelector('span').textContent = result.name; targetPreview.append(detail);
                const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'btn btn-sm btn-outline-danger'; remove.dataset.removeExtraProof = ''; remove.setAttribute('aria-label', 'Hapus lampiran'); remove.title = 'Hapus lampiran'; remove.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 7h15M9 7V4.5h6V7m-8.5 0 .8 13h9.4l.8-13M10 10.5v6m4-6v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>'; targetPreview.append(remove);
                targetPreview.dataset.fileName = result.name;
                const view = document.createElement('button'); view.type = 'button'; view.className = 'btn btn-sm btn-outline-primary'; view.dataset.previewClaimAttachment = ''; view.title = 'Lihat bukti'; view.setAttribute('aria-label', 'Lihat bukti'); view.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg>'; targetPreview.append(view);
                if (targetInfo) targetInfo.textContent = `${result.name} · ${formatFileSize(file.size)}${file.size !== preparedFile.size ? ` → ${formatFileSize(preparedFile.size)}` : ''}`;
            }
            row.dataset.hasExistingAttachment = 'true';
        })().catch((error) => {
            list.replaceChildren();
            if (targetInfo) { targetInfo.textContent = error.message; targetInfo.classList.add('text-danger'); }
        }).finally(() => {
            delete row.dataset.extraUploading;
            if (![...form.querySelectorAll('[data-claim-extra-input]')].some((element) => element.closest('.claim-item')?.dataset.extraUploading === 'true')) submitButtons.forEach((button) => { button.disabled = false; });
        });
        await row.claimExtraUploads;
    });
    form.addEventListener('submit', (event) => {
        const pendingRows = [...form.querySelectorAll('.claim-item')].filter((row) => row.claimExtraUploads && row.dataset.extraUploading === 'true');
        if (!pendingRows.length) return;
        event.preventDefault(); event.stopImmediatePropagation();
        const submitter = event.submitter;
        Promise.all(pendingRows.map((row) => row.claimExtraUploads)).then(() => form.requestSubmit(submitter));
    }, true);
    form.addEventListener('click', (event) => {
        if (event.target.closest('#add-claim-item')) {
            const row = form.querySelector('#claim-items')?.lastElementChild;
            row?.querySelectorAll('[data-claim-existing-attachment], [data-claim-extra-token]')?.forEach((field) => field.remove());
            row?.querySelector('[data-claim-existing-list]')?.replaceChildren();
            if (row) row.dataset.hasExistingAttachment = 'false';
        }
        const removeExisting = event.target.closest('[data-remove-existing-proof]');
        if (removeExisting) {
            const row = removeExisting.closest('.claim-item');
            const id = removeExisting.dataset.removeExistingProof;
            const hidden = [...form.querySelectorAll('[data-claim-existing-attachment]')].find((field) => field.value === id);
            removeExisting.closest('[data-existing-proof-row]')?.querySelectorAll('[data-preview-object-url]').forEach((node) => URL.revokeObjectURL(node.dataset.previewObjectUrl));
            hidden?.remove(); removeExisting.closest('[data-existing-proof-row]')?.remove();
            if (row) {
                const remainingProofs = countProofs(row) > 0;
                row.dataset.hasExistingAttachment = String(remainingProofs);
                row.querySelector('[data-claim-remove-marker]').value = remainingProofs ? '0' : '1';
            }
        }
        if (event.target.closest('[data-remove-extra-proof]')) {
            const panel = event.target.closest('.claim-attachment-field');
            const claimItem = panel?.closest('.claim-item');
            const preview = panel?.querySelector('[data-claim-attachment-preview]');
            preview?.querySelectorAll('[data-preview-object-url]').forEach((node) => URL.revokeObjectURL(node.dataset.previewObjectUrl));
            if (preview?.dataset.filePreviewUrl?.startsWith('blob:')) URL.revokeObjectURL(preview.dataset.filePreviewUrl);
            if (preview) { preview.replaceChildren(); preview.hidden = false; delete preview.dataset.filePreviewUrl; delete preview.dataset.fileName; }
            panel?.querySelector('[data-claim-extra-list]')?.replaceChildren();
            const info = panel?.querySelector('[data-claim-attachment-name]'); if (info) { info.textContent = 'Bukti nota wajib · PDF atau gambar, maksimal 5 MB. Maksimal 3 file per rincian, maksimal 5 MB per file.'; info.classList.remove('text-danger'); }
            if (claimItem) claimItem.dataset.hasExistingAttachment = String(countProofs(claimItem) > 0);
        }
    });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('add-claim-item')?.addEventListener('click', () => {
        const row = document.querySelector('#claim-items .claim-item:last-child');
        if (row) window.workspaceInitializeDateInputs?.(row);
    });
});
</script>
@endsection

@php
    $isEdit = $overtimeRequest->exists;
    $isDraft = $overtimeRequest->status === 'draft';
    $isRevision = $isEdit && ! $isDraft;
    $overtimeType = old('overtime_type', $overtimeRequest->overtime_type ?: 'internal');
    $referenceType = old('work_reference_type', $overtimeRequest->work_reference_type ?: ($overtimeRequest->opportunity_id ? 'opportunity' : ($overtimeRequest->project_id ? 'project' : 'none')));
    $entryValues = old('entries', $isEdit ? $overtimeRequest->entries->map(fn ($entry) => ['work_date' => $entry->work_date?->format('Y-m-d'), 'day_type' => $entry->day_type ?: 'workday', 'start_time' => substr($entry->start_time, 0, 5), 'end_time' => substr($entry->end_time, 0, 5), 'work_description' => $entry->work_description])->all() : [['work_date'=>'','day_type'=>'workday','start_time'=>'','end_time'=>'','work_description'=>'']]);
@endphp
<style>
#overtime-project-field .row > .col-md-5,
#overtime-opportunity-field .row > .col-md-5 { flex: 0 0 41.666667%; max-width: 41.666667%; }
#overtime-project-field .row > .col-md-7,
#overtime-opportunity-field .row > .col-md-7 { flex: 0 0 58.333333%; max-width: 58.333333%; }
.reference-picker-menu { display: none !important; position: absolute !important; top: calc(100% + .25rem) !important; left: 0 !important; z-index: 1080 !important; width: max-content !important; max-width: min(940px, calc(100vw - 2rem)); overflow: hidden !important; flex-direction: column; }
.reference-picker-menu.is-open { display: flex !important; }
.reference-picker-menu > .table-responsive { flex: 1 1 auto; min-height: 0; max-width: 100%; overflow: auto !important; }
.reference-picker-menu table { min-width: 620px; }
.reference-picker-row { display: grid !important; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: .5rem; margin-left: 0; margin-right: 0; }
.reference-picker-row > .col-md-5,
.reference-picker-row > .col-md-7 { flex: none !important; max-width: none !important; padding-left: 0; padding-right: 0; width: auto !important; }
.reference-picker-search { display: flex !important; flex-wrap: nowrap !important; width: 100%; }
.reference-picker-search > .form-control { flex: 1 1 auto !important; min-width: 0; width: 1% !important; }
.reference-picker-menu .reference-picker-search { margin-bottom: .5rem; }
.reference-picker-menu [data-reference-row] { cursor: pointer; }
.reference-picker-menu [data-reference-row]:hover,
.reference-picker-menu [data-reference-row].is-selected { background: #eef7ff; }
.reference-picker-menu [data-reference-row] > td:last-child,
.reference-picker-menu thead th:last-child { display: none; }
.reference-picker-menu[data-reference-kind="project"] thead th:nth-child(2),
.reference-picker-menu[data-reference-kind="project"] tbody td:nth-child(2) { display: none; }
#overtime-project-field > .row > .col-md-5,
#overtime-opportunity-field > .row > .col-md-5 { grid-column: 1 / -1; width: 100% !important; max-width: none !important; }
#overtime-reference-field + .workspace-floating-field { margin-top: .75rem !important; }
#overtime-reference-summary { margin-top: .75rem !important; }
.overtime-entry .row { display: grid !important; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 1rem; }
.overtime-entry .row > .col-md-4 { grid-column: span 3; width: auto !important; max-width: none !important; padding: 0; }
.overtime-entry .row > .col-md-4:nth-child(1) { order: 1; }
.overtime-entry .row > .col-md-4:nth-child(2) { order: 2; }
.overtime-entry .row > .col-md-4:nth-child(3) { order: 3; }
.overtime-entry .row > .col-md-4:nth-child(2),.overtime-entry .row > .col-md-4:nth-child(3) { grid-column: span 2; min-width: 0; }
.overtime-entry .row > .col-12:has(.overtime-day-type) { grid-column: span 3; width: auto !important; max-width: none !important; padding: 0; order: 4; }
.overtime-entry .row > .col-12:has(.overtime-day-type) { grid-column: span 5; min-width: 0; }
.overtime-entry .workspace-floating-field,.overtime-day-type-options { min-width: 0; }
.overtime-entry .row > .col-12:not(:has(.overtime-day-type)) { grid-column: 1 / -1; padding: 0; order: 5; }
.overtime-day-type { position: relative; padding: 0; }
.overtime-day-type-label { position: absolute; top: -.55rem; left: -.25rem; z-index: 1; padding: 0 .25rem; background: #fff; font-size: .72rem; font-weight: 600; color: var(--workspace-text-secondary, #667085); line-height: 1; }
.overtime-day-type-options { display: flex; gap: .35rem; height: 34px; transform: translateY(.35rem); }
.overtime-day-type-option { flex: 1 1 0; position: relative; }
.overtime-day-type-option input { position: absolute; opacity: 0; pointer-events: none; }
.overtime-day-type-option label { display: inline-flex; align-items: center; justify-content: center; gap: .3rem; width: 100%; height: 34px; text-align: center; border: 1px solid var(--workspace-border, #d0d5dd); border-radius: .45rem; padding: .2rem .35rem; background: #fff; cursor: pointer; font-size: .75rem; font-weight: 600; color: var(--workspace-text-secondary, #667085); transition: .15s ease; white-space: nowrap; }
.overtime-day-type-option input:checked + label::after { content: '✓'; font-size: .82rem; font-weight: 800; line-height: 1; }
.overtime-day-type-option input[value="holiday"] + label { border-color: #fda4af; background: #fff1f2; color: #b42318; }
.overtime-day-type-option label:hover { border-color: var(--workspace-primary, #0d6efd); color: var(--workspace-primary, #0d6efd); }
.overtime-day-type-option input:checked + label { border-color: var(--workspace-primary, #0d6efd); background: rgba(13, 110, 253, .08); color: var(--workspace-primary, #0d6efd); box-shadow: inset 0 0 0 1px var(--workspace-primary, #0d6efd); }
.overtime-day-type-option input[value="holiday"]:checked + label { border-color: #dc3545; background: #dc3545; color: #fff; box-shadow: inset 0 0 0 1px #dc3545; }
.workspace-time-picker-popup { position: fixed; z-index: 1080; display: grid; grid-template-columns: minmax(76px, 1fr) minmax(76px, 1fr); gap: .5rem; min-width: 180px; padding: .6rem; border: 1px solid var(--workspace-border, #d0d5dd); border-radius: .6rem; background: #fff; box-shadow: 0 .5rem 1rem rgba(16, 24, 40, .16); }
.workspace-time-picker-popup[hidden] { display: none; }
.workspace-time-picker-popup select { height: 132px; border: 1px solid var(--workspace-border, #d0d5dd); border-radius: .4rem; padding: .25rem; font-size: .9rem; }
.workspace-time-picker-popup > strong { display: none; }
.workspace-time-picker-popup .workspace-time-picker-actions { display: contents; }
.workspace-time-picker-popup .workspace-time-picker-actions [data-time-cancel],
.workspace-time-picker-popup .workspace-time-picker-actions [data-time-apply] { display: none; }
.workspace-time-picker-popup .workspace-time-picker-actions [data-time-close] { display: block; grid-column: 1 / -1; }
.workspace-time-picker-backdrop { background: rgba(21, 35, 54, .42); inset: 0; position: fixed; z-index: 1200; }
.workspace-time-picker-dialog { animation: workspaceTimeDialogIn .18s ease both; border-radius: 16px; display: grid; gap: 14px; grid-template-columns: repeat(2,minmax(0,1fr)); left: 50% !important; min-width: 0; padding: 18px; position: fixed !important; top: 50% !important; transform: translate(-50%,-50%); width: min(380px,calc(100vw - 32px)); z-index: 1201; }
.workspace-time-picker-dialog > strong { color: #233b55; display: block; font-size: 1.05rem; grid-column: 1 / -1; }
.workspace-time-picker-column { color: #53657c; display: grid; font-size: .875rem; font-weight: 650; gap: 6px; min-width: 0; }
.workspace-time-picker-dialog select { font-size: 18px; height: 220px; min-width: 0; width: 100%; }
.workspace-time-picker-dialog select option { font-size: 18px; line-height: 1.8; padding: 8px 6px; }
.workspace-time-picker-dialog .workspace-time-picker-actions { border-top: 1px solid #e8edf3; display: flex; gap: 8px; grid-column: 1 / -1; justify-content: flex-end; margin-top: 2px; padding-top: 12px; }
.workspace-time-picker-dialog .workspace-time-picker-actions [data-time-cancel],
.workspace-time-picker-dialog .workspace-time-picker-actions [data-time-apply] { display: inline-flex; grid-column: auto; min-height: 44px; min-width: 88px; }
.workspace-time-picker-dialog .workspace-time-picker-actions [data-time-close] { display: none; }
@keyframes workspaceTimeDialogIn { from { opacity: 0; transform: translate(-50%,-47%) scale(.98); } to { opacity: 1; transform: translate(-50%,-50%) scale(1); } }
.client-validation-message { margin-top: .35rem; color: #b42318; font-size: .78rem; }
.client-validation-invalid { border-color: #dc3545 !important; box-shadow: 0 0 0 .2rem rgba(220, 53, 69, .12) !important; }
.overtime-day-type.client-validation-invalid { border-radius: .45rem; }
@media (max-width: 767px) { .overtime-entry .row { display: flex !important; gap: .75rem; } .overtime-entry .row > .col-md-4, .overtime-entry .row > .col-12:has(.overtime-day-type), .overtime-entry .row > .col-12:not(:has(.overtime-day-type)) { width: 100% !important; max-width: 100% !important; flex: 0 0 100% !important; } .overtime-day-type-options { flex-direction: row; } }
@media (max-width: 640px) { .reference-picker-row { grid-template-columns: 1fr; } }
#overtime-project-field > .row,
#overtime-opportunity-field > .row { display: grid !important; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: .5rem; margin-left: 0; margin-right: 0; }
#overtime-project-field > .row > .col-md-5,
#overtime-project-field > .row > .col-md-7,
#overtime-opportunity-field > .row > .col-md-5,
#overtime-opportunity-field > .row > .col-md-7 { flex: none !important; max-width: none !important; padding-left: 0; padding-right: 0; width: auto !important; }
#overtime-project-field > .row .input-group,
#overtime-opportunity-field > .row .input-group { display: flex !important; flex-wrap: nowrap !important; width: 100%; }
#overtime-project-field > .row .input-group > .form-control,
#overtime-opportunity-field > .row .input-group > .form-control { flex: 1 1 auto !important; min-width: 0; width: 1% !important; }
@media (max-width: 640px) { #overtime-project-field > .row, #overtime-opportunity-field > .row { grid-template-columns: 1fr; } }
#overtime-reference-summary { margin-top: .75rem !important; }
</style>
@extends('layouts.app', ['title' => $isDraft ? 'Edit Draft Lembur' : ($isRevision ? 'Revisi Lembur' : 'Pengajuan Lembur')])
@section('content')
<script type="application/json" id="overtime-opportunity-metadata">@json($opportunities->mapWithKeys(fn ($opportunity) => [(string) $opportunity->id => $opportunity->company?->name ?: '—']))</script>
<style>
#overtime-project-field .row > .col-md-5,
#overtime-opportunity-field .row > .col-md-5 { flex: 0 0 41.666667%; max-width: 41.666667%; }
#overtime-project-field .row > .col-md-7,
#overtime-opportunity-field .row > .col-md-7 { flex: 0 0 58.333333%; max-width: 58.333333%; }
form#overtime-form:has(input[name="overtime_type"][value="external_project"]:checked) #overtime-reference-field { display: block !important; }
#overtime-reference-field:has(input[name="work_reference_type"][value="project"]:checked) #overtime-project-field,
#overtime-reference-field:has(input[name="work_reference_type"][value="opportunity"]:checked) #overtime-opportunity-field { display: block !important; }
#overtime-project-field > .row,
#overtime-opportunity-field > .row { display: grid !important; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: .5rem; margin-left: 0; margin-right: 0; }
#overtime-project-field > .row > .col-md-5,
#overtime-project-field > .row > .col-md-7,
#overtime-opportunity-field > .row > .col-md-5,
#overtime-opportunity-field > .row > .col-md-7 { flex: none !important; max-width: none !important; padding-left: 0; padding-right: 0; width: auto !important; }
#overtime-project-field > .row .input-group,
#overtime-opportunity-field > .row .input-group { display: flex !important; flex-wrap: nowrap !important; width: 100%; }
#overtime-project-field > .row .input-group > .form-control,
#overtime-opportunity-field > .row .input-group > .form-control { flex: 1 1 auto !important; min-width: 0; width: 1% !important; }
@media (max-width: 640px) { #overtime-project-field > .row, #overtime-opportunity-field > .row { grid-template-columns: 1fr; } }
</style>
<div class="mb-4"><div class="text-uppercase text-secondary small fw-semibold mb-2">Kehadiran</div><h1 class="h3 mb-1">{{ $isDraft ? 'Edit draft pengajuan lembur' : ($isRevision ? 'Revisi pengajuan lembur' : 'Pengajuan lembur') }}</h1><p class="text-secondary mb-0">Lengkapi data pengajuan. Durasi dihitung dan dibulatkan oleh sistem.</p></div>
@if($isRevision)<div class="alert alert-warning"><strong>Catatan revisi:</strong> {{ $overtimeRequest->revision_reason ?: 'Perbaiki data sesuai arahan pemeriksa.' }}</div>@endif
<form method="POST" action="{{ $isEdit ? route('workspace.hris.overtime.resubmit', $overtimeRequest) : route('workspace.hris.overtime.store') }}" class="card border-0 shadow-sm" id="overtime-form" data-workspace-ajax-mutation data-ajax-loading="Menyimpan pengajuan lembur..." data-confirm="Kirim pengajuan lembur untuk diproses atasan? Setelah dikirim, draft tidak dapat dihapus lagi." data-confirm-value="submit" data-confirm-action="Kirim pengajuan" novalidate>
@csrf @if($isEdit) @method('PUT') @endif
<div class="alert alert-danger workspace-form-feedback-panel d-none" data-workspace-mutation-error role="alert" aria-live="assertive"></div>
@if($errors->any())<div class="alert alert-danger m-4 mb-0"><strong>Periksa kembali data pengajuan:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div id="client-validation-summary" class="alert alert-danger m-4 mb-0" hidden><strong>Periksa kembali data pengajuan:</strong><ul class="mb-0 mt-2" data-client-validation-list></ul></div>
<div class="card-body p-4"><div class="row g-4">
<div class="col-lg-6">
<section class="workspace-form-section mb-4"><h2 class="h6 mb-3">Informasi pengajuan</h2>
<div class="workspace-floating-field mb-3"><input id="overtime-request-number" class="form-control" value="{{ $requestNumber }}" readonly><label for="overtime-request-number" class="form-label">Nomor pengajuan</label></div><div class="form-text mb-3">Nomor dibuat otomatis.</div>
<input type="hidden" name="employee_id" value="{{ $employee->id }}">
</section>
<section class="workspace-form-section"><div class="workspace-overtime-section-heading"><div class="workspace-overtime-section-copy"><h2 class="h6 mb-1">Rincian lembur</h2><p class="text-secondary small mb-0">Jam selesai harus setelah jam mulai. Jika lembur berlanjut melewati tengah malam, buat rincian terpisah untuk tanggal berikutnya.</p></div><button type="button" class="workspace-overtime-add-entry" id="add-overtime-entry"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><span>Tambah rincian</span></button></div>
@error('entries')<div class="alert alert-danger">{{ $message }}</div>@enderror
<div id="overtime-entries">@foreach($entryValues as $index => $entry)<div class="border rounded-3 p-3 mb-3 overtime-entry"><div class="d-flex justify-content-between align-items-center mb-3"><span class="badge rounded-pill bg-primary-subtle text-primary">Rincian {{ $loop->iteration }}</span><button type="button" class="btn btn-sm btn-outline-danger remove-overtime-entry">Hapus</button></div><div class="row g-3"><div class="col-md-4"><div class="workspace-floating-field"><input type="date" id="entry-{{ $index }}-date" name="entries[{{ $index }}][work_date]" value="{{ $entry['work_date'] ?? '' }}" max="{{ now()->format('Y-m-d') }}" class="form-control" required><label for="entry-{{ $index }}-date" class="form-label">Tanggal <span class="text-danger">*</span></label></div></div><div class="col-md-4"><div class="workspace-floating-field"><input type="text" id="entry-{{ $index }}-start" name="entries[{{ $index }}][start_time]" value="{{ $entry['start_time'] ?? '' }}" class="form-control" placeholder="HH:mm" data-time-picker readonly required><label for="entry-{{ $index }}-start" class="form-label">Mulai <span class="text-danger">*</span></label></div></div><div class="col-md-4"><div class="workspace-floating-field"><input type="text" id="entry-{{ $index }}-end" name="entries[{{ $index }}][end_time]" value="{{ $entry['end_time'] ?? '' }}" class="form-control" placeholder="HH:mm" data-time-picker readonly required><label for="entry-{{ $index }}-end" class="form-label">Selesai <span class="text-danger">*</span></label></div></div><div class="col-12"><div class="overtime-day-type"><div class="overtime-day-type-label">Jenis hari lembur</div><div class="overtime-day-type-options"><div class="overtime-day-type-option"><input type="radio" id="entry-{{ $index }}-workday" name="entries[{{ $index }}][day_type]" value="workday" @checked(($entry['day_type'] ?? 'workday') === 'workday')><label for="entry-{{ $index }}-workday">Hari Kerja</label></div><div class="overtime-day-type-option"><input type="radio" id="entry-{{ $index }}-holiday" name="entries[{{ $index }}][day_type]" value="holiday" @checked(($entry['day_type'] ?? 'workday') === 'holiday')><label for="entry-{{ $index }}-holiday">Hari Libur</label></div></div></div></div><div class="col-12"><div class="workspace-floating-field"><textarea id="entry-{{ $index }}-description" name="entries[{{ $index }}][work_description]" class="form-control" rows="3" maxlength="2000" required>{{ $entry['work_description'] ?? '' }}</textarea><label for="entry-{{ $index }}-description" class="form-label">Uraian pekerjaan <span class="text-danger">*</span></label></div></div></div></div>@endforeach</div>
</section>
</div>
<div class="col-lg-6">
<section class="workspace-form-section mb-4"><h2 class="h6 mb-3">Jenis dan lokasi lembur</h2><label class="form-label fw-semibold">Jenis lembur <span class="text-danger">*</span></label><div class="row g-2 mb-3"><div class="col-sm-6"><label class="border rounded-3 p-3 d-block h-100"><input type="radio" name="overtime_type" value="internal" @checked($overtimeType === 'internal')> <strong>Internal</strong><span class="d-block small text-secondary mt-1">Operasional internal.</span></label></div><div class="col-sm-6"><label class="border rounded-3 p-3 d-block h-100"><input type="radio" name="overtime_type" value="external_project" @checked($overtimeType === 'external_project')> <strong>External / Project</strong><span class="d-block small text-secondary mt-1">Terkait project tertentu.</span></label></div></div>@error('overtime_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
<div id="overtime-reference-field" @if($overtimeType !== 'external_project') hidden @endif>
<label class="form-label fw-semibold">Referensi pekerjaan</label>
<div class="d-flex flex-wrap gap-3 mb-3"><label><input type="radio" name="work_reference_type" value="project" @checked($referenceType === 'project')> Project</label><label><input type="radio" name="work_reference_type" value="opportunity" @checked($referenceType === 'opportunity')> Opportunity</label><label><input type="radio" name="work_reference_type" value="none" @checked($referenceType === 'none')> Tanpa referensi</label></div>
<div id="overtime-project-field" class="mb-3" @if($referenceType !== 'project' || $overtimeType !== 'external_project') hidden @endif>
<input type="hidden" id="overtime-project" name="project_id" value="{{ old('project_id', $overtimeRequest->project_id) }}" @disabled($referenceType !== 'project' || $overtimeType !== 'external_project')>
<div class="row g-2 align-items-start"><div class="col-md-5"><div class="dropdown w-100" data-reference-picker="project"><button type="button" class="form-select text-start d-flex justify-content-between align-items-center" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"><span data-reference-label>{{ old('project_id', $overtimeRequest->project_id) ? 'Project terpilih' : 'Pilih project' }}</span><span class="small text-secondary">▾</span></button><div class="dropdown-menu p-2" style="min-width: min(820px, calc(100vw - 3rem)); max-height: 360px; overflow-y: auto;"><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Project</th><th>Status</th><th>Client</th><th class="text-end">Pilih</th></tr></thead><tbody>
@forelse($projects as $project) @php($projectStatus = $project->end_date && $project->end_date->isPast() ? 'Selesai' : 'Aktif')<tr data-reference-row data-reference-kind="project" data-reference-search-text="{{ strtolower($project->name.' '.$projectStatus.' '.($project->clients->first()?->name ?? '')) }}"><td class="fw-semibold">{{ $project->name }}</td><td><span class="badge text-bg-light">{{ $projectStatus }}</span></td><td>{{ $project->clients->first()?->name ?: '—' }}</td><td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary" data-reference-choice data-reference-kind="project" data-reference-value="{{ $project->id }}" data-reference-name="{{ $project->name }}" data-reference-status="{{ $projectStatus }}" data-reference-classification="Project" data-reference-stage="{{ $projectStatus }}" data-reference-closing="" data-reference-client="{{ $project->clients->first()?->name ?: '—' }}" data-reference-contact="—">Pilih</button></td></tr>@empty<tr><td colspan="4" class="text-center text-secondary py-3">Tidak ada project yang dapat dipilih.</td></tr>@endforelse
</tbody></table></div></div></div><div class="col-md-7"><div class="input-group"><span class="input-group-text">⌕</span><input type="search" class="form-control" placeholder="Cari nama project atau client..." data-reference-search="project"></div></div></div>@error('project_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror<div class="form-text">Project lintas perusahaan tersedia untuk pengajuan lembur.</div></div>
<div id="overtime-opportunity-field" class="mb-3" @if($referenceType !== 'opportunity' || $overtimeType !== 'external_project') hidden @endif>
<input type="hidden" id="overtime-opportunity" name="opportunity_id" value="{{ old('opportunity_id', $overtimeRequest->opportunity_id) }}" @disabled($referenceType !== 'opportunity' || $overtimeType !== 'external_project')>
<div class="row g-2 align-items-start"><div class="col-md-5"><div class="dropdown w-100" data-reference-picker="opportunity"><button type="button" class="form-select text-start d-flex justify-content-between align-items-center" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"><span data-reference-label>{{ old('opportunity_id', $overtimeRequest->opportunity_id) ? 'Opportunity terpilih' : 'Pilih opportunity' }}</span><span class="small text-secondary">▾</span></button><div class="dropdown-menu p-2" style="min-width: min(940px, calc(100vw - 3rem)); max-height: 360px; overflow-y: auto;"><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Opportunity</th><th>Status</th><th>Client</th><th>Kontak</th><th class="text-end">Pilih</th></tr></thead><tbody>
@forelse($opportunities as $opportunity) @php($opportunityStatus = app(\App\Modules\HRIS\Application\Services\OvertimeWorkReferenceService::class)->statusParts($opportunity)) @php($opportunityStatusLabel = $opportunityStatus['classification'].' · Stage: '.$opportunityStatus['stage'].' · Closing: '.$opportunityStatus['closing']) @php($classificationBadge = match ($opportunityStatus['classification']) { 'Sales' => 'text-bg-success', 'Dibatalkan' => 'text-bg-danger', 'Lost' => 'text-bg-warning text-dark', 'Diabaikan' => 'text-bg-secondary', default => 'text-bg-primary' })<tr data-reference-row data-reference-kind="opportunity" data-reference-search-text="{{ strtolower($opportunity->name.' '.$opportunityStatusLabel.' '.($opportunity->account?->name ?? '').' '.($opportunity->contact?->name ?? '').' '.($opportunity->email ?? '')) }}"><td class="fw-semibold">{{ $opportunity->name }}</td><td class="text-nowrap"><span class="badge rounded-pill {{ $classificationBadge }}">{{ $opportunityStatus['classification'] }}</span> <span class="badge rounded-pill text-bg-light">Stage: {{ $opportunityStatus['stage'] }}</span> <span class="badge rounded-pill text-bg-secondary">Closing: {{ $opportunityStatus['closing'] }}</span></td><td>{{ $opportunity->account?->name ?: '—' }}</td><td>{{ $opportunity->contact?->name ?: ($opportunity->email ?: '—') }}</td><td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary" data-reference-choice data-reference-kind="opportunity" data-reference-value="{{ $opportunity->id }}" data-reference-name="{{ $opportunity->name }}" data-reference-status="{{ $opportunityStatusLabel }}" data-reference-classification="{{ $opportunityStatus['classification'] }}" data-reference-stage="{{ $opportunityStatus['stage'] }}" data-reference-closing="{{ $opportunityStatus['closing'] }}" data-reference-client="{{ $opportunity->account?->name ?: '—' }}" data-reference-contact="{{ $opportunity->contact?->name ?: ($opportunity->email ?: '—') }}">Pilih</button></td></tr>@empty<tr><td colspan="5" class="text-center text-secondary py-3">Tidak ada opportunity yang dapat dipilih.</td></tr>@endforelse
</tbody></table></div></div></div><div class="col-md-7"><div class="input-group"><span class="input-group-text">⌕</span><input type="search" class="form-control" placeholder="Cari opportunity, status, client, atau kontak..." data-reference-search="opportunity"></div></div></div>@error('opportunity_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror<div class="form-text">Opportunity lintas perusahaan tersedia untuk pengajuan lembur.</div></div>
<div id="overtime-reference-summary" class="alert alert-primary-subtle border-primary-subtle mb-3" hidden><div class="small text-secondary mb-1">Referensi terpilih</div><div class="fw-semibold mb-2" data-reference-summary-name>—</div><div class="d-flex flex-wrap gap-1 mb-2" data-reference-summary-badges></div><div class="small" data-reference-summary-client>Client: —</div><div class="small" data-reference-summary-contact>Kontak: —</div></div>
</div>
<div class="workspace-floating-field"><input id="overtime-location" name="work_location" value="{{ old('work_location', $overtimeRequest->work_location) }}" class="form-control" maxlength="150" placeholder="Contoh: Kantor A22 atau lokasi proyek"><label for="overtime-location" class="form-label">Lokasi kerja</label></div>
</section>
<section class="workspace-form-section"><h2 class="h6 mb-3">Informasi karyawan</h2><div class="border rounded-3 bg-light-subtle p-3"><div class="row g-3"><div class="col-sm-6"><small class="text-secondary d-block">Nama</small><strong>{{ $employee->full_name }}</strong></div><div class="col-sm-6"><small class="text-secondary d-block">NIP</small><strong>{{ $employee->employee_number }}</strong></div><div class="col-sm-6"><small class="text-secondary d-block">Jabatan</small><strong>{{ $employee->job_title ?: 'Belum diatur' }}</strong></div><div class="col-sm-6"><small class="text-secondary d-block">Perusahaan</small><strong>{{ $employee->company?->name ?: '-' }}</strong></div></div></div><div class="border rounded-3 bg-light-subtle p-3 mt-3"><small class="text-secondary d-block">Atasan</small>@if($employee->manager)<strong>{{ $employee->manager->full_name }}</strong><div class="small text-secondary">Persetujuan akan dikirim ke atasan langsung.</div>@else<div class="text-danger">Atasan langsung belum dikonfigurasi.</div>@endif</div><div class="border rounded-3 bg-light-subtle p-3 mt-3"><small class="text-secondary d-block">HR approver</small>@forelse($hrApprovers as $approver)<strong class="d-block">{{ $approver->user?->name ?: 'Pengguna HR' }}</strong><div class="small text-secondary">Akan memeriksa pengajuan setelah disetujui atasan.</div>@empty<div class="text-danger">Approver HR belum dikonfigurasi untuk perusahaan ini.</div>@endforelse</div></section>
</div></div></div>
<div class="card-footer workspace-submit-actions"><a href="{{ route('workspace.hris.overtime') }}" class="btn btn-sm workspace-submit-action workspace-submit-action--cancel"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"/></svg><span>Batal</span></a><button type="submit" name="action" value="draft" class="btn btn-sm workspace-submit-action workspace-submit-action--draft"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h12l3 3v13H4V5a1 1 0 0 1 1-1Z"/><path d="M8 4v6h8V4M8 20v-6h8v6"/></svg><span>Simpan draft</span></button><button type="submit" name="action" value="submit" class="btn btn-sm workspace-submit-action workspace-submit-action--primary"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 3 10 14"/><path d="m21 3-7 18-4-7-7-4 18-7Z"/></svg><span>{{ $isDraft ? 'Kirim pengajuan' : ($isEdit ? 'Kirim ulang revisi' : 'Kirim ke Atasan') }}</span></button></div>
</form>
<style>
.workspace-overtime-type-section > label.form-label{display:block;margin:0 0 .75rem;position:relative;z-index:1;}
.workspace-overtime-type-section .workspace-claim-scope-grid{gap:8px;margin:0 0 1rem;}
.workspace-overtime-type-section .workspace-claim-scope-card{gap:8px;min-height:72px;padding:9px 28px 9px 9px;border-radius:10px;}
.workspace-overtime-type-section .workspace-claim-scope-icon{flex-basis:32px;height:32px;width:32px;border-radius:8px;}
.workspace-overtime-type-section .workspace-claim-scope-icon svg{height:18px;width:18px;}
.workspace-overtime-type-section .workspace-claim-scope-copy{gap:2px;}
.workspace-overtime-type-section .workspace-claim-scope-copy strong{font-size:.78rem;line-height:1.25;}
.workspace-overtime-type-section .workspace-claim-scope-copy small{font-size:.68rem;line-height:1.3;}
.workspace-overtime-employee-info > h2{color:#24527b;font-size:.82rem;font-weight:700;margin:0 0 .5rem!important;}
.workspace-overtime-employee-info > .border.rounded-3.bg-light-subtle{border-color:#dce8f4!important;border-radius:10px!important;padding:10px 12px!important;}
.workspace-overtime-employee-info > .border.rounded-3.bg-light-subtle:first-of-type{background:linear-gradient(110deg,#f2f8ff,#f8f7ff)!important;}
.workspace-overtime-employee-info > .border.rounded-3.bg-light-subtle:not(:first-of-type){position:relative;margin-top:8px!important;padding:9px 12px 9px 42px!important;}
.workspace-overtime-employee-info > .border.rounded-3.bg-light-subtle:nth-of-type(2){background:#f2f8ff!important;border-color:#d8e9fb!important;}
.workspace-overtime-employee-info > .border.rounded-3.bg-light-subtle:nth-of-type(3){background:#f7f4ff!important;border-color:#e5ddfb!important;}
.workspace-overtime-employee-info > .border.rounded-3.bg-light-subtle:not(:first-of-type)::before{align-items:center;border-radius:8px;content:"✓";display:flex;font-size:.78rem;font-weight:700;height:24px;justify-content:center;left:10px;position:absolute;top:10px;width:24px;}
.workspace-overtime-employee-info > .border.rounded-3.bg-light-subtle:nth-of-type(2)::before{background:#e1efff;color:#1474c8;content:"↗";}
.workspace-overtime-employee-info > .border.rounded-3.bg-light-subtle:nth-of-type(3)::before{background:#ede7ff;color:#7250c9;content:"✓";}
.workspace-overtime-employee-info small{font-size:.69rem;line-height:1.35;}
.workspace-overtime-employee-info strong{font-size:.8rem;line-height:1.3;}
.workspace-overtime-employee-info .text-secondary.small{margin-top:2px;}
@media(max-width:575.98px){.workspace-overtime-employee-info > .border.rounded-3.bg-light-subtle:first-of-type .row{row-gap:9px!important;}}
#overtime-form .workspace-form-section{border-bottom:0!important;padding-bottom:0!important;}
#overtime-form .col-lg-6 > .workspace-form-section:first-child{margin-bottom:.85rem!important;}
#overtime-form .workspace-form-section .form-text.mb-3{margin-bottom:.5rem!important;}
</style>
<script>
(() => {
    const form = document.getElementById('overtime-form');
    if (!form) return;

    const columns = form.querySelector('.card-body > .row')?.children;
    const left = columns?.[0];
    const right = columns?.[1];
    const details = form.querySelector('#overtime-entries')?.closest('section');
    const requestInfo = form.querySelector('#overtime-request-number')?.closest('section');
    const typeSection = form.querySelector('input[name="overtime_type"]')?.closest('section');
    const employeeSection = [...form.querySelectorAll('.workspace-form-section')]
        .find((section) => section.querySelector('h2')?.textContent.trim() === 'Informasi karyawan');

    if (!left || !right || !details || !requestInfo || !typeSection || !employeeSection) return;

    left.classList.replace('col-lg-6', 'col-lg-5');
    right.classList.replace('col-lg-6', 'col-lg-7');
    typeSection.classList.add('workspace-overtime-type-section');
    left.prepend(typeSection);
    left.prepend(requestInfo);
    right.append(details);

    const accordion = document.createElement('div');
    accordion.className = 'accordion workspace-claim-info-accordion mt-3';
    accordion.id = 'overtime-information-accordion';
    accordion.innerHTML = `<div class="accordion-item border rounded-3 overflow-hidden">
        <h2 class="accordion-header" id="overtime-information-heading">
            <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#overtime-information-content" aria-expanded="false" aria-controls="overtime-information-content">
                <span class="workspace-claim-info-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="9" cy="8" r="3" stroke="currentColor" stroke-width="1.7"/><path d="M3.5 19v-1.2A4.8 4.8 0 0 1 8.3 13h1.4a4.8 4.8 0 0 1 4.8 4.8V19M16 5.5a3 3 0 0 1 0 5.8M16.5 13.2a4.5 4.5 0 0 1 4 4.5V19" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <span>Informasi karyawan dan alur persetujuan</span>
            </button>
        </h2>
        <div id="overtime-information-content" class="accordion-collapse collapse" aria-labelledby="overtime-information-heading" data-bs-parent="#overtime-information-accordion"><div class="accordion-body p-3"></div></div>
    </div>`;
    accordion.querySelector('.accordion-body').append(employeeSection);
    employeeSection.classList.add('workspace-overtime-employee-info');
    typeSection.after(accordion);

    const choiceRow = typeSection.querySelector('input[name="overtime_type"]')?.closest('.row');
    choiceRow?.classList.add('workspace-claim-scope-grid');
    choiceRow?.querySelectorAll(':scope > .col-sm-6').forEach((column) => {
        column.style.display = 'contents';
    });
    choiceRow?.querySelectorAll('label').forEach((card) => {
        const input = card.querySelector('input[name="overtime_type"]');
        const title = card.querySelector('strong');
        const description = card.querySelector('span');
        if (!input || !title || !description) return;

        card.className = `workspace-claim-scope-card ${input.value === 'internal' ? 'is-internal' : 'is-external'}`;
        const icon = document.createElement('span');
        icon.className = 'workspace-claim-scope-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.innerHTML = input.value === 'internal'
            ? '<svg viewBox="0 0 24 24" fill="none"><path d="M3.5 10.5 12 4l8.5 6.5v9a.5.5 0 0 1-.5.5h-16a.5.5 0 0 1-.5-.5v-9Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M9 20v-6h6v6M7.5 10h.01M16.5 10h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>'
            : '<svg viewBox="0 0 24 24" fill="none"><path d="M3.5 20V6.5A1.5 1.5 0 0 1 5 5h5l2 2h7A1.5 1.5 0 0 1 20.5 8.5V20" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M3.5 11h17M8 15h3M8 18h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>';
        const copy = document.createElement('span');
        copy.className = 'workspace-claim-scope-copy';
        title.textContent = input.value === 'internal' ? 'Operasional internal' : 'External / Project';
        description.className = '';
        description.textContent = input.value === 'internal'
            ? 'Lembur untuk kegiatan internal perusahaan.'
            : 'Lembur yang terkait project atau pekerjaan eksternal.';
        const check = document.createElement('span');
        check.className = 'workspace-claim-scope-check';
        check.setAttribute('aria-hidden', 'true');
        check.textContent = '✓';
        copy.append(title, description);
        card.replaceChildren(input, icon, copy, check);
    });
})();
</script>
<template id="overtime-entry-template"><div class="border rounded-3 p-3 mb-3 overtime-entry"><div class="d-flex justify-content-between align-items-center mb-3"><span class="badge rounded-pill bg-primary-subtle text-primary">Rincian baru</span><button type="button" class="btn btn-sm btn-outline-danger remove-overtime-entry">Hapus</button></div><div class="row g-3"><div class="col-md-4"><div class="workspace-floating-field"><input type="date" data-field="work_date" max="{{ now()->format('Y-m-d') }}" class="form-control" required><label class="form-label">Tanggal <span class="text-danger">*</span></label></div></div><div class="col-md-4"><div class="workspace-floating-field"><input type="text" data-field="start_time" class="form-control" placeholder="HH:mm" data-time-picker readonly required><label class="form-label">Mulai <span class="text-danger">*</span></label></div></div><div class="col-md-4"><div class="workspace-floating-field"><input type="text" data-field="end_time" class="form-control" placeholder="HH:mm" data-time-picker readonly required><label class="form-label">Selesai <span class="text-danger">*</span></label></div></div><div class="col-12"><div class="overtime-day-type"><div class="overtime-day-type-label">Jenis hari lembur</div><div class="overtime-day-type-options"><div class="overtime-day-type-option"><input type="radio" data-field="day_type" value="workday" checked><label>Hari Kerja</label></div><div class="overtime-day-type-option"><input type="radio" data-field="day_type" value="holiday"><label>Hari Libur</label></div></div></div></div><div class="col-12"><div class="workspace-floating-field"><textarea data-field="work_description" class="form-control" rows="3" maxlength="2000" required></textarea><label class="form-label">Uraian pekerjaan <span class="text-danger">*</span></label></div></div></div></div></template>
<script>
document.addEventListener('DOMContentLoaded', () => {
 const form=document.getElementById('overtime-form'),entries=document.getElementById('overtime-entries'),tpl=document.getElementById('overtime-entry-template');let next=entries.querySelectorAll('.overtime-entry').length;
 const sync=()=>entries.querySelectorAll('.remove-overtime-entry').forEach(b=>b.disabled=entries.querySelectorAll('.overtime-entry').length===1);
 const validationSummary=document.getElementById('client-validation-summary'),validationList=validationSummary.querySelector('[data-client-validation-list]');let firstInvalid=null;
 const clearClientValidation=()=>{form.querySelectorAll('.client-validation-invalid').forEach(element=>element.classList.remove('client-validation-invalid'));form.querySelectorAll('.client-validation-message').forEach(element=>element.remove());validationList.replaceChildren();validationSummary.hidden=true;firstInvalid=null};
 const addClientError=(field,message,container=field.closest('.workspace-floating-field')||field)=>{container.classList.add('client-validation-invalid');field.classList.add('client-validation-invalid');const error=document.createElement('div');error.className='client-validation-message';error.textContent=message;container.insertAdjacentElement('afterend',error);const item=document.createElement('li');item.textContent=message;validationList.appendChild(item);if(!firstInvalid)firstInvalid=field};
 const validDate=(value)=>{if(!/^\d{4}-\d{2}-\d{2}$/.test(value))return false;const [year,month,day]=value.split('-').map(Number);const date=new Date(year,month-1,day);return date.getFullYear()===year&&date.getMonth()===month-1&&date.getDate()===day};
 const validTime=(value)=>/^(?:[01]\d|2[0-3]):[0-5]\d$/.test(value);
 const validateClient=()=>{clearClientValidation();let valid=true;const fail=(field,message,container)=>{valid=false;addClientError(field,message,container)};const overtimeType=form.querySelector('[name="overtime_type"]:checked');if(!overtimeType)fail(form.querySelector('[name="overtime_type"]'),'Jenis lembur wajib dipilih.',form.querySelector('[name="overtime_type"]')?.closest('.row')||form);if(overtimeType?.value==='external_project'){const referenceType=form.querySelector('[name="work_reference_type"]:checked');if(!referenceType)fail(form.querySelector('[name="work_reference_type"]'),'Jenis referensi pekerjaan wajib dipilih.',form.querySelector('[name="work_reference_type"]')?.closest('.d-flex')||form);if(referenceType?.value==='project'&&!form.querySelector('[name="project_id"]')?.value)fail(form.querySelector('[name="project_id"]'), 'Project wajib dipilih.',form.querySelector('[name="overtime-project-field"]')||form);if(referenceType?.value==='opportunity'&&!form.querySelector('[name="opportunity_id"]')?.value)fail(form.querySelector('[name="opportunity_id"]'),'Opportunity wajib dipilih.',form.querySelector('[name="overtime-opportunity-field"]')||form)}const overtimeEntries=entries.querySelectorAll('.overtime-entry');if(!overtimeEntries.length){fail(entries,'Minimal satu rincian lembur wajib ditambahkan.',entries)}overtimeEntries.forEach((entry,index)=>{const date=entry.querySelector('[name$="[work_date]"]'),start=entry.querySelector('[name$="[start_time]"]'),end=entry.querySelector('[name$="[end_time]"]'),description=entry.querySelector('[name$="[work_description]"]'),dayType=entry.querySelector('[name$="[day_type]"]:checked');if(!date.value)fail(date,`Rincian ${index+1}: tanggal wajib diisi.`);else if(!validDate(date.value))fail(date,`Rincian ${index+1}: tanggal tidak valid.`);else if(date.value > '{{ now()->format('Y-m-d') }}')fail(date,`Rincian ${index+1}: tanggal tidak boleh setelah hari ini.`);if(!dayType)fail(entry.querySelector('[name$="[day_type]"]'),'Jenis hari lembur wajib dipilih.',entry.querySelector('.overtime-day-type'));if(!start.value||!validTime(start.value))fail(start,`Rincian ${index+1}: jam mulai harus berformat HH:mm.`);if(!end.value||!validTime(end.value))fail(end,`Rincian ${index+1}: jam selesai harus berformat HH:mm.`);else if(start.value&&validTime(start.value)&&end.value<=start.value)fail(end,`Rincian ${index+1}: jam selesai harus setelah jam mulai. Lembur lintas tengah malam tidak diperbolehkan.`);if(!description.value.trim())fail(description,`Rincian ${index+1}: uraian pekerjaan wajib diisi.`);else if(description.value.trim().length>2000)fail(description,`Rincian ${index+1}: uraian pekerjaan maksimal 2.000 karakter.`)});if(!valid)return false;return true};
 form.addEventListener('submit',event=>{if(!validateClient()){event.preventDefault();validationSummary.hidden=false;validationSummary.scrollIntoView({behavior:'smooth',block:'center'});firstInvalid?.focus()}});
 const formatTime24=(field)=>{const digits=field.value.replace(/\D/g,'').slice(0,4);field.value=digits.length>2?`${digits.slice(0,2)}:${digits.slice(2)}`:digits};
 const timePicker=document.createElement('div');
 timePicker.className='workspace-time-picker-popup';
 timePicker.hidden=true;
 timePicker.setAttribute('role','dialog');
 timePicker.setAttribute('aria-label','Pilih waktu lembur');
 timePicker.innerHTML='<strong data-time-title>Pilih waktu</strong><label class="workspace-time-picker-column">Jam<select data-time-hour aria-label="Jam" size="6"></select></label><label class="workspace-time-picker-column">Menit<select data-time-minute aria-label="Menit" size="6"></select></label><div class="workspace-time-picker-actions"><button type="button" class="btn btn-outline-secondary" data-time-cancel>Batal</button><button type="button" class="btn btn-primary" data-time-apply>OK</button><button type="button" class="btn btn-sm btn-outline-secondary" data-time-close>Tutup</button></div>';
 document.body.appendChild(timePicker);
 const hourSelect=timePicker.querySelector('[data-time-hour]'),minuteSelect=timePicker.querySelector('[data-time-minute]');
 for(let hour=0;hour<24;hour++){const option=document.createElement('option');option.value=String(hour).padStart(2,'0');option.textContent=option.value;hourSelect.appendChild(option)}
 for(let minute=0;minute<60;minute++){const option=document.createElement('option');option.value=String(minute).padStart(2,'0');option.textContent=option.value;minuteSelect.appendChild(option)}
 let activeTimeField=null,mobileTimeDialog=false,pendingTime='00:00',timeBackdrop=null;
 const closeTimePicker=()=>{timePicker.hidden=true;timePicker.classList.remove('workspace-time-picker-dialog');timeBackdrop?.remove();timeBackdrop=null;document.body.classList.remove('workspace-leave-date-dialog-open');activeTimeField=null};
 const commitTime=()=>{if(!activeTimeField)return;activeTimeField.value=pendingTime;activeTimeField.dispatchEvent(new Event('input',{bubbles:true}));activeTimeField.dispatchEvent(new Event('change',{bubbles:true}));closeTimePicker()};
 const updateTimeField=()=>{pendingTime=`${hourSelect.value}:${minuteSelect.value}`;if(activeTimeField&&!mobileTimeDialog){activeTimeField.value=pendingTime;activeTimeField.dispatchEvent(new Event('input',{bubbles:true}));activeTimeField.dispatchEvent(new Event('change',{bubbles:true}))}};
 const openTimePicker=(field)=>{closeTimePicker();activeTimeField=field;mobileTimeDialog=window.matchMedia('(max-width: 767.98px)').matches;const [hour='00',minute='00']=(field.value||'00:00').split(':');hourSelect.value=hour;minuteSelect.value=minute;pendingTime=`${hourSelect.value}:${minuteSelect.value}`;hourSelect.size=mobileTimeDialog?5:6;minuteSelect.size=mobileTimeDialog?5:6;timePicker.querySelector('[data-time-title]').textContent=field.name.endsWith('[start_time]')?'Pilih jam mulai':'Pilih jam selesai';timePicker.classList.toggle('workspace-time-picker-dialog',mobileTimeDialog);timePicker.hidden=false;if(mobileTimeDialog){timeBackdrop=document.createElement('div');timeBackdrop.className='workspace-time-picker-backdrop';timeBackdrop.addEventListener('click',closeTimePicker);document.body.append(timeBackdrop);document.body.classList.add('workspace-leave-date-dialog-open');timePicker.querySelector('[data-time-cancel]').focus()}else{const rect=field.getBoundingClientRect();const top=rect.bottom+4+132+48>window.innerHeight?rect.top-184:rect.bottom+4;timePicker.style.top=`${Math.max(8,top)}px`;timePicker.style.left=`${Math.min(Math.max(8,rect.left),window.innerWidth-timePicker.offsetWidth-8)}px`}};
 hourSelect.addEventListener('change',updateTimeField);minuteSelect.addEventListener('change',updateTimeField);
 timePicker.querySelector('[data-time-cancel]').addEventListener('click',closeTimePicker);
 timePicker.querySelector('[data-time-apply]').addEventListener('click',commitTime);
 timePicker.querySelector('[data-time-close]').addEventListener('click',closeTimePicker);
 document.getElementById('overtime-form').addEventListener('focusin',event=>{if(event.target.matches('[data-time-picker]'))openTimePicker(event.target)});
 document.addEventListener('mousedown',event=>{if(activeTimeField&&!mobileTimeDialog&&!event.target.closest('.workspace-time-picker-popup')&&event.target!==activeTimeField)closeTimePicker()});
 document.addEventListener('keydown',event=>{if(event.key==='Escape'&&activeTimeField)closeTimePicker()});
 document.getElementById('overtime-form').addEventListener('input',event=>{if(event.target.matches('[data-time-24]'))formatTime24(event.target)});
 document.getElementById('add-overtime-entry').addEventListener('click',()=>{const n=tpl.content.cloneNode(true);n.querySelectorAll('[data-field]').forEach(f=>{const suffix=f.type==='radio'?`-${f.value}`:'';const id=`entry-${next}-${f.dataset.field}${suffix}`;f.id=id;f.name=`entries[${next}][${f.dataset.field}]`;f.nextElementSibling?.setAttribute('for',id)});entries.appendChild(n);next++;sync()});
 entries.addEventListener('click',e=>{const b=e.target.closest('.remove-overtime-entry');if(b&&entries.querySelectorAll('.overtime-entry').length>1){b.closest('.overtime-entry').remove();sync()}});
 const referenceField=document.getElementById('overtime-reference-field'),projectField=document.getElementById('overtime-project-field'),opportunityField=document.getElementById('overtime-opportunity-field'),project=document.getElementById('overtime-project'),opportunity=document.getElementById('overtime-opportunity'),summary=document.getElementById('overtime-reference-summary');
 const closePickers=()=>document.querySelectorAll('.reference-picker-menu').forEach(menu=>{menu.classList.remove('is-open');menu.hidden=true;menu.style.removeProperty('top');menu.style.removeProperty('left');menu.style.removeProperty('width')});
 document.querySelectorAll('[data-reference-picker]').forEach(picker=>{const toggle=picker.querySelector('[data-bs-toggle="dropdown"]'),menu=picker.querySelector('.dropdown-menu');if(!toggle||!menu)return;toggle.removeAttribute('data-bs-toggle');toggle.removeAttribute('data-bs-auto-close');toggle.setAttribute('aria-expanded','false');menu.classList.add('reference-picker-menu');menu.dataset.referenceKind=picker.dataset.referencePicker;menu.hidden=true;toggle.addEventListener('click',event=>{event.preventDefault();event.stopPropagation();const open=menu.classList.contains('is-open');closePickers();if(!open){const rect=toggle.getBoundingClientRect();const viewportWidth=document.documentElement.clientWidth;const width=Math.min(Math.max(rect.width,620),Math.max(280,viewportWidth-32));if(menu.parentElement!==document.body)document.body.appendChild(menu);menu.style.setProperty('min-width','0','important');menu.style.setProperty('position','fixed','important');menu.style.setProperty('top',`${Math.min(rect.bottom+4,window.innerHeight-24)}px`,'important');menu.style.setProperty('left',`${Math.max(16,Math.min(rect.left,viewportWidth-width-16))}px`,'important');menu.style.setProperty('width',`${width}px`,'important');menu.style.maxHeight=`${Math.max(180,window.innerHeight-rect.bottom-32)}px`;menu.hidden=false;menu.classList.add('is-open');toggle.setAttribute('aria-expanded','true')}})});
 document.addEventListener('click',event=>{if(!event.target.closest('[data-reference-picker]')&&!event.target.closest('.reference-picker-menu'))closePickers()});
 const renderSummary=(choice)=>{if(!choice){summary.hidden=true;return}summary.hidden=false;summary.querySelector('[data-reference-summary-name]').textContent=choice.dataset.referenceName;const badges=summary.querySelector('[data-reference-summary-badges]');badges.replaceChildren();const classification=choice.dataset.referenceClassification;if(classification){const classificationBadge=document.createElement('span');classificationBadge.className='badge rounded-pill '+({Sales:'text-bg-success',Dibatalkan:'text-bg-danger',Lost:'text-bg-warning text-dark',Diabaikan:'text-bg-secondary',Project:'text-bg-primary'}[classification]||'text-bg-primary');classificationBadge.textContent=classification;badges.appendChild(classificationBadge)}if(choice.dataset.referenceStage){const stageBadge=document.createElement('span');stageBadge.className='badge rounded-pill text-bg-light';stageBadge.textContent='Stage: '+choice.dataset.referenceStage;badges.appendChild(stageBadge)}if(choice.dataset.referenceClosing){const closingBadge=document.createElement('span');closingBadge.className='badge rounded-pill text-bg-secondary';closingBadge.textContent='Closing: '+choice.dataset.referenceClosing;badges.appendChild(closingBadge)}summary.querySelector('[data-reference-summary-client]').textContent='Client: '+choice.dataset.referenceClient;summary.querySelector('[data-reference-summary-contact]').textContent='Kontak: '+choice.dataset.referenceContact};
 const selectChoice=(choice)=>{const kind=choice.dataset.referenceKind;const input=kind==='project'?project:opportunity;const picker=document.querySelector('[data-reference-picker="'+kind+'"]');if(!input||!picker)return;input.value=choice.dataset.referenceValue;picker.querySelector('[data-reference-label]').textContent=choice.dataset.referenceName;document.querySelectorAll('[data-reference-choice][data-reference-kind="'+kind+'"]').forEach(button=>{button.classList.toggle('active',button===choice);button.closest('[data-reference-row]')?.classList.toggle('is-selected',button===choice)});renderSummary(choice);closePickers()};
 document.getElementById('overtime-form').addEventListener('click',event=>{const choice=event.target.closest('[data-reference-choice]');if(!choice)return;event.preventDefault();event.stopPropagation();selectChoice(choice)});
 document.querySelectorAll('[data-reference-row]').forEach(row=>row.addEventListener('click',event=>{if(event.target.closest('button'))return;const choice=row.querySelector('[data-reference-choice]');if(choice)selectChoice(choice)}));
 document.querySelectorAll('[data-reference-search]').forEach(search=>search.addEventListener('input',()=>{const term=search.value.trim().toLowerCase();document.querySelectorAll('[data-reference-row][data-reference-kind="'+search.dataset.referenceSearch+'"]').forEach(row=>{row.hidden=term!==''&&!row.dataset.referenceSearchText.includes(term)})}));
 const restoreChoice=()=>{const reference=document.querySelector('[name="work_reference_type"]:checked')?.value;const value=reference==='project'?project.value:reference==='opportunity'?opportunity.value:'';const choice=[...document.querySelectorAll('[data-reference-choice][data-reference-kind="'+reference+'"]')].find(button=>button.dataset.referenceValue===value);if(choice){document.querySelector('[data-reference-picker="'+reference+'"] [data-reference-label]').textContent=choice.dataset.referenceName;choice.classList.add('active')}renderSummary(choice)};
 const opportunityOwners=JSON.parse(document.getElementById('overtime-opportunity-metadata')?.textContent||'{}');
 const normalizeReferencePicker=(field,kind)=>{const row=field?.querySelector(':scope > .row');if(!row)return;const primary=row.querySelector(':scope > .col-md-5');const search=row.querySelector(':scope > .col-md-7')||primary?.querySelector(':scope > .col-md-7');const picker=primary?.querySelector('[data-reference-picker]');const menu=picker?.querySelector('.dropdown-menu');if(search&&menu){const searchBox=search.querySelector('.input-group');if(searchBox){searchBox.classList.add('reference-picker-search');menu.prepend(searchBox)}search.remove()}const help=row.querySelector(':scope > .form-text');if(help)field.appendChild(help);if(menu){const table=menu.querySelector('table');const head=table?.tHead?.rows[0];if(kind==='project'&&head&&!head.querySelector('[data-contact-column]')){const th=document.createElement('th');th.dataset.contactColumn='';th.textContent='Kontak';head.insertBefore(th,head.lastElementChild);table.querySelectorAll('tbody tr[data-reference-row]').forEach(tr=>{const td=document.createElement('td');td.textContent=tr.querySelector('[data-reference-choice]')?.dataset.referenceContact||'—';tr.insertBefore(td,tr.lastElementChild)})}if(kind==='opportunity'&&head&&!head.querySelector('[data-owner-column]')){const th=document.createElement('th');th.dataset.ownerColumn='';th.textContent='Perusahaan pemilik';head.insertBefore(th,head.children[1]||null);table.querySelectorAll('tbody tr[data-reference-row]').forEach(tr=>{const choice=tr.querySelector('[data-reference-choice]');const td=document.createElement('td');td.textContent=opportunityOwners[choice?.dataset.referenceValue]||'—';tr.insertBefore(td,tr.children[1]||null)})}}row.classList.add('reference-picker-row');};
 if(opportunityField&&referenceField&&opportunityField.parentElement!==referenceField)referenceField.appendChild(opportunityField);
 normalizeReferencePicker(projectField,'project');normalizeReferencePicker(opportunityField,'opportunity');
 const reorderOpportunityColumns=()=>{const table=document.querySelector('[data-reference-picker="opportunity"] table');const head=table?.tHead?.rows[0];if(!table||!head)return;const order=[0,1,3,2,4,5];const move=(parent)=>{const cells=[...parent.children];order.forEach(index=>{if(cells[index])parent.appendChild(cells[index])})};move(head);table.querySelectorAll('tbody tr[data-reference-row]').forEach(move)};reorderOpportunityColumns();
 const locationField=document.getElementById('overtime-location')?.closest('.workspace-floating-field');if(locationField&&referenceField?.parentElement&&locationField.parentElement!==referenceField.parentElement)referenceField.after(locationField);
 const setVisible=(element,visible)=>{if(!element)return;if(visible){element.removeAttribute('hidden');element.style.setProperty('display','block','important')}else{element.setAttribute('hidden','hidden');element.style.setProperty('display','none','important')}};
 const syncReference=()=>{const ext=document.querySelector('[name="overtime_type"]:checked')?.value==='external_project';const reference=document.querySelector('[name="work_reference_type"]:checked')?.value||'none';setVisible(referenceField,ext);setVisible(projectField,ext&&reference==='project');setVisible(opportunityField,ext&&reference==='opportunity');project.disabled=!ext||reference!=='project';opportunity.disabled=!ext||reference!=='opportunity';if(!ext||reference!=='project')project.value='';if(!ext||reference!=='opportunity')opportunity.value='';restoreChoice()};
 document.querySelectorAll('[name="overtime_type"], [name="work_reference_type"]').forEach(r=>r.addEventListener('change',syncReference));document.getElementById('overtime-form').addEventListener('change',event=>{if(event.target.matches('[name="overtime_type"],[name="work_reference_type"]'))syncReference()});syncReference();window.setTimeout(syncReference,0);sync();
});
</script>
@endsection

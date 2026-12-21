@php($editing = isset($announcement))
@php($bodyValue = app(\App\Modules\Core\Application\Services\AnnouncementBodySanitizer::class)->sanitize((string) old('body', $announcement->body ?? '')))
@extends('layouts.app', ['title' => $editing ? 'Ubah Pengumuman' : 'Buat Pengumuman'])
@section('content')
<div class="d-flex justify-content-between align-items-end gap-3 mb-4"><div><div class="text-uppercase text-secondary small fw-semibold mb-2">Core & Pengaturan</div><h1 class="h3 mb-1">{{ $editing ? 'Ubah pengumuman' : 'Buat pengumuman' }}</h1><p class="text-secondary mb-0">Atur sasaran dan jadwal tayang untuk pengguna.</p></div><a href="{{ route('workspace.settings.announcements') }}" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold shadow-sm">Kembali</a></div>
<form method="POST" action="{{ $editing ? route('workspace.settings.announcements.update',$announcement) : route('workspace.settings.announcements.store') }}" class="workspace-announcement-form" data-announcement-form data-workspace-announcement-form novalidate>
@csrf @if($editing) @method('PUT') @endif
<div class="card border-0 shadow-sm"><div class="card-body p-3 p-lg-4"><div class="row g-4">
<section class="col-12 col-lg-6" aria-labelledby="announcement-content-heading"><h2 id="announcement-content-heading" class="h6 fw-semibold mb-3">Konten Pengumuman</h2><div class="row g-3">
<div class="col-12"><div class="workspace-floating-field"><input class="form-control @error('title') is-invalid @enderror" name="title" value="{{ old('title',$announcement->title ?? '') }}" placeholder=" " maxlength="180" required><label class="form-label">Judul</label><div class="invalid-feedback">@error('title'){{ $message }}@else Judul wajib diisi, maksimal 180 karakter.@enderror</div></div></div>
<div class="col-12"><div class="workspace-announcement-editor-field"><label for="announcement-body" class="form-label">Isi pengumuman</label><textarea id="announcement-body" class="form-control workspace-richtext-editor workspace-announcement-richtext-editor @error('body') is-invalid @enderror" name="body" rows="8" maxlength="12000" required>{{ $bodyValue }}</textarea><div class="invalid-feedback @error('body') d-block @enderror">@error('body'){{ $message }}@else Isi pengumuman wajib berisi teks.@enderror</div></div></div>
<div class="col-12"><div class="workspace-floating-field"><input class="form-control @error('action_url') is-invalid @enderror" type="url" name="action_url" value="{{ old('action_url',$announcement->action_url ?? '') }}" placeholder=" " maxlength="2048"><label class="form-label">Tautan tindakan (opsional)</label><div class="invalid-feedback">@error('action_url'){{ $message }}@else Masukkan tautan HTTP/HTTPS yang valid.@enderror</div></div></div>
<div class="col-12"><div class="workspace-floating-field"><input class="form-control @error('action_label') is-invalid @enderror" name="action_label" value="{{ old('action_label',$announcement->action_label ?? '') }}" placeholder=" " maxlength="80"><label class="form-label">Label tombol tautan</label><div class="invalid-feedback">@error('action_label'){{ $message }}@else Isi label jika tautan tindakan digunakan.@enderror</div></div></div>
</div></section>
<section class="col-12 col-lg-6" aria-labelledby="announcement-audience-heading"><h2 id="announcement-audience-heading" class="h6 fw-semibold mb-3">Sasaran &amp; Jadwal</h2><div class="row g-3">
@include('modules.core.partials.announcements-targets')
<div class="col-12 col-md-6"><div class="workspace-floating-field"><select class="form-select @error('priority') is-invalid @enderror" name="priority">@foreach(['normal'=>'Normal','important'=>'Penting'] as $key=>$label)<option value="{{ $key }}" @selected(old('priority',$announcement->priority ?? 'normal')===$key)>{{ $label }}</option>@endforeach</select><label class="form-label">Prioritas</label><div class="invalid-feedback">@error('priority'){{ $message }}@enderror</div></div></div>
<div class="col-12 col-md-6"><div class="workspace-floating-field"><select class="form-select @error('status') is-invalid @enderror" name="status">@foreach(['draft'=>'Simpan sebagai draft','published'=>'Terbitkan sesuai jadwal'] as $key=>$label)<option value="{{ $key }}" @selected(old('status',$announcement->status ?? 'draft')===$key)>{{ $label }}</option>@endforeach</select><label class="form-label">Status</label><div class="invalid-feedback">@error('status'){{ $message }}@enderror</div></div></div>
<div class="col-12 col-md-6"><div class="workspace-floating-field"><input class="form-control @error('starts_at') is-invalid @enderror" type="datetime-local" name="starts_at" value="{{ old('starts_at',isset($announcement)?$announcement->starts_at->timezone(config('app.timezone'))->format('Y-m-d\\TH:i'):now()->format('Y-m-d\\TH:i')) }}" required><label class="form-label">Mulai tayang</label><div class="invalid-feedback">@error('starts_at'){{ $message }}@else Waktu mulai wajib diisi.@enderror</div></div></div>
<div class="col-12 col-md-6"><div class="workspace-floating-field"><input class="form-control @error('ends_at') is-invalid @enderror" type="datetime-local" name="ends_at" value="{{ old('ends_at',isset($announcement)?$announcement->ends_at?->timezone(config('app.timezone'))->format('Y-m-d\\TH:i'):'') }}"><label class="form-label">Berakhir (opsional)</label><div class="invalid-feedback">@error('ends_at'){{ $message }}@else Waktu berakhir harus setelah waktu mulai.@enderror</div></div></div>
<div class="col-12"><p class="small text-secondary mb-0">Zona waktu: {{ config('app.timezone') }}. Pengumuman terbit tampil otomatis saat jadwal mulai dan hilang setelah jadwal berakhir.</p></div>
</div></section>
</div></div><div class="card-footer bg-white d-flex justify-content-end gap-2"><a class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold" href="{{ route('workspace.settings.announcements') }}">Batal</a><button class="btn btn-sm btn-primary rounded-3 fw-semibold shadow-sm d-inline-flex align-items-center gap-2 px-3" type="submit"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h12l3 3v13H4V4z"/><path d="M8 4v6h8V4M8 20v-6h8v6"/></svg>{{ $editing ? 'Simpan perubahan' : 'Simpan pengumuman' }}</button></div></div>
</form>
@push('scripts')
<script>
document.querySelectorAll('[data-announcement-form]').forEach((form) => {
    const scopeControls = [...form.querySelectorAll('[data-announcement-scope]')];
    const targetGroups = [...form.querySelectorAll('[data-scope-target]')];

    const syncScopeTargets = () => targetGroups.forEach((group) => {
        const scope = form.elements[group.dataset.scopeField];
        const active = scope?.value === group.dataset.scopeValue;
        group.hidden = !active;
        group.querySelectorAll('[data-dropdown-item]').forEach((input) => {
            input.disabled = !active;
            if (active) input.name = group.dataset.inputName;
            else input.removeAttribute('name');
        });
    });

    scopeControls.forEach((control) => control.addEventListener('change', syncScopeTargets));
    syncScopeTargets();

    form.addEventListener('submit', (event) => {
        form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach((feedback) => feedback.classList.remove('d-block'));

        let first = null;
        const invalid = (field) => {
            field.classList.add('is-invalid');
            first ??= field;
        };
        const title = form.elements.title;
        const body = form.elements.body;
        const start = form.elements.starts_at;
        const end = form.elements.ends_at;
        const url = form.elements.action_url;
        const label = form.elements.action_label;
        const bodyEditor = window.jQuery?.fn?.summernote && window.jQuery(body).next('.note-editor').length;
        const bodyHtml = bodyEditor ? window.jQuery(body).summernote('code') : body.value;
        body.value = bodyHtml;
        const bodyText = new DOMParser().parseFromString(bodyHtml, 'text/html').body.textContent.trim();

        if (!title.value.trim() || title.value.length > 180) invalid(title);
        if (!bodyText || bodyHtml.length > 12000) invalid(body);
        scopeControls.forEach((scope) => {
            if (!scope.value) invalid(scope);
        });
        targetGroups.forEach((group) => {
            const scope = form.elements[group.dataset.scopeField];
            if (scope?.value === group.dataset.scopeValue && !group.querySelector('[data-dropdown-item]:checked')) {
                invalid(group.querySelector('.workspace-dropdown-trigger') || scope);
            }
        });

        if (!start.value) invalid(start);
        if (end.value && start.value && end.value <= start.value) invalid(end);
        if (Boolean(url.value) !== Boolean(label.value.trim())) {
            invalid(url);
            invalid(label);
        }
        if (url.value && (!/^https?:\/\//i.test(url.value) || url.value.length > 2048)) invalid(url);
        if (label.value.length > 80) invalid(label);

        if (first) {
            event.preventDefault();
            if (first === body && bodyEditor) window.jQuery(body).next('.note-editor').find('.note-editable').trigger('focus');
            else first.focus();
            first.closest('.workspace-floating-field, .workspace-announcement-editor-field')?.querySelector('.invalid-feedback')?.classList.add('d-block');
        }
    });
});
</script>
@endpush
@endsection

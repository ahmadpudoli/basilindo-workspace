@extends('layouts.app', ['title' => 'Identitas aplikasi'])
@section('content')
<div class="mb-4"><div class="text-uppercase text-secondary small fw-semibold mb-2">Core · Pengaturan</div><h1 class="h3 mb-1">Identitas aplikasi</h1><p class="text-secondary mb-0">Atur nama brand dan logo yang tampil di seluruh Workspace.</p></div>
@if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
<div class="workspace-table-card p-4">
    <form method="POST" action="{{ route('workspace.settings.branding.update') }}" enctype="multipart/form-data" data-client-validation="branding">
        @csrf @method('PUT')
        <div class="row g-4 align-items-start">
            <div class="col-lg-7">
                <div class="workspace-floating-field mb-3"><input class="form-control @error('brand_name') is-invalid @enderror" id="brand_name" name="brand_name" value="{{ old('brand_name', $brandName) }}" minlength="2" maxlength="40" required aria-describedby="brandNameError"><label class="form-label" for="brand_name">Nama brand</label><div class="invalid-feedback" id="brandNameError">@error('brand_name'){{ $message }}@else Masukkan 2–40 karakter: huruf, angka, spasi, titik, tanda hubung, atau &.@enderror</div></div>
                <div class="form-text mb-4">Kata <strong>Workspace</strong> akan selalu ditambahkan sebagai bagian tetap nama aplikasi.</div>
                <div class="mb-3"><label class="form-label fw-semibold" for="logo">Logo aplikasi</label><input class="form-control @error('logo') is-invalid @enderror" type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp" aria-describedby="logoHelp logoError"><div class="form-text" id="logoHelp">PNG, JPEG, atau WebP. Maksimal 2 MB. Logo otomatis diolah untuk navbar, favicon, ikon aplikasi, dan loading. Kosongkan jika tidak ingin mengganti logo.</div><div class="invalid-feedback" id="logoError">@error('logo'){{ $message }}@else Pilih gambar PNG, JPEG, atau WebP dengan ukuran maksimal 2 MB.@enderror</div></div>
                <button class="btn btn-primary" type="submit">Simpan identitas</button>
            </div>
            <div class="col-lg-5"><div class="border rounded-3 p-4 bg-light"><div class="small text-uppercase text-secondary fw-semibold mb-3">Pratinjau</div><div class="d-flex align-items-center gap-3"><img data-branding-logo-preview src="{{ $logoUrl }}" alt="Logo {{ $brandName }}" width="48" height="48" style="object-fit:contain"><span><strong class="d-block" data-branding-name-preview>{{ $brandName }}</strong><small class="text-secondary">Workspace</small></span></div><div class="mt-3 small text-secondary">Logo otomatis disiapkan dalam ukuran navbar, favicon, PWA, dan indikator loading.</div></div></div>
        </div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-client-validation]');
    if (!form) return;
    const name = form.querySelector('#brand_name');
    const logo = form.querySelector('#logo');
    const nameError = form.querySelector('#brandNameError');
    const logoError = form.querySelector('#logoError');
    const namePreview = form.querySelector('[data-branding-name-preview]');
    const logoPreview = form.querySelector('[data-branding-logo-preview]');
    const supportedTypes = ['image/png', 'image/jpeg', 'image/webp'];
    const validateName = () => {
        const valid = /^[\p{L}\p{N}][\p{L}\p{N} .&'-]{1,39}$/u.test(name.value.trim());
        name.setCustomValidity(valid ? '' : 'Nama brand harus 2–40 karakter dan hanya berisi huruf, angka, spasi, titik, tanda hubung, atau &.');
        name.classList.toggle('is-invalid', !valid);
        nameError.textContent = name.validationMessage || 'Nama brand tidak valid.';
        namePreview.textContent = name.value.trim() || 'Nama brand';
        return valid;
    };
    const validateLogo = () => {
        const file = logo.files?.[0];
        const valid = !file || (supportedTypes.includes(file.type) && file.size <= 2097152);
        logo.setCustomValidity(valid ? '' : 'Pilih gambar PNG, JPEG, atau WebP dengan ukuran maksimal 2 MB.');
        logo.classList.toggle('is-invalid', !valid);
        logoError.textContent = logo.validationMessage || 'Pilih gambar PNG, JPEG, atau WebP dengan ukuran maksimal 2 MB.';
        if (file && valid) {
            const reader = new FileReader();
            reader.onload = () => { logoPreview.src = reader.result; };
            reader.readAsDataURL(file);
        }
        return valid;
    };
    name.addEventListener('input', validateName);
    logo.addEventListener('change', validateLogo);
    form.addEventListener('submit', (event) => {
        if (!validateName() || !validateLogo()) {
            event.preventDefault();
            form.reportValidity();
        }
    });
});
</script>
@endsection

@extends('layouts.app', ['title' => 'Master Wilayah'])
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div><div class="text-uppercase text-secondary small fw-semibold mb-2">Pengaturan HRIS · Master data</div><h1 class="h3 mb-1">Master wilayah Indonesia</h1><p class="text-secondary mb-0">Kelola wilayah, alias historis, dan kode pos. Kode provinsi/kabupaten mengikuti sumber 2025.</p></div><a href="{{ route('workspace.settings.hris') }}" class="btn btn-outline-secondary">Pengaturan HRIS</a></div>
@if(session('status'))<div class="alert alert-success workspace-feedback" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-danger workspace-form-feedback-panel" role="alert"><strong>Perubahan belum disimpan.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

@can('manage_hris_regions')<section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h6 mb-3">{{ $editing ? 'Ubah nama wilayah' : 'Tambah wilayah manual' }}</h2>
        @if($editing)
            <form method="POST" action="{{ route('workspace.settings.hris.regions.update', $editing) }}" data-client-validation="region-master-edit">@csrf @method('PUT')
                <div class="row g-3 align-items-end">
                    <div class="col-md-3"><div class="workspace-floating-field"><input class="form-control" value="{{ $editing->code }}" readonly><label class="form-label">Kode wilayah</label></div></div>
                    <div class="col-md-3"><div class="workspace-floating-field"><input class="form-control" value="{{ ['province' => 'Provinsi', 'city' => 'Kabupaten/Kota', 'district' => 'Kecamatan', 'village' => 'Desa/Kelurahan'][$editing->level] }}" readonly><label class="form-label">Tingkat wilayah</label></div></div>
                    <div class="col-md-4"><div class="workspace-floating-field"><input class="form-control" name="name" maxlength="150" required value="{{ old('name', $editing->name) }}"><label class="form-label">Nama wilayah</label></div></div>
                    <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary">Simpan</button><a class="btn btn-outline-secondary" href="{{ route('workspace.settings.hris.regions') }}">Batal</a></div>
                </div>
                @if($editing->level === 'village')
                    <div class="row g-3 mt-1"><div class="col-md-6"><div class="workspace-floating-field"><input class="form-control" name="postal_codes" maxlength="1000" placeholder="Pisahkan dengan koma"><label class="form-label">Tambah kode pos</label></div></div><div class="col-md-6 form-text align-self-center">Kode pos tersimpan tidak dihapus saat nama wilayah diubah.</div></div>
                @endif
            </form>
            @if($editing->level === 'village' && $editing->postalCodes->isNotEmpty())<div class="table-responsive mt-3"><table class="table table-sm align-middle mb-0"><thead><tr><th>Kode pos</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody>@foreach($editing->postalCodes->sortBy('postal_code') as $postal)<tr><td class="font-monospace">{{ $postal->postal_code }}</td><td>{{ $postal->is_active ? 'Aktif' : 'Nonaktif' }}</td><td class="text-end">@if($postal->is_active)<form method="POST" action="{{ route('workspace.settings.hris.region-postal-codes.archive', $postal) }}" class="d-inline" data-confirm="Kode pos dinonaktifkan dan tidak tersedia untuk pilihan alamat baru. Lanjutkan?" data-confirm-action="Nonaktifkan">@csrf @method('PATCH')<button type="submit" class="btn btn-sm btn-outline-secondary">Nonaktifkan</button></form>@else<form method="POST" action="{{ route('workspace.settings.hris.region-postal-codes.restore', $postal) }}" class="d-inline">@csrf @method('PATCH')<button type="submit" class="btn btn-sm btn-outline-success">Aktifkan</button></form>@endif</td></tr>@endforeach</tbody></table></div>@endif
        @else
            <form method="POST" action="{{ route('workspace.settings.hris.regions.store') }}" data-client-validation="region-master-create">@csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-2"><div class="workspace-floating-field"><select class="form-select" name="level" id="region-level" required><option value="">Pilih tingkat</option><option value="province">Provinsi</option><option value="city">Kabupaten/Kota</option><option value="district">Kecamatan</option><option value="village">Desa/Kelurahan</option></select><label class="form-label">Tingkat wilayah</label></div></div>
                    <div class="col-md-2"><div class="workspace-floating-field"><input class="form-control font-monospace" name="code" maxlength="20" required placeholder="Contoh: 32.01"><label class="form-label">Kode wilayah</label></div></div>
                    <div class="col-md-2"><div class="workspace-floating-field"><input class="form-control" name="parent_code" maxlength="20" placeholder="Kosong untuk provinsi"><label class="form-label">Kode wilayah induk</label></div></div>
                    <div class="col-md-3"><div class="workspace-floating-field"><input class="form-control" name="name" maxlength="150" required><label class="form-label">Nama wilayah</label></div></div>
                    <div class="col-md-3"><div class="workspace-floating-field"><input class="form-control" name="postal_codes" maxlength="1000" placeholder="Pisahkan dengan koma"><label class="form-label">Kode pos (desa/kelurahan)</label></div></div>
                    <div class="col-12 d-flex justify-content-end"><button class="btn btn-primary">Tambah wilayah</button></div>
                </div>
                <div class="form-text mt-2">Kode induk mengikuti tingkat di atasnya. Untuk data banyak, gunakan perintah impor Artisan yang tercantum di dokumentasi fitur.</div>
            </form>
        @endif
    </div>
</section>
@endcan

<form method="GET" action="{{ route('workspace.settings.hris.regions') }}" class="card card-body border-0 shadow-sm mb-3 workspace-list-filter-form" data-workspace-ajax-table data-workspace-ajax-filter data-client-validation="hris-region-list" data-table-key="hris-regions" data-table-label="master wilayah">
    <div class="row g-3 align-items-end">
        <div class="col-md-4"><div class="workspace-floating-field"><input class="form-control" name="q" maxlength="120" value="{{ request('q') }}" placeholder="Nama, alias, atau kode"><label class="form-label">Cari wilayah</label></div></div>
        <div class="col-md-2"><div class="workspace-floating-field"><select class="form-select" name="level"><option value="">Semua tingkat</option>@foreach(['province' => 'Provinsi', 'city' => 'Kabupaten/Kota', 'district' => 'Kecamatan', 'village' => 'Desa/Kelurahan'] as $value => $label)<option value="{{ $value }}" @selected($level === $value)>{{ $label }}</option>@endforeach</select><label class="form-label">Tingkat</label></div></div>
        <div class="col-md-2"><div class="workspace-floating-field"><input class="form-control font-monospace" name="parent_code" value="{{ request('parent_code') }}" maxlength="20" placeholder="Contoh: 32.01"><label class="form-label">Kode wilayah induk</label></div></div>
        <div class="col-md-2"><div class="workspace-floating-field"><select class="form-select" name="status"><option value="active" @selected($status === 'active')>Aktif</option><option value="inactive" @selected($status === 'inactive')>Nonaktif</option><option value="all" @selected($status === 'all')>Semua</option></select><label class="form-label">Status</label></div></div>
        <div class="col-md-2"><div class="workspace-floating-field"><select class="form-select" name="per_page">@foreach([10,25,50,100] as $size)<option value="{{ $size }}" @selected($perPage === $size)>{{ $size }} / halaman</option>@endforeach</select><label class="form-label">Baris</label></div></div>
        <div class="col-12"><div class="workspace-filter-actions"><a href="{{ route('workspace.settings.hris.regions') }}" data-workspace-ajax-reset class="btn btn-outline-secondary">Reset</a><button class="btn btn-primary" type="submit">Terapkan</button></div><div class="alert alert-danger d-none mt-3" data-workspace-ajax-error role="alert"></div></div>
    </div>
</form>
<div class="workspace-table-card workspace-table-card--hris-regions" data-workspace-ajax-table-container data-table-owner="hris-regions">
    @include('modules.partials.hris-region-master-table')
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('form[data-client-validation^="region-master"]').forEach((form) => form.addEventListener('submit', (event) => {
    form.querySelectorAll('.client-validation-error').forEach((node) => node.remove());
    form.querySelectorAll('.is-invalid').forEach((node) => node.classList.remove('is-invalid'));
    let first = null;
    form.querySelectorAll('[required]').forEach((field) => { if (!field.value.trim()) { field.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Field ini wajib diisi.'; field.closest('.workspace-floating-field')?.append(error); first ||= field; } });
    if (form.dataset.clientValidation === 'region-master-create') {
        const code=form.elements.code; const level=form.elements.level.value; const patterns={province:/^\d{2}$/,city:/^\d{2}\.\d{2}$/,district:/^\d{2}\.\d{2}\.\d{2}$/,village:/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/};
        if (code.value && !patterns[level]?.test(code.value.trim())) { code.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Format kode wilayah tidak sesuai tingkat yang dipilih.'; code.closest('.workspace-floating-field')?.append(error); first ||= code; }
        const parent=form.elements.parent_code; if (level==='province' && parent.value.trim()) { parent.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Provinsi tidak memiliki kode induk.'; parent.closest('.workspace-floating-field')?.append(error); first ||= parent; }
        if (level!=='province' && (!parent.value.trim() || (code.value && !code.value.startsWith(`${parent.value.trim()}.`)))) { parent.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Kode induk wajib diisi dan harus sesuai prefix kode wilayah.'; parent.closest('.workspace-floating-field')?.append(error); first ||= parent; }
        const postals=form.elements.postal_codes; const postalItems=postals.value.split(/[\s,;]+/).filter(Boolean); if (postalItems.length && level!=='village') { postals.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Kode pos hanya dapat ditambahkan pada desa/kelurahan.'; postals.closest('.workspace-floating-field')?.append(error); first ||= postals; } else if (postalItems.some((item)=>!/^\d{5,6}$/.test(item))) { postals.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Setiap kode pos harus terdiri dari 5 atau 6 digit.'; postals.closest('.workspace-floating-field')?.append(error); first ||= postals; }
    } else {
        const name=form.elements.name; if (name.value.trim().length > 150) { name.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Nama wilayah maksimal 150 karakter.'; name.closest('.workspace-floating-field')?.append(error); first ||= name; }
        const postal=form.elements.postal_codes; if (postal && postal.value.trim()) { const items=postal.value.split(/[\s,;]+/).filter(Boolean); if (items.some((item)=>!/^\d{5,6}$/.test(item))) { postal.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Setiap kode pos harus terdiri dari 5 atau 6 digit.'; postal.closest('.workspace-floating-field')?.append(error); first ||= postal; } }
    }
    if (first) { event.preventDefault(); first.focus(); }
}));
</script>
@endpush

@extends('layouts.app', ['title' => 'Master Wilayah'])
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div><div class="text-uppercase text-secondary small fw-semibold mb-2">Pengaturan HRIS · Master data</div><h1 class="h3 mb-1">Master wilayah Indonesia</h1><p class="text-secondary mb-0">Kelola wilayah, alias historis, dan kode pos. Kode provinsi/kabupaten mengikuti sumber 2025.</p></div><a href="{{ route('workspace.settings.hris') }}" class="btn btn-sm btn-outline-secondary">Pengaturan HRIS</a></div>
@if($errors->any())<div class="alert alert-danger workspace-form-feedback-panel" role="alert"><strong>Perubahan belum disimpan.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

@can('manage_hris_regions')<section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h6 mb-3">{{ $editing ? 'Ubah nama wilayah' : 'Tambah wilayah manual' }}</h2>
        @if($editing)
            @php($codeSegments = explode('.', $editing->code))
            @php($codeSuffix = array_pop($codeSegments))
            @php($codePrefix = $editing->parent_code ? $editing->parent_code.'.' : '')
            @php($codeLength = $editing->level === 'village' ? 4 : 2)
            <form method="POST" action="{{ route('workspace.settings.hris.regions.update', $editing) }}" data-client-validation="region-master-edit" data-region-edit-code-prefix="{{ $codePrefix }}" data-region-edit-code-length="{{ $codeLength }}">@csrf @method('PUT')<input type="hidden" name="level" value="{{ $editing->level }}"><input type="hidden" name="parent_code" value="{{ $editing->parent_code }}">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-sm-6 col-xl-3"><div class="workspace-floating-field"><div class="input-group workspace-region-code-group"><span class="input-group-text workspace-region-code-prefix">{{ $codePrefix ?: 'Kode provinsi' }}</span><input class="form-control" data-region-edit-code-suffix maxlength="{{ $codeLength }}" value="{{ old('code_suffix', $codeSuffix) }}" required inputmode="numeric" autocomplete="off"><input type="hidden" name="code" value="{{ old('code', $editing->code) }}"></div><label class="form-label">Kode wilayah</label></div><div class="form-text">Prefix parent dikunci; isi {{ $codeLength }} angka sesuai tingkat wilayah.</div></div>
                    <div class="col-12 col-sm-6 col-xl-3"><div class="workspace-floating-field"><input class="form-control" value="{{ ['province' => 'Provinsi', 'city' => 'Kabupaten/Kota', 'district' => 'Kecamatan', 'village' => 'Desa/Kelurahan'][$editing->level] }}" readonly><label class="form-label">Tingkat wilayah</label></div></div>
                    <div class="col-12 col-sm-6 col-xl-4"><div class="workspace-floating-field"><input class="form-control" name="name" maxlength="150" required value="{{ old('name', $editing->name) }}"><label class="form-label">Nama wilayah</label></div></div>
                    <div class="col-12 col-sm-6 col-xl-2 d-flex gap-2"><button class="btn btn-primary">Simpan</button><a class="btn btn-outline-secondary" href="{{ route('workspace.settings.hris.regions') }}">Batal</a></div>
                </div>
                @if($editing->parent_path)
                    <section class="hris-region-edit-parent mt-3" aria-label="Hierarki wilayah induk">
                        <div class="hris-region-edit-parent-heading">Wilayah induk <span>Hierarki hingga tingkat Provinsi</span></div>
                        <div class="hris-region-edit-parent-path">
                            @foreach($editing->parent_path as $ancestor)
                                <div class="hris-region-parent-item"><span class="badge rounded-pill text-bg-light hris-region-parent-level">{{ ['province' => 'Provinsi', 'city' => 'Kabupaten/Kota', 'district' => 'Kecamatan', 'village' => 'Desa/Kelurahan'][$ancestor['level']] ?? $ancestor['level'] }}</span><span class="hris-region-parent-name">{{ $ancestor['name'] }}</span></div>
                            @endforeach
                        </div>
                    </section>
                @endif
                @if($editing->level === 'village')
                    <div class="row g-3 mt-1"><div class="col-md-6"><div class="workspace-floating-field"><input class="form-control" name="postal_codes" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" placeholder="Contoh: 12345"><label class="form-label">Tambah kode pos</label></div></div><div class="col-md-6 form-text align-self-center">Masukkan satu kode pos yang terdiri dari tepat 5 angka. Kode pos tersimpan tidak dihapus saat nama wilayah diubah.</div></div>
                @endif
            </form>
            @if($editing->level === 'village' && $editing->postalCodes->isNotEmpty())<div class="table-responsive mt-3"><table class="table table-sm align-middle mb-0"><thead><tr><th>Kode pos</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody>@foreach($editing->postalCodes->sortBy('postal_code') as $postal)<tr><td>{{ $postal->postal_code }}</td><td>{{ $postal->is_active ? 'Aktif' : 'Nonaktif' }}</td><td class="text-end">@if($postal->is_active)<form method="POST" action="{{ route('workspace.settings.hris.region-postal-codes.archive', $postal) }}" class="d-inline" data-confirm="Kode pos dinonaktifkan dan tidak tersedia untuk pilihan alamat baru. Lanjutkan?" data-confirm-action="Nonaktifkan">@csrf @method('PATCH')<button type="submit" class="btn btn-sm btn-outline-secondary">Nonaktifkan</button></form>@else<form method="POST" action="{{ route('workspace.settings.hris.region-postal-codes.restore', $postal) }}" class="d-inline">@csrf @method('PATCH')<button type="submit" class="btn btn-sm btn-outline-success">Aktifkan</button></form>@endif</td></tr>@endforeach</tbody></table></div>@endif
        @else
            <form method="POST" action="{{ route('workspace.settings.hris.regions.store') }}" data-client-validation="region-master-create">@csrf
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-sm-6 col-xl-2"><div class="workspace-floating-field"><select class="form-select" name="level" id="region-level" required><option value="">Pilih tingkat</option><option value="province">Provinsi</option><option value="city">Kabupaten/Kota</option><option value="district">Kecamatan</option><option value="village">Desa/Kelurahan</option></select><label class="form-label">Tingkat wilayah</label></div></div>
                    <input type="hidden" name="parent_code">
                    <div class="col-12 col-sm-6 col-xl-2" data-region-parent-select="province" hidden><div class="workspace-floating-field"><select class="form-select" data-region-parent-level="province"><option value="">Pilih provinsi</option>@foreach($provinces as $province)<option value="{{ $province->code }}">{{ $province->name }}</option>@endforeach</select><label class="form-label">Provinsi induk</label></div></div>
                    <div class="col-12 col-sm-6 col-xl-2" data-region-parent-select="city" hidden><div class="workspace-floating-field"><select class="form-select" data-region-parent-level="city" disabled><option value="">Pilih kabupaten/kota</option></select><label class="form-label">Kabupaten/kota induk</label></div></div>
                    <div class="col-12 col-sm-6 col-xl-2" data-region-parent-select="district" hidden><div class="workspace-floating-field"><select class="form-select" data-region-parent-level="district" disabled><option value="">Pilih kecamatan</option></select><label class="form-label">Kecamatan induk</label></div></div>
                    <div class="col-12 col-sm-6 col-xl-2"><div class="workspace-floating-field"><div class="input-group workspace-region-code-group"><span class="input-group-text workspace-region-code-prefix" data-region-code-prefix hidden></span><input class="form-control" data-region-code-suffix maxlength="2" required placeholder="2 angka" inputmode="numeric" autocomplete="off" aria-describedby="region-code-prefix-help"></div><input type="hidden" name="code"><label class="form-label">Kode wilayah</label></div><div id="region-code-prefix-help" class="form-text">Prefix berwarna berasal dari parent; isi segmen angkanya.</div></div>
                    <div class="col-12 col-sm-6 col-xl-3"><div class="workspace-floating-field"><input class="form-control" name="name" maxlength="150" required><label class="form-label">Nama wilayah</label></div></div>
                    <div class="col-12 col-sm-6 col-xl-3" data-region-postal-field hidden><div class="workspace-floating-field"><input class="form-control" name="postal_codes" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" placeholder="Contoh: 12345" disabled><label class="form-label">Kode pos (desa/kelurahan)</label></div></div>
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
        <div class="col-md-2"><div class="workspace-floating-field"><input class="form-control" name="parent_code" value="{{ request('parent_code') }}" maxlength="20" placeholder="Contoh: 32.01"><label class="form-label">Kode wilayah induk</label></div></div>
        <div class="col-md-2"><div class="workspace-floating-field"><select class="form-select" name="status"><option value="active" @selected($status === 'active')>Aktif</option><option value="inactive" @selected($status === 'inactive')>Nonaktif</option><option value="all" @selected($status === 'all')>Semua</option></select><label class="form-label">Status</label></div></div>
        <div class="col-md-2"><div class="workspace-floating-field"><select class="form-select" name="per_page">@foreach([10,25,50,100] as $size)<option value="{{ $size }}" @selected($perPage === $size)>{{ $size }} / halaman</option>@endforeach</select><label class="form-label">Baris</label></div></div>
        <div class="col-12"><div class="workspace-filter-actions workspace-filter-actions--spaced"><a href="{{ route('workspace.settings.hris.regions', ['status' => 'active', 'per_page' => 10, 'sort' => 'code', 'direction' => 'asc']) }}" data-workspace-ajax-reset class="btn btn-sm btn-outline-secondary">Reset</a><button class="btn btn-sm btn-primary workspace-filter-apply" type="submit">Terapkan</button></div><div class="alert alert-danger d-none mt-3" data-workspace-ajax-error role="alert"></div></div>
    </div>
</form>
<div class="workspace-table-card workspace-table-card--hris-regions" data-workspace-ajax-table-container data-table-owner="hris-regions">
    @include('modules.partials.hris-region-master-table')
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('input[name="postal_codes"]').forEach((input) => input.addEventListener('input', () => {
    input.value=input.value.replace(/[^0-9]/g,'').slice(0,5);
}));
document.querySelectorAll('form[data-client-validation="region-master-edit"]').forEach((form) => {
    const suffix=form.querySelector('[data-region-edit-code-suffix]');
    const code=form.elements.code;
    const syncCode=()=>{
        const length=Number(form.dataset.regionEditCodeLength||2);
        suffix.value=suffix.value.replace(/[^0-9]/g,'').slice(0,length);
        code.value=`${form.dataset.regionEditCodePrefix||''}${suffix.value}`;
    };
    suffix.addEventListener('input',syncCode);
    syncCode();
});
document.querySelectorAll('form[data-client-validation="region-master-create"]').forEach((form) => {
    const level=form.elements.level;
    const postal=form.elements.postal_codes;
    const field=postal.closest('[data-region-postal-field]');
    const code=form.elements.code;
    const codeSuffix=form.querySelector('[data-region-code-suffix]');
    const codePrefixLabel=form.querySelector('[data-region-code-prefix]');
    const parentCode=form.elements.parent_code;
    const parentSelects=Object.fromEntries(['province','city','district'].map((name)=>[name,form.querySelector(`[data-region-parent-level="${name}"]`)]));
    const parentFields=Object.fromEntries(['province','city','district'].map((name)=>[name,form.querySelector(`[data-region-parent-select="${name}"]`)]));
    const childrenUrl=@json(route('workspace.hris.regions.children'));
    const options={city:'Pilih kabupaten/kota',district:'Pilih kecamatan'};
    const fillSelect=(select,rows,label)=>{
        select.replaceChildren(new Option(label,''),...rows.map((row)=>new Option(row.name,row.code)));
        select.value='';
    };
    const updateParentCode=()=>{
        const selectedLevel=level.value;
        const suffixLength=selectedLevel==='village'?4:2;
        const parent=selectedLevel==='city'?parentSelects.province.value:selectedLevel==='district'?parentSelects.city.value:selectedLevel==='village'?parentSelects.district.value:'';
        parentCode.value=parent;
        const waitingForParent=!selectedLevel||(['city','district','village'].includes(selectedLevel)&&!parent);
        codePrefixLabel.textContent=parent?`${parent}.`:selectedLevel?'Pilih parent':'Pilih tingkat';
        codePrefixLabel.hidden=false;
        codePrefixLabel.classList.toggle('is-pending',waitingForParent);
        codeSuffix.hidden=waitingForParent;
        codeSuffix.disabled=waitingForParent;
        codeSuffix.maxLength=suffixLength;
        codeSuffix.pattern=`[0-9]{${suffixLength}}`;
        codeSuffix.placeholder=`${suffixLength} angka`;
        codeSuffix.value=codeSuffix.value.replace(/[^0-9]/g,'').slice(0,suffixLength);
        code.value=parent?`${parent}.${codeSuffix.value}`:selectedLevel==='province'?codeSuffix.value:'';
    };
    const resetSelect=(select,label)=>{fillSelect(select,[],label);select.disabled=true;};
    const fetchChildren=async(parent,select,label)=>{
        resetSelect(select,label);
        if(!parent)return;
        const url=new URL(childrenUrl,window.location.origin);url.searchParams.set('parent_code',parent);
        const response=await fetch(url,{headers:{Accept:'application/json'},credentials:'same-origin'});
        if(!response.ok)throw new Error('Pilihan wilayah induk tidak dapat dimuat.');
        fillSelect(select,(await response.json()).data||[],label);select.disabled=false;
    };
    const syncParentSelectors=async()=>{
        const selectedLevel=level.value;
        const visible={province:['city','district','village'].includes(selectedLevel),city:['district','village'].includes(selectedLevel),district:selectedLevel==='village'};
        Object.entries(parentFields).forEach(([name,wrapper])=>{wrapper.hidden=!visible[name];});
        parentSelects.province.disabled=!visible.province;
        if(!visible.province)parentSelects.province.value='';
        if(!visible.city)resetSelect(parentSelects.city,options.city);
        if(!visible.district)resetSelect(parentSelects.district,options.district);
        if(visible.city&&parentSelects.province.value&&parentSelects.city.options.length<=1){
            try{await fetchChildren(parentSelects.province.value,parentSelects.city,options.city);}catch(error){window.dispatchEvent(new CustomEvent('workspace:feedback',{detail:{type:'error',message:error.message}}));}
        }
        if(visible.district&&parentSelects.city.value&&parentSelects.district.options.length<=1){
            try{await fetchChildren(parentSelects.city.value,parentSelects.district,options.district);}catch(error){window.dispatchEvent(new CustomEvent('workspace:feedback',{detail:{type:'error',message:error.message}}));}
        }
        updateParentCode();
    };
    parentSelects.province.addEventListener('change',async()=>{
        codeSuffix.value='';
        resetSelect(parentSelects.city,options.city);resetSelect(parentSelects.district,options.district);
        if(['district','village'].includes(level.value))try{await fetchChildren(parentSelects.province.value,parentSelects.city,options.city);}catch(error){window.dispatchEvent(new CustomEvent('workspace:feedback',{detail:{type:'error',message:error.message}}));}
        updateParentCode();
    });
    parentSelects.city.addEventListener('change',async()=>{
        codeSuffix.value='';
        resetSelect(parentSelects.district,options.district);
        if(level.value==='village')try{await fetchChildren(parentSelects.city.value,parentSelects.district,options.district);}catch(error){window.dispatchEvent(new CustomEvent('workspace:feedback',{detail:{type:'error',message:error.message}}));}
        updateParentCode();
    });
    parentSelects.district.addEventListener('change',()=>{codeSuffix.value='';updateParentCode();});
    level.addEventListener('change',()=>{codeSuffix.value='';syncParentSelectors();});
    codeSuffix.addEventListener('input',()=>{
        const suffixLength=level.value==='village'?4:2;
        codeSuffix.value=codeSuffix.value.replace(/[^0-9]/g,'').slice(0,suffixLength);
        const parent=parentCode.value;
        code.value=parent?`${parent}.${codeSuffix.value}`:level.value==='province'?codeSuffix.value:'';
    });
    syncParentSelectors();
    const syncPostalField=()=>{
        const isVillage=level.value==='village';
        field.hidden=!isVillage;
        postal.disabled=!isVillage;
        if(!isVillage)postal.value='';
    };
    level.addEventListener('change',syncPostalField);
    syncPostalField();
});
document.querySelectorAll('form[data-client-validation^="region-master"]').forEach((form) => form.addEventListener('submit', (event) => {
    form.querySelectorAll('.client-validation-error').forEach((node) => node.remove());
    form.querySelectorAll('.is-invalid').forEach((node) => node.classList.remove('is-invalid'));
    let first = null;
    form.querySelectorAll('[required]').forEach((field) => { if (!field.disabled && !field.value.trim()) { field.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Field ini wajib diisi.'; field.closest('.workspace-floating-field')?.append(error); first ||= field; } });
    if (form.dataset.clientValidation === 'region-master-create') {
        const code=form.elements.code; const codeInput=form.querySelector('[data-region-code-suffix]'); const level=form.elements.level.value; const patterns={province:/^\d{2}$/,city:/^\d{2}\.\d{2}$/,district:/^\d{2}\.\d{2}\.\d{2}$/,village:/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/};
        if (code.value && !patterns[level]?.test(code.value.trim())) { codeInput.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Format kode wilayah tidak sesuai tingkat yang dipilih.'; codeInput.closest('.workspace-floating-field')?.append(error); first ||= codeInput; }
        const parent=form.elements.parent_code; const parentName=level==='city'?'province':level==='district'?'city':level==='village'?'district':null; const parentInput=parentName?form.querySelector(`[data-region-parent-level="${parentName}"]`):null;
        if (level!=='province' && (!parent.value.trim() || (code.value && !code.value.startsWith(`${parent.value.trim()}.`)))) { parentInput?.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Pilih induk wilayah sesuai tingkat sebelum mengisi kode.'; parentInput?.closest('.workspace-floating-field')?.append(error); first ||= parentInput; }
        const postals=form.elements.postal_codes; if (postals.value.trim() && level!=='village') { postals.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Kode pos hanya dapat ditambahkan pada desa/kelurahan.'; postals.closest('.workspace-floating-field')?.append(error); first ||= postals; } else if (postals.value.trim() && !/^[0-9]{5}$/.test(postals.value)) { postals.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Kode pos harus berisi tepat 5 angka tanpa karakter lain.'; postals.closest('.workspace-floating-field')?.append(error); first ||= postals; }
    } else {
        const editSuffix=form.querySelector('[data-region-edit-code-suffix]');
        if(editSuffix){const expected=Number(form.dataset.regionEditCodeLength||2);if(!new RegExp(`^\\d{${expected}}$`).test(editSuffix.value)){editSuffix.classList.add('is-invalid');const error=document.createElement('div');error.className='invalid-feedback d-block client-validation-error';error.textContent=`Kode wilayah harus terdiri dari tepat ${expected} angka.`;editSuffix.closest('.workspace-floating-field')?.append(error);first ||= editSuffix;}}
        const name=form.elements.name; if (name.value.trim().length > 150) { name.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Nama wilayah maksimal 150 karakter.'; name.closest('.workspace-floating-field')?.append(error); first ||= name; }
        const postal=form.elements.postal_codes; if (postal && postal.value.trim() && !/^[0-9]{5}$/.test(postal.value)) { postal.classList.add('is-invalid'); const error=document.createElement('div'); error.className='invalid-feedback d-block client-validation-error'; error.textContent='Kode pos harus berisi tepat 5 angka tanpa karakter lain.'; postal.closest('.workspace-floating-field')?.append(error); first ||= postal; }
    }
    if (first) { event.preventDefault(); first.focus(); }
}));
</script>
@endpush

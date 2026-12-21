@extends('layouts.app', ['title' => 'Biodata Karyawan'])

@section('content')
<style>
.hris-biodata-page{--bio-ink:#20334d;--bio-muted:#718198;--bio-line:#e5ebf2}.hris-biodata-hero{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:.75rem;padding:.9rem 1.15rem;border:1px solid #dceaf2;border-radius:.95rem;background:linear-gradient(112deg,#f0f6ff 0%,#f2faf9 100%)}.hris-biodata-eyebrow{color:#597b98;font-size:.64rem;font-weight:750;letter-spacing:.12em}.hris-biodata-title{margin:.15rem 0;color:var(--bio-ink);font-size:1.45rem;font-weight:750;letter-spacing:-.035em}.hris-biodata-copy{margin:0;color:var(--bio-muted);font-size:.82rem}.hris-biodata-hero-mark{display:grid;width:42px;height:42px;place-items:center;border:1px solid #d3e7f2;border-radius:13px;background:linear-gradient(145deg,#fff,#e3f3f5);color:#26799a}.hris-biodata-hero-mark svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}.hris-biodata-panel{overflow:hidden;margin-bottom:.75rem;border:1px solid var(--bio-line);border-radius:.9rem;background:#fff;box-shadow:0 5px 16px rgba(26,48,72,.035)}.hris-biodata-panel-head{display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.7rem 1rem;border-bottom:1px solid #edf1f5}.hris-biodata-panel-title{margin:0;color:var(--bio-ink);font-size:.86rem;font-weight:750}.hris-biodata-panel-note{color:#8492a3;font-size:.7rem}.hris-biodata-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.5rem;padding:.75rem}.hris-biodata-field{min-width:0;padding:.55rem .7rem;border:1px solid #edf1f5;border-radius:.65rem;background:linear-gradient(145deg,#fff,#f9fbfd)}.hris-biodata-label{display:block;margin-bottom:.15rem;color:#8390a0;font-size:.64rem;font-weight:700;letter-spacing:.055em;text-transform:uppercase}.hris-biodata-value{display:block;overflow:hidden;color:#263a53;font-size:.82rem;font-weight:650;text-overflow:ellipsis;white-space:nowrap}.hris-biodata-value.is-primary{color:#176ba4}.hris-biodata-status{display:inline-flex;align-items:center;gap:.35rem;padding:.16rem .48rem;border-radius:999px;background:#e8f7f0;color:#26815f;font-size:.69rem;font-weight:700}.hris-biodata-status:before{width:6px;height:6px;border-radius:50%;background:#38a87a;content:""}.hris-biodata-tree-wrap{padding:.65rem}.hris-biodata-page .workspace-org-tree-root{padding:9px;border-radius:.75rem;background:linear-gradient(135deg,#f8fbff,#f1f8fb)}.hris-biodata-page .workspace-org-node{gap:8px;margin:4px 0;padding:7px 9px;border-radius:10px;box-shadow:0 2px 7px rgba(31,65,92,.035);min-width:0}.hris-biodata-page .workspace-org-node-main{gap:2px}.hris-biodata-page .workspace-org-node-main strong{font-size:.82rem}.hris-biodata-page .workspace-org-node small{font-size:.69rem;gap:6px}.hris-biodata-page .workspace-org-avatar{flex-basis:32px;width:32px;height:32px;border-radius:9px;font-size:.68rem}.hris-biodata-page .workspace-org-children{margin-left:14px;padding-left:12px}.hris-biodata-page .workspace-org-node.is-current{background:linear-gradient(105deg,#e6f3ff,#f0faff);border-color:#a8d7f5;border-left-color:#1682c7;box-shadow:0 3px 10px rgba(13,117,199,.09)}.hris-biodata-page .workspace-org-current-badge{padding:2px 7px;font-size:.66rem}.hris-biodata-page .workspace-org-expand-label{opacity:1;color:#5b8db0}.hris-biodata-page .workspace-org-branch>summary:focus-visible{outline:2px solid #1682c7;outline-offset:2px}.hris-biodata-page .workspace-org-branch>summary::before{flex-basis:9px;font-size:.72rem}@media(max-width:767.98px){.hris-biodata-hero{padding:.75rem .85rem}.hris-biodata-title{font-size:1.25rem}.hris-biodata-copy{font-size:.76rem}.hris-biodata-hero-mark{width:36px;height:36px}.hris-biodata-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:.4rem;padding:.55rem}.hris-biodata-field{padding:.48rem .55rem}.hris-biodata-value{font-size:.77rem}.hris-biodata-tree-wrap{padding:.45rem}.hris-biodata-page .workspace-org-children{margin-left:8px;padding-left:8px}.hris-biodata-page .workspace-org-node{gap:6px;padding:6px 7px}.hris-biodata-page .workspace-org-node small{gap:2px 6px}.hris-biodata-page .workspace-org-node-number{font-size:.65rem}}@media(max-width:380px){.hris-biodata-grid{grid-template-columns:1fr}.hris-biodata-panel-note{font-size:.64rem}}
</style>
<style>
.hris-biodata-grid{gap:0;padding:.25rem .7rem}.hris-biodata-field{position:relative;padding:.62rem .8rem;border:0;border-radius:0;background:transparent;transition:background-color .16s ease}.hris-biodata-field:hover{background:linear-gradient(100deg,rgba(237,245,251,.55),rgba(242,249,248,.35))}.hris-biodata-label{margin-bottom:.12rem;color:#8a98a9;font-size:.62rem;letter-spacing:.075em}.hris-biodata-value{color:#33465d;font-weight:600}.hris-biodata-value.is-primary{color:#28739e}.hris-biodata-status{background:#edf8f3;color:#39856a}.hris-biodata-field:not(:nth-child(3n)){border-right:1px solid #eff2f5}.hris-biodata-field:nth-child(-n+3){border-bottom:1px solid #eff2f5}@media(max-width:767.98px){.hris-biodata-grid{padding:.2rem .4rem}.hris-biodata-field{padding:.52rem .58rem}.hris-biodata-field:not(:nth-child(3n)){border-right:0}.hris-biodata-field:nth-child(-n+4){border-bottom:1px solid #eff2f5}.hris-biodata-field:nth-child(2n+1){border-right:1px solid #eff2f5}}@media(max-width:380px){.hris-biodata-field:nth-child(-n+5){border-bottom:1px solid #eff2f5}.hris-biodata-field:nth-child(2n+1){border-right:0}}
.hris-biodata-page .workspace-org-tree-root{overflow-x:auto;padding:.35rem .8rem;border:0;border-radius:0;background:transparent}.hris-biodata-page .workspace-org-node{gap:8px;margin:1px 0;padding:6px 5px;border:0;border-left:2px solid transparent;border-radius:0;background:transparent;box-shadow:none;transition:background-color .15s ease}.hris-biodata-page .workspace-org-branch>summary:hover{border-color:transparent;border-left-color:#91c8e6;background:rgba(230,243,251,.42);box-shadow:none;transform:none}.hris-biodata-page .workspace-org-node.is-current{border:0;border-left:2px solid #1682c7;border-radius:0;background:transparent;box-shadow:none}.hris-biodata-page .workspace-org-node.is-current .workspace-org-node-main strong{color:#176da4}.hris-biodata-page .workspace-org-children{border-left:1px solid #d9e8f1;margin-left:15px;padding-left:11px}.hris-biodata-page .workspace-org-current-badge{background:#e5f4fb;color:#24739b}.hris-biodata-page .workspace-org-avatar{background:linear-gradient(145deg,#edf5ff,#e9f7f5);border-color:#dceaf2;color:#3378a2}.hris-biodata-page .workspace-org-branch>summary:focus-visible{outline:2px solid #6bb3d8;outline-offset:1px;border-radius:5px}@media(max-width:767.98px){.hris-biodata-page .workspace-org-tree-root{padding:.25rem .4rem}.hris-biodata-page .workspace-org-children{margin-left:9px;padding-left:8px}.hris-biodata-page .workspace-org-node{gap:6px;padding:5px 3px}}
</style>
<main class="hris-biodata-page">
    <header class="hris-biodata-hero">
        <div><div class="hris-biodata-eyebrow">PROFIL HRIS</div><h1 class="hris-biodata-title">Biodata</h1><p class="hris-biodata-copy">Informasi pribadi dan posisi Anda dalam struktur organisasi.</p></div>
        <span class="hris-biodata-hero-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.2"/><path d="M5.5 20c.5-3.6 2.7-5.5 6.5-5.5s6 1.9 6.5 5.5M19 8h3M20.5 6.5v3"/></svg></span>
    </header>

    <section class="hris-biodata-panel" aria-labelledby="hris-biodata-heading">
        <div class="hris-biodata-panel-head"><h2 class="hris-biodata-panel-title" id="hris-biodata-heading">Biodata saya</h2><span class="hris-biodata-panel-note">Terhubung ke akun Workspace Anda</span></div>
        <div class="hris-biodata-grid">
            <div class="hris-biodata-field"><span class="hris-biodata-label">Nama</span><span class="hris-biodata-value is-primary">{{ $employee->full_name }}</span></div>
            <div class="hris-biodata-field"><span class="hris-biodata-label">NIP</span><span class="hris-biodata-value">{{ $employee->employee_number ?: '—' }}</span></div>
            <div class="hris-biodata-field"><span class="hris-biodata-label">Perusahaan</span><span class="hris-biodata-value">{{ $employee->company?->name ?? '-' }}</span></div>
            <div class="hris-biodata-field"><span class="hris-biodata-label">Jabatan</span><span class="hris-biodata-value">{{ $employee->job_title ?? 'Belum diatur' }}</span></div>
            <div class="hris-biodata-field"><span class="hris-biodata-label">Tanggal mulai</span><span class="hris-biodata-value">{{ $employee->hire_date?->format('d/m/Y') ?? '-' }}</span></div>
            <div class="hris-biodata-field"><span class="hris-biodata-label">Status</span><span class="hris-biodata-status">{{ ['active' => 'Aktif', 'inactive' => 'Nonaktif', 'archived' => 'Diarsipkan'][$employee->status] ?? ucfirst($employee->status) }}</span></div>
        </div>
    </section>

    <section class="hris-biodata-panel" aria-labelledby="hris-org-heading">
        <div class="hris-biodata-panel-head"><h2 class="hris-biodata-panel-title" id="hris-personal-contact-heading">Data pribadi dan domisili</h2><span class="hris-biodata-panel-note">Perubahan hanya terlihat pada profil Anda</span></div>
        <div class="p-3 p-md-4">
            <form method="POST" action="{{ route('workspace.hris.biodata.update') }}" data-client-validation="hris-profile" novalidate>
                @csrf @method('PUT')
                <p class="hris-biodata-required-hint"><span class="workspace-required-indicator" aria-hidden="true">*</span> wajib diisi setelah kelompok kontak darurat atau domisili mulai dilengkapi.</p>
                <div class="row g-3">
                    <div class="col-md-6"><div class="workspace-floating-field"><input class="form-control" name="phone" type="tel" inputmode="numeric" maxlength="14" pattern="08[0-9]{8,12}" placeholder="08xxxxxxxxxx" value="{{ old('phone', $employee->phone) }}" autocomplete="tel-national"><label class="form-label">Nomor HP</label></div>@error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><div class="workspace-floating-field"><input class="form-control" name="emergency_contact_name" maxlength="150" value="{{ old('emergency_contact_name', $employee->emergency_contact_name) }}"><label class="form-label">Nama kontak darurat <span class="workspace-required-indicator" data-required-indicator="emergency_contact_name" aria-hidden="true" hidden>*</span></label></div>@error('emergency_contact_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><div class="workspace-floating-field"><input class="form-control" name="emergency_contact_phone" type="tel" inputmode="numeric" maxlength="14" pattern="08[0-9]{8,12}" placeholder="08xxxxxxxxxx" value="{{ old('emergency_contact_phone', $employee->emergency_contact_phone) }}" autocomplete="tel-national"><label class="form-label">Nomor HP kontak darurat <span class="workspace-required-indicator" data-required-indicator="emergency_contact_phone" aria-hidden="true" hidden>*</span></label></div>@error('emergency_contact_phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><div class="workspace-floating-field"><input class="form-control" name="emergency_contact_relationship" maxlength="80" value="{{ old('emergency_contact_relationship', $employee->emergency_contact_relationship) }}" placeholder="Contoh: pasangan, orang tua"><label class="form-label">Hubungan <span class="workspace-required-indicator" data-required-indicator="emergency_contact_relationship" aria-hidden="true" hidden>*</span></label></div>@error('emergency_contact_relationship')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                    <div class="col-12"><div class="workspace-floating-field"><textarea class="form-control" name="address_line" rows="2" maxlength="2000" placeholder="Nama jalan, nomor rumah, RT/RW, kompleks">{{ old('address_line', $employee->address_line) }}</textarea><label class="form-label">Alamat lengkap <span class="workspace-required-indicator" data-required-indicator="address_line" aria-hidden="true" hidden>*</span></label></div>@error('address_line')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6 col-xl-3"><div class="workspace-floating-field"><select class="form-select" name="province_code" data-region-level="province"><option value="">Pilih provinsi</option>@foreach($provinces as $region)<option value="{{ $region->code }}" @selected(old('province_code', $employee->province_code) === $region->code)>{{ $region->name }}</option>@endforeach</select><label class="form-label">Provinsi <span class="workspace-required-indicator" data-required-indicator="province_code" aria-hidden="true" hidden>*</span></label></div>@error('province_code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6 col-xl-3"><div class="workspace-floating-field"><select class="form-select" name="city_code" data-region-level="city" data-selected="{{ old('city_code', $employee->city_code) }}"><option value="">Pilih kabupaten/kota</option></select><label class="form-label">Kabupaten/kota <span class="workspace-required-indicator" data-required-indicator="city_code" aria-hidden="true" hidden>*</span></label></div>@error('city_code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6 col-xl-3"><div class="workspace-floating-field"><select class="form-select" name="district_code" data-region-level="district" data-selected="{{ old('district_code', $employee->district_code) }}"><option value="">Pilih kecamatan</option></select><label class="form-label">Kecamatan <span class="workspace-required-indicator" data-required-indicator="district_code" aria-hidden="true" hidden>*</span></label></div>@error('district_code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6 col-xl-3"><div class="workspace-floating-field"><select class="form-select" name="village_code" data-region-level="village" data-selected="{{ old('village_code', $employee->village_code) }}"><option value="">Pilih desa/kelurahan</option></select><label class="form-label">Desa/kelurahan <span class="workspace-required-indicator" data-required-indicator="village_code" aria-hidden="true" hidden>*</span></label></div>@error('village_code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6 col-xl-3"><div class="workspace-floating-field"><select class="form-select" name="postal_code" data-region-postal data-selected="{{ old('postal_code', $employee->postal_code) }}"><option value="">Pilih kode pos</option></select><label class="form-label">Kode pos</label></div>@error('postal_code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                    <div class="col-12 d-flex justify-content-end"><button type="submit" class="btn btn-primary">Simpan data pribadi</button></div>
                </div>
            </form>
        </div>
    </section>

    <section class="hris-biodata-panel" aria-labelledby="hris-org-heading">
        <div class="hris-biodata-panel-head"><h2 class="hris-biodata-panel-title" id="hris-org-heading">Posisi dalam organisasi</h2><span class="hris-biodata-panel-note">Pilih nama untuk buka/tutup cabang</span></div>
        <div class="hris-biodata-tree-wrap"><div class="workspace-org-tree workspace-org-tree-root">@include('modules.partials.hris-employee-org-tree', ['node' => $organizationTree])</div></div>
    </section>
</main>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.querySelector('form[data-client-validation="hris-profile"]');
    if (!form) return;
    const emergencyNames=['emergency_contact_name','emergency_contact_phone','emergency_contact_relationship'];
    ['phone','emergency_contact_phone'].forEach((name)=>{
        const input=form.elements.namedItem(name);
        if(!input)return;
        input.addEventListener('input',()=>{
            const before=input.value;
            const caret=input.selectionStart??before.length;
            const digits=before.replace(/[^0-9]/g,'').slice(0,14);
            const nextCaret=Math.min(before.slice(0,caret).replace(/[^0-9]/g,'').length,digits.length);
            if(before!==digits){input.value=digits;input.setSelectionRange(nextCaret,nextCaret);}
        });
    });
    const regionNames=['province_code','city_code','district_code','village_code'];
    const syncRequiredIndicators=()=>{
        const emergencyRequired=emergencyNames.some((name)=>Boolean(form.elements.namedItem(name)?.value.trim()));
        const regionRequired=Boolean(form.elements.namedItem('address_line')?.value.trim())||regionNames.some((name)=>Boolean(form.elements.namedItem(name)?.value));
        const syncFields=(names,required)=>names.forEach((name)=>{
            const field=form.elements.namedItem(name);
            const marker=form.querySelector(`[data-required-indicator="${name}"]`);
            if(marker)marker.hidden=!required;
            if(field){field.required=required;field.setAttribute('aria-required',String(required));}
        });
        syncFields(emergencyNames,emergencyRequired);
        syncFields([...regionNames,'address_line'],regionRequired);
    };
    form.addEventListener('input',syncRequiredIndicators); form.addEventListener('change',syncRequiredIndicators); syncRequiredIndicators();
    const selects = Object.fromEntries(['province','city','district','village'].map((level) => [level, form.querySelector(`[data-region-level="${level}"]`)]));
    const postal = form.querySelector('[data-region-postal]');
    const childrenUrl = @json(route('workspace.hris.regions.children'));
    const postalUrl = @json(route('workspace.hris.regions.postal-codes'));
    const selectedPathUrl = @json(route('workspace.hris.regions.selected-path'));
    const enhanceSearchableSelect = (select, placeholder) => {
        const dropdown=document.createElement('div'); dropdown.className='workspace-dropdown-multiselect dropdown';
        dropdown.innerHTML='<button type="button" class="form-select text-start workspace-dropdown-trigger" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"><span data-dropdown-label></span></button><div class="dropdown-menu workspace-dropdown-menu p-2"><input type="search" class="form-control form-control-sm mb-2" data-dropdown-search><div class="workspace-dropdown-options" data-region-options></div></div>';
        const button=dropdown.querySelector('[data-dropdown-label]'), search=dropdown.querySelector('[data-dropdown-search]'), options=dropdown.querySelector('[data-region-options]');
        search.placeholder=`Cari ${placeholder.toLowerCase().replace(/^pilih /,'')}...`;
        const syncOptions=()=>{
            options.replaceChildren(...[...select.options].slice(1).map((option)=>{
                const item=document.createElement('button'); item.type='button'; item.className='dropdown-item workspace-region-option'; item.dataset.regionOption=''; item.value=option.value; item.textContent=option.textContent; item.disabled=option.disabled; item.classList.toggle('active',option.value===select.value); return item;
            }));
            const selected=select.selectedOptions[0]; button.textContent=selected?.value?selected.textContent:placeholder; button.title=button.textContent;
            dropdown.querySelector('.workspace-dropdown-trigger').disabled=select.disabled;
            filterOptions();
        };
        const filterOptions=()=>{const query=search.value.trim().toLowerCase(); options.querySelectorAll('[data-region-option]').forEach((item)=>{item.classList.toggle('is-filtered',query!==''&&!item.textContent.toLowerCase().includes(query));});};
        select.classList.add('workspace-region-native-select'); select.setAttribute('aria-hidden','true'); select.tabIndex=-1; select.style.setProperty('display','none','important');
        select.parentNode.insertBefore(dropdown,select); dropdown.append(select); select.addEventListener('change',syncOptions);
        search.addEventListener('input',filterOptions);
        options.addEventListener('click',(event)=>{const item=event.target.closest('[data-region-option]'); if(!item||item.disabled)return; select.value=item.value; select.dispatchEvent(new Event('change',{bubbles:true})); bootstrap.Dropdown.getOrCreateInstance(dropdown.querySelector('.workspace-dropdown-trigger')).hide();});
        syncOptions(); return syncOptions;
    };
    const placeholders={province:'Pilih provinsi',city:'Pilih kabupaten/kota',district:'Pilih kecamatan',village:'Pilih desa/kelurahan',postal:'Pilih kode pos'};
    const syncRegionOptions=new Map();
    Object.entries(selects).forEach(([level,select])=>syncRegionOptions.set(select,enhanceSearchableSelect(select,placeholders[level])));
    syncRegionOptions.set(postal,enhanceSearchableSelect(postal,placeholders.postal));
    ['city','district','village'].forEach((level)=>{selects[level].disabled=true; syncRegionOptions.get(selects[level])?.();});
    postal.disabled=true; syncRegionOptions.get(postal)?.();
    const fill = (select, rows, label, preservePendingSelection=false) => { const selected=select.dataset.selected || ''; select.replaceChildren(new Option(label,''), ...rows.map((row) => new Option(row.name || row.postal_code, row.code || row.postal_code))); select.value=selected; if(rows.length || !preservePendingSelection) select.dataset.selected=''; syncRegionOptions.get(select)?.(); };
    const setElementLoading = (select, isLoading, message='') => {
        const dropdown=select.closest('.workspace-dropdown-multiselect');
        const trigger=dropdown?.querySelector('.workspace-dropdown-trigger');
        const label=dropdown?.querySelector('[data-dropdown-label]');
        if(!dropdown||!trigger||!label)return;
        dropdown.classList.toggle('is-loading',isLoading);
        if(isLoading){dropdown.dataset.loadingLabel=label.textContent; label.textContent=message; trigger.disabled=true;}
        else {delete dropdown.dataset.loadingLabel; syncRegionOptions.get(select)?.();}
    };
    const fetchWithLoading = async (url, message, errorMessage, select, showPopup) => {
        setElementLoading(select,true,message);
        if(showPopup)window.dispatchEvent(new CustomEvent('workspace:show-loading',{detail:message}));
        try { const response=await fetch(url,{headers:{Accept:'application/json'},credentials:'same-origin'}); if(!response.ok)throw new Error(errorMessage); return (await response.json()).data||[]; }
        finally { setElementLoading(select,false); if(showPopup)window.dispatchEvent(new Event('workspace:hide-loading')); }
    };
    const loadChildren = async (parentCode, target, showPopup=true) => {
        const emptyLabel=target.dataset.regionLevel === 'city' ? 'Pilih kabupaten/kota' : target.dataset.regionLevel === 'district' ? 'Pilih kecamatan' : 'Pilih desa/kelurahan';
        fill(target, [], emptyLabel, true);
        target.disabled = true;
        syncRegionOptions.get(target)?.();
        if (!parentCode) return;
        const url=new URL(childrenUrl, window.location.origin); url.searchParams.set('parent_code', parentCode);
        const level=target.dataset.regionLevel; const label=placeholders[level];
        fill(target, await fetchWithLoading(url,`Memuat ${label.replace(/^Pilih /,'').toLowerCase()}...`,'Pilihan wilayah tidak dapat dimuat.',target,showPopup),label); target.disabled=false; syncRegionOptions.get(target)?.();
    };
    const loadPostal = async (villageCode, showPopup=true) => {
        fill(postal, [], placeholders.postal, true); postal.disabled=true; syncRegionOptions.get(postal)?.(); if (!villageCode) return;
        const url=new URL(postalUrl, window.location.origin); url.searchParams.set('village_code', villageCode);
        fill(postal, await fetchWithLoading(url,'Memuat kode pos...','Kode pos tidak dapat dimuat.',postal,showPopup),placeholders.postal); postal.disabled=false; syncRegionOptions.get(postal)?.();
    };
    const resetBelow = (level) => {
        const order=['province','city','district','village']; const position=order.indexOf(level);
        order.slice(position+1).forEach((child) => { fill(selects[child], [], placeholders[child]); selects[child].disabled=true; syncRegionOptions.get(selects[child])?.(); });
        if (level !== 'village') { fill(postal, [], placeholders.postal); postal.disabled=true; syncRegionOptions.get(postal)?.(); }
    };
    selects.province.addEventListener('change', async () => { resetBelow('province'); await loadChildren(selects.province.value, selects.city); });
    selects.city.addEventListener('change', async () => { resetBelow('city'); await loadChildren(selects.city.value, selects.district); });
    selects.district.addEventListener('change', async () => { resetBelow('district'); await loadChildren(selects.district.value, selects.village); });
    selects.village.addEventListener('change', () => loadPostal(selects.village.value));
    const hydrateSelectedRegions = async () => {
        if (!selects.province.value) return;
        const selected={province_code:selects.province.value,city_code:selects.city.dataset.selected||'',district_code:selects.district.dataset.selected||'',village_code:selects.village.dataset.selected||''};
        const targets=[[selects.city,'Memuat kabupaten/kota...'],[selects.district,'Memuat kecamatan...'],[selects.village,'Memuat desa/kelurahan...'],[postal,'Memuat kode pos...']];
        targets.forEach(([select,message])=>setElementLoading(select,true,message));
        try {
            const url=new URL(selectedPathUrl,window.location.origin); Object.entries(selected).forEach(([key,value])=>{if(value)url.searchParams.set(key,value);});
            const response=await fetch(url,{headers:{Accept:'application/json'},credentials:'same-origin'}); if(!response.ok)throw new Error('Jalur wilayah tersimpan tidak dapat dimuat.');
            const data=(await response.json()).data||{};
            fill(selects.city,data.cities||[],placeholders.city); selects.city.disabled=!selected.province_code; syncRegionOptions.get(selects.city)?.();
            fill(selects.district,data.districts||[],placeholders.district); selects.district.disabled=!selected.city_code; syncRegionOptions.get(selects.district)?.();
            fill(selects.village,data.villages||[],placeholders.village); selects.village.disabled=!selected.district_code; syncRegionOptions.get(selects.village)?.();
            fill(postal,data.postal_codes||[],placeholders.postal); postal.disabled=!selected.village_code; syncRegionOptions.get(postal)?.();
        } catch(error) { window.dispatchEvent(new CustomEvent('workspace:feedback',{detail:{type:'error',message:error.message}})); }
        finally { targets.forEach(([select])=>setElementLoading(select,false)); }
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',hydrateSelectedRegions,{once:true}); else hydrateSelectedRegions();
})();
</script>
@endpush

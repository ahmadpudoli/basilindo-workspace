@extends('layouts.app')

@section('title', 'Penggajian | HRIS')

@section('content')
@php($canManagePayroll = auth()->user()?->hasRole('super_admin') || auth()->user()?->can('manage_hris_payroll'))
<div class="mb-4">
    <div class="workspace-page-header-with-action">
    <div class="workspace-page-header-copy">
        <div class="text-uppercase text-secondary small fw-semibold mb-2">HRIS · Keuangan</div>
        <h1 class="h3 mb-1">Penggajian lembur</h1>
        <p class="text-secondary mb-0">Kelola periode penggajian dan pencatatan lembur yang telah disetujui.</p>
    </div>
    @if($canManagePayroll)
            <button type="button" class="workspace-primary-action" data-bs-toggle="modal" data-bs-target="#payroll-period-modal"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="3" stroke="currentColor" stroke-width="1.7"/><path d="M7.5 3v4M16.5 3v4M4 9.5h16M12 12v6m-3-3h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg><span>Buat Baru</span></button>
    @endif
</div>
</div>

<div class="alert alert-success d-none" role="status" aria-live="polite" data-payroll-period-status></div>

<div data-workspace-ajax-table data-page-param="period_page" data-table-label="periode penggajian">
    <span class="visually-hidden" role="status" aria-live="polite" data-workspace-ajax-loading hidden>Memuat daftar periode penggajian…</span>
    <form method="GET" action="{{ route('workspace.hris.payroll') }}" class="workspace-list-filter-form mb-3" data-workspace-ajax-filter>
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <div class="workspace-floating-field">
                    <input id="payroll-period-search" class="form-control" name="period_q" value="{{ $filters['period_q'] ?? '' }}" placeholder="Nama periode">
                    <label class="form-label" for="payroll-period-search">Cari periode</label>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="workspace-floating-field">
                    <select id="payroll-period-company" class="form-select" name="period_company"><option value="">Semua perusahaan</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected((string) ($filters['period_company'] ?? '') === (string) $company->id)>{{ $company->name }}</option>@endforeach</select>
                    <label class="form-label" for="payroll-period-company">Perusahaan</label>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="workspace-floating-field">
                    <select id="payroll-period-status" class="form-select" name="period_status"><option value="">Semua status</option><option value="open" @selected(($filters['period_status'] ?? '') === 'open')>Terbuka</option><option value="closed" @selected(($filters['period_status'] ?? '') === 'closed')>Ditutup</option></select>
                    <label class="form-label" for="payroll-period-status">Status</label>
                </div>
            </div>
            <div class="col-6 col-md-1">
                <div class="workspace-floating-field">
                    <select id="payroll-period-limit" name="limit" class="form-select">@foreach([10,25,50,100] as $limit)<option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }}</option>@endforeach</select>
                    <label class="form-label" for="payroll-period-limit">Baris</label>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <div class="workspace-filter-actions">
                    <a href="{{ route('workspace.hris.payroll') }}" class="btn btn-sm btn-outline-secondary" data-workspace-ajax-reset>Reset</a>
                    <button class="btn btn-sm btn-primary" type="submit">Terapkan</button>
                </div>
            </div>
            <input type="hidden" name="period_sort" value="{{ $periodSort }}">
            <input type="hidden" name="period_direction" value="{{ $periodDirection }}">
            <input type="hidden" name="period_page" value="1">
        </div>
    </form>

    <section class="workspace-table-card">
        <div class="alert alert-danger d-none m-3" role="alert" data-workspace-ajax-error></div>
        <div data-workspace-ajax-table-container>
            @include('modules.partials.hris-payroll-period-table')
        </div>
    </section>
</div>

@if($canManagePayroll)
    <div class="modal fade" id="payroll-period-modal" tabindex="-1" aria-labelledby="payroll-period-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <form method="POST" action="{{ route('workspace.hris.payroll.periods.store') }}" data-client-validation="overtime-payroll-period" data-payroll-period-form novalidate>
                @csrf
                <div class="modal-header"><h2 class="modal-title fs-5" id="payroll-period-modal-title">Tambah pencatatan gajian</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" data-payroll-server-errors role="alert"></div>
                    <div class="workspace-floating-field mb-3"><select id="payroll-company" name="company_id" class="form-select" required><option value="">Pilih perusahaan</option>@foreach($companies as $company)<option value="{{ $company->id }}">{{ $company->code }} · {{ $company->name }}</option>@endforeach</select><label class="form-label" for="payroll-company">Perusahaan</label></div>
                    <div class="workspace-floating-field mb-3"><input id="payroll-period-name" name="name" type="text" class="form-control" maxlength="120" placeholder=" " required><label class="form-label" for="payroll-period-name">Nama periode</label></div>
                    <div class="row g-2 mb-3"><div class="col-6"><div class="workspace-floating-field"><input id="payroll-start-date" name="start_date" type="date" class="form-control" required><label class="form-label" for="payroll-start-date">Tanggal mulai</label></div></div><div class="col-6"><div class="workspace-floating-field"><input id="payroll-end-date" name="end_date" type="date" class="form-control" required><label class="form-label" for="payroll-end-date">Tanggal akhir</label></div></div></div>
                    <div class="accordion mt-3" id="payroll-date-reference"><div class="accordion-item border rounded-3 overflow-hidden"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#payroll-date-reference-panel" aria-expanded="false" aria-controls="payroll-date-reference-panel">Acuan tanggal penarikan lembur</button></h3><div id="payroll-date-reference-panel" class="accordion-collapse collapse"><div class="accordion-body small text-secondary">Lembur masuk ke periode berdasarkan tanggal persetujuan final HR. Tanggal kerja tetap digunakan sebagai informasi kapan lembur dilaksanakan. Pengajuan yang disetujui di luar rentang tanggal periode akan tersedia pada periode yang mencakup tanggal persetujuan tersebut.</div></div></div></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" data-payroll-submit>Buat dan lanjutkan</button></div>
            </form>
        </div></div>
    </div>
    <div class="modal fade" id="payroll-period-edit-modal" tabindex="-1" aria-labelledby="payroll-period-edit-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <form method="POST" action="#" data-client-validation="overtime-payroll-period" data-payroll-period-edit-form novalidate>
                @csrf @method('PUT')
                <div class="modal-header"><h2 class="modal-title fs-5" id="payroll-period-edit-title">Edit periode penggajian</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body"><div class="alert alert-danger d-none" data-payroll-edit-errors role="alert"></div><input type="hidden" name="company_id">
                    <div class="workspace-floating-field mb-3"><input id="payroll-edit-name" name="name" type="text" class="form-control" maxlength="120" placeholder=" " required><label class="form-label" for="payroll-edit-name">Nama periode</label></div>
                    <div class="row g-2 mb-3"><div class="col-6"><div class="workspace-floating-field"><input id="payroll-edit-start-date" name="start_date" type="date" class="form-control" required><label class="form-label" for="payroll-edit-start-date">Tanggal mulai</label></div></div><div class="col-6"><div class="workspace-floating-field"><input id="payroll-edit-end-date" name="end_date" type="date" class="form-control" required><label class="form-label" for="payroll-edit-end-date">Tanggal akhir</label></div></div></div>
                    <div class="accordion mt-3" id="payroll-edit-date-reference"><div class="accordion-item border rounded-3 overflow-hidden"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#payroll-edit-date-reference-panel" aria-expanded="false" aria-controls="payroll-edit-date-reference-panel">Acuan tanggal dan dampak perubahan periode</button></h3><div id="payroll-edit-date-reference-panel" class="accordion-collapse collapse"><div class="accordion-body small text-secondary"><ol class="mb-0 ps-3"><li class="mb-2">Pengajuan masuk ke periode berdasarkan tanggal persetujuan final HR (<code>hr_approved_at</code>), bukan tanggal kerja.</li><li class="mb-2">Jika rentang diubah, daftar pengajuan yang belum dicatat dihitung ulang. Pengajuan dengan tanggal persetujuan di luar rentang tidak tampil pada periode ini.</li><li>Rentang tidak dapat diubah selama masih ada rincian yang tercatat. Batalkan pencatatan pengajuan terlebih dahulu; data tidak dipindahkan otomatis ke periode lain.</li></ol></div></div></div></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit" data-payroll-edit-submit>Simpan perubahan</button></div>
            </form>
        </div></div>
    </div>
@endif

<script>
document.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-payroll-period-form]')) return;
    event.preventDefault();
    const button = form.querySelector('[data-payroll-submit]');
    const errors = form.querySelector('[data-payroll-server-errors]');
    errors.classList.add('d-none'); errors.textContent = '';
    form.querySelectorAll('.is-invalid').forEach(field => field.classList.remove('is-invalid'));
    form.querySelectorAll('.payroll-server-error').forEach(item => item.remove());
    button.disabled = true; button.dataset.originalText = button.textContent; button.textContent = 'Menyimpan…';
    try {
        const response = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        const payload = await response.json();
        if (response.ok && payload.redirect) { window.location.assign(payload.redirect); return; }
        const validation = payload.errors || {};
        for (const [name, messages] of Object.entries(validation)) {
            const field = form.querySelector(`[name="${name}"]`);
            if (!field) continue;
            field.classList.add('is-invalid');
            const feedback = document.createElement('div'); feedback.className = 'invalid-feedback d-block payroll-server-error'; feedback.textContent = messages[0];
            (field.closest('.workspace-floating-field') || field.parentElement)?.append(feedback);
        }
        if (!Object.keys(validation).length) { errors.textContent = payload.message || 'Periode tidak dapat disimpan. Coba kembali.'; errors.classList.remove('d-none'); }
        form.querySelector('.is-invalid')?.focus();
    } catch { errors.textContent = 'Koneksi gagal. Periksa jaringan lalu coba kembali.'; errors.classList.remove('d-none'); }
    finally { button.disabled = false; button.textContent = button.dataset.originalText; }
});
document.addEventListener('click', event => {
    const button = event.target.closest('[data-payroll-edit]');
    if (!button) return;
    const modal = document.getElementById('payroll-period-edit-modal');
    const form = modal.querySelector('[data-payroll-period-edit-form]');
    form.action = button.dataset.action; form.elements.name.value = button.dataset.name; form.elements.company_id.value = button.dataset.company;
    const setDate = (name, value) => {
        const source = form.querySelector(`[data-workspace-date-value][name="${name}"]`);
        if (!source) { form.elements[name].value = value; return; }
        source.value = value;
        source.dispatchEvent(new Event('change', { bubbles: true }));
    };
    setDate('start_date', button.dataset.start); setDate('end_date', button.dataset.end);
    window.bootstrap?.Modal.getOrCreateInstance(modal).show();
});
document.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-payroll-period-edit-form]')) return;
    event.preventDefault();
    const button = form.querySelector('[data-payroll-edit-submit]');
    const errors = form.querySelector('[data-payroll-edit-errors]');
    const status = document.querySelector('[data-payroll-period-status]');
    errors.classList.add('d-none'); errors.textContent = '';
    status?.classList.add('d-none');
    form.querySelectorAll('.is-invalid').forEach(field => field.classList.remove('is-invalid'));
    form.querySelectorAll('.payroll-server-error').forEach(item => item.remove());
    button.disabled = true; button.dataset.originalText = button.textContent; button.textContent = 'Menyimpan…';
    try {
        const response = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        const payload = await response.json();
        if (!response.ok) {
            const validation = payload.errors || {};
            for (const [name, messages] of Object.entries(validation)) {
                const field = form.querySelector(`[data-workspace-date-enhanced][data-workspace-date-name="${name}"]`) || form.querySelector(`[name="${name}"]`);
                if (!field) continue;
                field.classList.add('is-invalid');
                const feedback = document.createElement('div'); feedback.className = 'invalid-feedback d-block payroll-server-error'; feedback.textContent = messages[0];
                (field.closest('.workspace-floating-field') || field.parentElement)?.append(feedback);
            }
            errors.textContent = Object.values(validation).flat().join(' ') || payload.message || 'Perubahan periode gagal disimpan.';
            errors.classList.remove('d-none');
            form.querySelector('.is-invalid')?.focus();
            return;
        }
        if (status) { status.textContent = payload.message || 'Periode penggajian berhasil diperbarui.'; status.classList.remove('d-none'); }
        window.bootstrap?.Modal.getInstance(document.getElementById('payroll-period-edit-modal'))?.hide();
        window.dispatchEvent(new CustomEvent('workspace:ajax-table-refresh', { detail: { url: window.location.href } }));
    } catch {
        errors.textContent = 'Koneksi gagal. Perubahan periode belum tersimpan. Periksa jaringan lalu coba kembali.';
        errors.classList.remove('d-none');
    } finally {
        button.disabled = false; button.textContent = button.dataset.originalText;
    }
});
</script>
@endsection

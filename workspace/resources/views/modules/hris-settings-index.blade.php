@extends('layouts.app', ['title' => 'Pengaturan HRIS'])
@section('content')
@php($parameterLabels = ['hris.active_year' => 'Tahun aktif HRIS', 'hris.annual_leave_quota' => 'Kuota cuti/tahun', 'hris.leave_submission_cutoff' => 'Cut-off pengajuan', 'hris.overtime_maximum_minutes' => 'Maksimum lembur per pengajuan (menit)', 'hris.overtime_daily_limit_minutes' => 'Batas lembur harian', 'hris.overtime_weekly_limit_minutes' => 'Batas lembur mingguan', 'hris.overtime_monthly_limit_minutes' => 'Batas lembur bulanan', 'hris.claim_final_approval_threshold' => 'Ambang approval final'])
@if($showWorkflow ?? false)
<div class="card card-body mb-3 workspace-workflow-card">
    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
        <div>
            <div class="workspace-form-kicker">Workflow approval</div>
            <h2 class="h5 mb-1">Approver HR cuti & sakit</h2>
            <p class="text-secondary mb-0">Tentukan pengguna HR yang menerima pengajuan setelah disetujui atasan.</p>
        </div>
        <span class="badge text-bg-light">Tahap 2 · HR</span>
    </div>
    <form method="POST" action="{{ route('workspace.settings.hris.workflow.store') }}">
        @csrf
        <div class="row g-3 align-items-end">
            <div class="col-lg-5">
                <label class="form-label">Perusahaan operasional <span class="text-danger">*</span></label>
                <select name="company_ids[]" class="form-select" multiple size="4" required>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" @selected(in_array($company->id, old('company_ids', [])))>{{ $company->name }}</option>
                    @endforeach
                </select>
                <div class="form-text">Gunakan Ctrl/Cmd untuk memilih beberapa perusahaan.</div>
            </div>
            <div class="col-lg-5">
                <label class="form-label">Pengguna HR <span class="text-danger">*</span></label>
                <select name="user_id" class="form-select" required>
                    <option value="">Pilih approver HR</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" @selected((string) old('user_id') === (string) $user->id)>{{ $user->name }} · {{ $user->email }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2"><button class="btn btn-primary w-100" type="submit">Simpan workflow</button></div>
        </div>
    </form>
    @if($workflowApprovers->isNotEmpty())
        <div class="workspace-workflow-assignment mt-3">
            <span class="text-secondary small">Konfigurasi aktif:</span>
            @foreach($workflowApprovers->groupBy('user_id') as $approvers)
                <span class="badge text-bg-light">{{ $approvers->first()->user?->name }} · {{ $approvers->pluck('company.name')->filter()->implode(', ') }}</span>
            @endforeach
        </div>
    @endif
</div>
@endif
<div class="mb-4"><div class="text-uppercase text-secondary small fw-semibold mb-2">Pengaturan</div><h1 class="h3 mb-1">Parameter HRIS</h1><p class="text-secondary mb-0">Atur nilai bisnis global atau per perusahaan berdasarkan tanggal berlaku.</p></div>
@if($errors->any())
    <div class="alert alert-warning workspace-alert" role="alert">
        <div class="fw-semibold mb-1">Parameter belum disimpan.</div>
        <ul class="mb-0 ps-3">
            @foreach(array_unique($errors->all()) as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
<div class="hris-parameter-info-action"><button type="button" class="hris-parameter-info-button" data-bs-toggle="modal" data-bs-target="#hris-parameter-info-modal" aria-label="Informasi lengkap parameter HRIS" title="Informasi parameter"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5m0-8h.01"></path></svg><span>Informasi seluruh parameter</span></button></div>
<form method="POST" action="{{ $editing ? route('workspace.settings.hris.update', $editing) : route('workspace.settings.hris.store') }}" class="card card-body mb-3">@csrf @if($editing) @method('PUT') @endif
<div class="row g-3 align-items-end"><div class="col-md-2"><label class="form-label">Perusahaan</label><select name="company_id" class="form-select"><option value="">Global</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected((string) old('company_id', $editing?->company_id) === (string) $company->id)>{{ $company->name }}</option>@endforeach</select></div><div class="col-md-2"><div class="workspace-floating-field"><select id="hris-parameter-key" name="key" class="form-select"><option value="hris.active_year" @selected(old('key', $editing?->key) === 'hris.active_year')>Tahun aktif HRIS</option><option value="hris.annual_leave_quota" @selected(old('key', $editing?->key) === 'hris.annual_leave_quota')>Kuota cuti/tahun</option><option value="hris.leave_submission_cutoff" @selected(old('key', $editing?->key) === 'hris.leave_submission_cutoff')>Cut-off pengajuan</option><option value="hris.overtime_maximum_minutes" @selected(old('key', $editing?->key) === 'hris.overtime_maximum_minutes')>Maksimum lembur per pengajuan (menit)</option><option value="hris.overtime_daily_limit_minutes" @selected(old('key', $editing?->key) === 'hris.overtime_daily_limit_minutes')>Batas lembur harian</option><option value="hris.overtime_weekly_limit_minutes" @selected(old('key', $editing?->key) === 'hris.overtime_weekly_limit_minutes')>Batas lembur mingguan</option><option value="hris.overtime_monthly_limit_minutes" @selected(old('key', $editing?->key) === 'hris.overtime_monthly_limit_minutes')>Batas lembur bulanan</option><option value="hris.claim_final_approval_threshold" @selected(old('key', $editing?->key) === 'hris.claim_final_approval_threshold')>Ambang approval final</option></select><label class="form-label" for="hris-parameter-key">Parameter</label></div></div><div class="col-md-3"><label class="form-label">Nilai</label><input name="value" value="{{ old('value', is_array($editing?->value) ? json_encode($editing->value) : $editing?->value) }}" class="form-control" required></div><div class="col-md-2"><label class="form-label">Berlaku mulai</label><input type="date" name="effective_from" value="{{ old('effective_from', $editing?->effective_from?->format('Y-m-d')) }}" class="form-control"></div><div class="col-md-2"><input type="hidden" name="is_active" value="0"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="hris-setting-active" name="is_active" value="1" @checked(old('is_active', $editing?->is_active ?? true))><label class="form-check-label fw-semibold" for="hris-setting-active">Parameter aktif</label></div><div class="form-text">Nonaktif tidak digunakan sistem.</div></div><div class="col-md-1"><button class="btn btn-primary w-100">{{ $editing ? 'Perbarui' : 'Simpan' }}</button></div></div></form>
<div class="modal fade hris-parameter-info-modal" id="hris-parameter-info-modal" tabindex="-1" aria-labelledby="hris-parameter-info-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header hris-parameter-info-header">
                <div class="d-flex align-items-center gap-3">
                    <span class="hris-parameter-info-header-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5m0-8h.01"></path></svg></span>
                    <div><div class="text-uppercase small fw-bold opacity-75">Pusat bantuan</div><h2 class="modal-title fs-5" id="hris-parameter-info-title">Panduan parameter HRIS</h2><p class="mb-0 small opacity-75">Fungsi, nilai, dan dampak setiap pengaturan</p></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="hris-parameter-info-scope"><strong>Cakupan, status, dan masa berlaku</strong><p>Parameter dapat berlaku global atau khusus perusahaan. Konfigurasi perusahaan yang aktif digunakan untuk perusahaan tersebut; jika tidak ada, sistem memakai nilai global yang aktif. Sakelar <em>Parameter aktif</em> mengendalikan apakah nilai digunakan sistem. Parameter nonaktif tidak digunakan dan sistem mencari fallback global aktif. Arsipkan parameter untuk menyimpannya sebagai arsip; status arsip berbeda dari status nonaktif. Tanggal “Berlaku mulai” menentukan kapan konfigurasi mulai digunakan.</p></div>
                <div class="hris-parameter-info-grid">
                    <article class="hris-parameter-info-card"><span class="hris-parameter-info-number">01</span><div><h3>Tahun aktif HRIS</h3><code>hris.active_year</code><p>Menentukan tahun default pada kalender, filter, dan ringkasan HRIS. Hanya dapat diatur secara global.</p><small>Nilai: tahun bulat 2000–2100. Contoh: 2026.</small></div></article>
                    <article class="hris-parameter-info-card"><span class="hris-parameter-info-number">02</span><div><h3>Kuota cuti/tahun</h3><code>hris.annual_leave_quota</code><p>Jumlah hari cuti tahunan yang menjadi kuota karyawan pada tahun terkait. Nilai nol berarti tidak ada kuota yang diberikan oleh parameter ini.</p><small>Nilai: jumlah hari. Contoh: 12.</small></div></article>
                    <article class="hris-parameter-info-card"><span class="hris-parameter-info-number">03</span><div><h3>Cut-off pengajuan</h3><code>hris.leave_submission_cutoff</code><p>Tanggal terakhir karyawan dapat mengirim pengajuan cuti untuk tahun terkait. Sistem mencegah dua konfigurasi aktif untuk tahun cut-off yang sama.</p><small>Nilai: tanggal kalender. Pilih tanggal terakhir pengajuan.</small></div></article>
                    <article class="hris-parameter-info-card"><span class="hris-parameter-info-number">04</span><div><h3>Maksimum lembur per pengajuan</h3><code>hris.overtime_maximum_minutes</code><p>Membatasi durasi satu pengajuan lembur. Ini adalah batas per formulir; batas akumulasi harian, mingguan, dan bulanan diatur terpisah. Parameter yang tidak dikonfigurasi atau diarsipkan tidak membatasi durasi.</p><small>Nilai: menit. Contoh: 480 menit = 8 jam.</small></div></article>
                    <article class="hris-parameter-info-card"><span class="hris-parameter-info-number">05</span><div><h3>Batas lembur harian</h3><code>hris.overtime_daily_limit_minutes</code><p>Membatasi total lembur per karyawan pada satu tanggal kalender. Jika lembur berlanjut setelah tengah malam, catat sebagai rincian terpisah pada tanggal berikutnya.</p><small>Nilai: jam dan menit. Maksimum 24 jam per tanggal.</small></div></article>
                    <article class="hris-parameter-info-card"><span class="hris-parameter-info-number">06</span><div><h3>Batas lembur mingguan</h3><code>hris.overtime_weekly_limit_minutes</code><p>Membatasi total lembur per karyawan dalam satu minggu kalender, dari Senin sampai Minggu.</p><small>Nilai: jam dan menit. Maksimum 168 jam per minggu.</small></div></article>
                    <article class="hris-parameter-info-card"><span class="hris-parameter-info-number">07</span><div><h3>Batas lembur bulanan</h3><code>hris.overtime_monthly_limit_minutes</code><p>Membatasi total lembur per karyawan selama satu bulan kalender. Durasi yang melintasi batas bulan dialokasikan sesuai tanggalnya.</p><small>Nilai: jam dan menit. Maksimum 744 jam per bulan.</small></div></article>
                    <article class="hris-parameter-info-card"><span class="hris-parameter-info-number">08</span><div><h3>Ambang approval final</h3><code>hris.claim_final_approval_threshold</code><p>Reimbursement dengan nominal sama dengan atau lebih besar dari ambang ini memerlukan tahap persetujuan final tambahan, selama approver final sudah dikonfigurasi.</p><small>Nilai: nominal mata uang perusahaan. Contoh: 5.000.000.</small></div></article>
                </div>
                <div class="hris-parameter-info-note"><strong>Cara kerja batas lembur</strong><p>Akumulasi dihitung per karyawan dari pengajuan yang menunggu persetujuan manajer/HR atau sudah disetujui. Draft, pengajuan yang perlu revisi, dan pengajuan yang ditolak tidak memakai batas. Batas diperiksa saat pengajuan dikirim atau revisi dikirim ulang. Jika parameter periode diarsipkan dan tidak ada nilai global aktif sebagai fallback, periode tersebut tidak memiliki batas.</p></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-primary px-4" data-bs-dismiss="modal">Mengerti</button></div>
        </div>
    </div>
</div>
<form method="GET" class="card card-body border-0 shadow-sm mb-3 workspace-list-filter-form"><div class="row g-2 align-items-end"><div class="col-md-5"><label class="form-label">Cari parameter</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama parameter"></div><div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select"><option value="active" @selected(request('status', 'active') === 'active')>Aktif</option><option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option><option value="archived" @selected(request('status') === 'archived')>Diarsipkan</option><option value="all" @selected(request('status') === 'all')>Semua</option></select></div><div class="col-md-2"><label class="form-label">Baris</label><select name="per_page" class="form-select"><option value="10" @selected($perPage === 10)>10 / halaman</option><option value="25" @selected($perPage === 25)>25 / halaman</option><option value="50" @selected($perPage === 50)>50 / halaman</option><option value="100" @selected($perPage === 100)>100 / halaman</option></select></div><div class="col-md-2"><div class="workspace-filter-actions"><a href="{{ route('workspace.settings.hris') }}" class="btn btn-sm btn-outline-secondary">Reset</a><button class="btn btn-sm btn-primary" type="submit">Terapkan</button></div></div></div></form>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Scope</th><th>Parameter</th><th>Nilai</th><th>Berlaku mulai</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody>@forelse($settings as $setting)<tr><td>{{ $setting->company_id ? ($companies->firstWhere('id',$setting->company_id)?->name ?? 'Perusahaan') : 'Global' }}</td><td>{{ $setting->key }}</td><td>{{ is_array($setting->value) ? json_encode($setting->value) : $setting->value }}</td><td>{{ $setting->effective_from?->format('d/m/Y') ?? 'Selalu' }}</td><td>@if($setting->archived_at)<span class="badge text-bg-secondary">Diarsipkan</span>@elseif($setting->is_active)<span class="badge text-bg-success">Aktif</span>@else<span class="badge text-bg-warning">Nonaktif</span>@endif</td><td class="workspace-table-actions text-end"><a href="{{ route('workspace.settings.hris.edit', $setting) }}" class="btn btn-sm btn-outline-primary">Edit</a>@if($setting->archived_at)<form method="POST" action="{{ route('workspace.settings.hris.restore', $setting) }}" class="d-inline">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-success">Pulihkan</button></form>@else<form method="POST" action="{{ route('workspace.settings.hris.archive', $setting) }}" class="d-inline" data-confirm="Parameter ini akan diarsipkan. Lanjutkan?" data-confirm-action="Arsipkan">@csrf @method('PATCH')<button type="submit" class="btn btn-sm btn-outline-secondary">Arsipkan</button></form>@endif</td></tr>@empty<tr><td colspan="6" class="text-center text-secondary py-5">Belum ada parameter.</td></tr>@endforelse</tbody></table></div><div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2"><small class="text-secondary">Menampilkan {{ $settings->firstItem() ?? 0 }}–{{ $settings->lastItem() ?? 0 }} dari {{ $settings->total() }} parameter · Halaman {{ $settings->currentPage() }} dari {{ $settings->lastPage() }}</small><div>{{ $settings->links() }}</div></div></div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const labels = @json($parameterLabels);
    const table = document.querySelector('.card table');
    if (!table) return;
    table.querySelector('thead th:nth-child(2)')?.replaceChildren(document.createTextNode('Nama parameter / kode'));
    table.querySelectorAll('tbody tr').forEach((row) => {
        const cell = row.querySelector('td:nth-child(2)');
        const key = cell?.textContent.trim();
        if (!cell || !key || !labels[key]) return;
        cell.innerHTML = `<strong>${labels[key]}</strong><code class="d-block small text-secondary mt-1">${key}</code>`;
        if (key.startsWith('hris.overtime_') && key.endsWith('_limit_minutes')) {
            const valueCell = row.querySelector('td:nth-child(3)');
            const totalMinutes = Number(valueCell?.textContent.trim());
            if (valueCell && Number.isFinite(totalMinutes)) valueCell.textContent = `${Math.floor(totalMinutes / 60)} jam ${totalMinutes % 60} menit`;
        }
    });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const parameter = document.querySelector('select[name="key"]');
    const value = document.querySelector('input[name="value"]');
    if (!parameter || !value) return;

    const types = {
        'hris.active_year': { type: 'number', step: '1', min: '2000', max: '2100', description: 'Tahun yang digunakan sebagai default pada filter kalender dan ringkasan HRIS.', help: 'Isi tahun aktif, contoh: 2026.' },
        'hris.annual_leave_quota': { type: 'number', step: '1', min: '0', description: 'Jumlah kuota cuti tahunan yang tersedia untuk setiap karyawan pada tahun terkait.', help: 'Isi jumlah hari kuota cuti, contoh: 12.' },
        'hris.leave_submission_cutoff': { type: 'date', step: null, min: null, description: 'Tanggal terakhir karyawan dapat mengirim pengajuan cuti untuk tahun terkait.', help: 'Pilih tanggal terakhir pengajuan cuti pada tahun terkait.' },
        'hris.overtime_maximum_minutes': { type: 'number', step: '1', min: '0', description: 'Batas maksimum durasi untuk satu pengajuan lembur, terpisah dari batas harian, mingguan, atau bulanan.', help: 'Opsional. Isi maksimum lembur dalam menit, contoh: 480.' },
        'hris.overtime_daily_limit_minutes': { type: 'number', step: '1', min: '0', description: 'Batas akumulasi durasi lembur per karyawan dalam satu tanggal kalender.', help: 'Atur batas harian dalam jam dan menit.' },
        'hris.overtime_weekly_limit_minutes': { type: 'number', step: '1', min: '0', description: 'Batas akumulasi durasi lembur per karyawan dari Senin sampai Minggu.', help: 'Atur batas mingguan dalam jam dan menit.' },
        'hris.overtime_monthly_limit_minutes': { type: 'number', step: '1', min: '0', description: 'Batas akumulasi durasi lembur per karyawan dalam satu bulan kalender.', help: 'Atur batas bulanan dalam jam dan menit.' },
        'hris.claim_final_approval_threshold': { type: 'number', step: '0.01', min: '0', description: 'Nilai nominal yang menentukan kapan claim memerlukan approval final tambahan.', help: 'Isi nominal ambang approval final.' },
    };
    const parameterField = parameter.closest('.workspace-floating-field') || parameter.parentElement;
    let description = parameterField.parentElement.querySelector('[data-parameter-description]');
    if (!description) { description = document.createElement('div'); description.className = 'form-text'; description.dataset.parameterDescription = 'true'; parameterField.insertAdjacentElement('afterend', description); }
    let help = value.parentElement.querySelector('[data-parameter-value-help]');
    if (!help) { help = document.createElement('div'); help.className = 'form-text'; help.dataset.parameterValueHelp = 'true'; value.insertAdjacentElement('afterend', help); }
    const overtimeLimitKeys = ['hris.overtime_daily_limit_minutes', 'hris.overtime_weekly_limit_minutes', 'hris.overtime_monthly_limit_minutes'];
    const valueLabel = value.parentElement.querySelector('label');
    const valueColumn = value.parentElement;
    const formRow = value.closest('.row.g-3');
    let limitColumn = formRow.querySelector('[data-overtime-limit-column]');
    let limitFields = limitColumn?.querySelector('[data-overtime-limit-fields]');
    if (!limitFields) {
        limitColumn = document.createElement('div');
        limitColumn.className = 'col-md-3';
        limitColumn.dataset.overtimeLimitColumn = 'true';
        limitColumn.hidden = true;
        limitFields = document.createElement('div');
        limitFields.className = 'row g-2';
        limitFields.dataset.overtimeLimitFields = 'true';
        limitFields.innerHTML = '<div class="col-6"><div class="workspace-floating-field"><input class="form-control" id="overtime_limit_hours" name="overtime_limit_hours" type="number" min="0" step="1" inputmode="numeric" required><label class="form-label" for="overtime_limit_hours">Jam maksimum</label></div></div><div class="col-6"><div class="workspace-floating-field"><input class="form-control" id="overtime_limit_minutes" name="overtime_limit_minutes" type="number" min="0" max="59" step="1" inputmode="numeric" required><label class="form-label" for="overtime_limit_minutes">Menit tambahan</label></div></div>';
        limitColumn.append(limitFields, help);
        formRow.insertBefore(limitColumn, valueColumn);
    }
    const hoursInput = limitFields.querySelector('[name="overtime_limit_hours"]');
    const minutesInput = limitFields.querySelector('[name="overtime_limit_minutes"]');
    let previousKey = parameter.value;
    let initializedLimitFields = false;
    const refreshValueField = () => {
        const config = types[parameter.value] || { type: 'text', step: null, min: null, description: 'Parameter bisnis Workspace yang dapat dikonfigurasi sesuai kebutuhan operasional.', help: 'Isi nilai parameter sesuai kebijakan bisnis.' };
        const isOvertimeLimit = overtimeLimitKeys.includes(parameter.value);
        const wasOvertimeLimit = overtimeLimitKeys.includes(previousKey);
        value.type = isOvertimeLimit ? 'hidden' : config.type;
        value.required = !isOvertimeLimit;
        if (valueLabel) valueLabel.hidden = isOvertimeLimit;
        valueColumn.hidden = isOvertimeLimit;
        limitColumn.hidden = !isOvertimeLimit;
        hoursInput.disabled = !isOvertimeLimit;
        minutesInput.disabled = !isOvertimeLimit;
        hoursInput.required = isOvertimeLimit;
        minutesInput.required = isOvertimeLimit;
        if (isOvertimeLimit) {
            if (!wasOvertimeLimit || !initializedLimitFields) {
                const initialMinutes = !initializedLimitFields && previousKey === parameter.value ? (Number(value.value) || 0) : 0;
                hoursInput.value = Math.floor(initialMinutes / 60);
                minutesInput.value = initialMinutes % 60;
                initializedLimitFields = true;
            }
            const hourMaximum = parameter.value === 'hris.overtime_daily_limit_minutes' ? 24 : (parameter.value === 'hris.overtime_weekly_limit_minutes' ? 168 : 744);
            hoursInput.max = String(hourMaximum);
            hoursInput.setCustomValidity(Number(hoursInput.value) > hourMaximum || (Number(hoursInput.value) === hourMaximum && Number(minutesInput.value) > 0) ? 'Jam melebihi batas maksimum periode.' : '');
            value.value = String((Number(hoursInput.value) || 0) * 60 + (Number(minutesInput.value) || 0));
        }
        value.step = config.step || '';
        if (config.min !== null) value.min = config.min; else value.removeAttribute('min');
        if (config.max !== undefined) value.max = config.max; else value.removeAttribute('max');
        value.placeholder = config.type === 'date' ? 'dd/mm/yyyy' : (config.type === 'number' ? 'Masukkan angka' : 'Masukkan nilai');
        description.textContent = config.description;
        help.textContent = config.help;
        previousKey = parameter.value;
    };
    parameter.addEventListener('change', refreshValueField);
    [hoursInput, minutesInput].forEach((input) => input.addEventListener('input', () => {
        value.value = String((Number(hoursInput.value) || 0) * 60 + (Number(minutesInput.value) || 0));
        hoursInput.setCustomValidity(Number(hoursInput.value) > Number(hoursInput.max) || (Number(hoursInput.value) === Number(hoursInput.max) && Number(minutesInput.value) > 0) ? 'Jam melebihi batas maksimum periode.' : '');
    }));
    refreshValueField();
});
</script>
@endsection

@extends('layouts.app')

@section('title', 'Penggajian | HRIS')

@section('content')
@php($canManagePayroll = auth()->user()?->hasRole('super_admin') || auth()->user()?->can('manage_hris_payroll'))
@php($canViewPayrollAuditTrail = auth()->user()?->hasRole('super_admin') || auth()->user()?->can('view_hris_payroll_audit_trail'))
<div class="workspace-page-header mb-3">
    <div><div class="workspace-eyebrow">HRIS · KEUANGAN</div><h1 class="h3 mb-1">Penggajian lembur</h1><p class="text-secondary mb-0">Tarik dan catat rincian lembur yang telah disetujui ke periode penggajian.</p></div>
</div>

@if(session('status'))<div class="alert alert-success alert-dismissible fade show" role="status">{{ session('status') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><strong>Periksa kembali data yang dimasukkan.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="alert alert-success d-none" data-payroll-ajax-status role="status"></div>
@php($periodSortUrl = fn ($column) => request()->fullUrlWithQuery(['period_sort' => $column, 'period_direction' => $periodSort === $column && $periodDirection === 'asc' ? 'desc' : 'asc', 'period_page' => 1]))
@php($eligibleSortUrl = fn ($column) => request()->fullUrlWithQuery(['eligible_sort' => $column, 'eligible_direction' => $eligibleSort === $column && $eligibleDirection === 'asc' ? 'desc' : 'asc', 'eligible_page' => 1]))
@php($recordedSortUrl = fn ($column) => request()->fullUrlWithQuery(['recorded_sort' => $column, 'recorded_direction' => $recordedSort === $column && $recordedDirection === 'asc' ? 'desc' : 'asc', 'recorded_page' => 1]))

@if(!$detailPage)
<div class="row g-3 align-items-start mb-4">
    <div class="col-12 col-xl-4">
        <section class="card border-0 shadow-sm h-100">
            <div class="card-body p-3 p-lg-4">
                <h2 class="h6 mb-1">Buat periode penggajian</h2>
                <p class="small text-secondary mb-3">Tentukan perusahaan dan rentang tanggal persetujuan final HR yang akan ditarik.</p>
                @if($canManagePayroll)<form method="POST" action="{{ route('workspace.hris.payroll.periods.store') }}" data-client-validation="overtime-payroll-period" novalidate>
                    @csrf
                    <div class="workspace-floating-field mb-3"><select id="payroll-company" name="company_id" class="form-select @error('company_id') is-invalid @enderror" required><option value="">Pilih perusahaan</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected((string) old('company_id') === (string) $company->id)>{{ $company->code }} · {{ $company->name }}</option>@endforeach</select><label class="form-label" for="payroll-company">Perusahaan</label>@error('company_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="workspace-floating-field mb-3"><input id="payroll-period-name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" maxlength="120" placeholder=" " required><label class="form-label" for="payroll-period-name">Nama periode</label>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><div class="workspace-floating-field"><input id="payroll-start-date" name="start_date" type="date" class="form-control @error('start_date') is-invalid @enderror" value="{{ old('start_date') }}" required><label class="form-label" for="payroll-start-date">Tanggal mulai</label>@error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror</div></div>
                        <div class="col-6"><div class="workspace-floating-field"><input id="payroll-end-date" name="end_date" type="date" class="form-control @error('end_date') is-invalid @enderror" value="{{ old('end_date') }}" required><label class="form-label" for="payroll-end-date">Tanggal akhir</label>@error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror</div></div>
                    </div>
                    <div class="accordion mb-3" id="payroll-date-reference"><div class="accordion-item border rounded-3 overflow-hidden"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#payroll-date-reference-panel" aria-expanded="false" aria-controls="payroll-date-reference-panel">Acuan tanggal penarikan lembur</button></h3><div id="payroll-date-reference-panel" class="accordion-collapse collapse"><div class="accordion-body small text-secondary">Lembur masuk ke periode berdasarkan tanggal persetujuan final HR. Tanggal kerja tetap menjadi informasi kapan lembur dilaksanakan. Jika persetujuan final jatuh di luar rentang periode ini, lembur tersedia pada periode yang mencakup tanggal persetujuan tersebut.</div></div></div></div>
                    <button type="submit" class="btn btn-primary w-100" @disabled($companies->isEmpty())>Buat dan tarik lembur</button>
                    @if($companies->isEmpty())<div class="small text-warning mt-2">Tidak ada perusahaan operasional dalam scope akses Anda.</div>@endif
                </form>@else<div class="alert alert-light border mb-0">Hanya Finance yang berwenang dapat membuat periode penggajian.</div>@endif
            </div>
        </section>
    </div>

    <div class="col-12 col-xl-8">
        <section class="workspace-table-card">
            <div class="card-header bg-white"><div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2"><div><h2 class="h6 mb-0">Periode penggajian</h2><small class="text-secondary">Periode dikelola per perusahaan dan tidak boleh bertumpang tindih.</small></div></div><form method="GET" class="workspace-list-filter-form">@include('modules.partials.query-hidden-inputs', ['queryHiddenValues' => request()->except(['period_q', 'period_company', 'period_status', 'period_sort', 'period_direction', 'period_page', 'eligible_page', 'recorded_page', 'limit', 'period'])])<div class="row g-2 align-items-end"><div class="col-12 col-md-4"><div class="workspace-floating-field"><input id="payroll-period-search" class="form-control" name="period_q" value="{{ $filters['period_q'] ?? '' }}" placeholder="Nama periode"><label class="form-label" for="payroll-period-search">Cari periode</label></div></div><div class="col-6 col-md-3"><div class="workspace-floating-field"><select id="payroll-period-company" class="form-select" name="period_company"><option value="">Semua perusahaan</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected((string) ($filters['period_company'] ?? '') === (string) $company->id)>{{ $company->name }}</option>@endforeach</select><label class="form-label" for="payroll-period-company">Perusahaan</label></div></div><div class="col-6 col-md-2"><div class="workspace-floating-field"><select id="payroll-period-status" class="form-select" name="period_status"><option value="">Semua status</option><option value="open" @selected(($filters['period_status'] ?? '') === 'open')>Terbuka</option><option value="closed" @selected(($filters['period_status'] ?? '') === 'closed')>Ditutup</option></select><label class="form-label" for="payroll-period-status">Status</label></div></div><div class="col-6 col-md-1"><div class="workspace-floating-field"><select id="payroll-limit" name="limit" class="form-select">@foreach([10,25,50,100] as $limit)<option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }}</option>@endforeach</select><label class="form-label" for="payroll-limit">Baris</label></div></div><div class="col-6 col-md-2"><div class="workspace-filter-actions"><a href="{{ route('workspace.hris.payroll', $selectedPeriod ? ['period' => $selectedPeriod->getKey()] : []) }}" class="btn btn-sm btn-outline-secondary">Reset</a><button class="btn btn-sm btn-primary" type="submit">Terapkan</button></div></div>@if($selectedPeriod)<input type="hidden" name="period" value="{{ $selectedPeriod->getKey() }}">@endif<input type="hidden" name="period_sort" value="{{ $periodSort }}"><input type="hidden" name="period_direction" value="{{ $periodDirection }}"><input type="hidden" name="period_page" value="1"></div></form></div>
            <div class="table-responsive"><table class="table align-middle mb-0 workspace-data-table" style="--workspace-table-min-width: 760px"><thead><tr><th><a href="{{ $periodSortUrl('name') }}" class="workspace-sort-link">Periode {{ $periodSort === 'name' ? ($periodDirection === 'asc' ? '↑' : '↓') : '' }}</a></th><th><a href="{{ $periodSortUrl('company_id') }}" class="workspace-sort-link">Perusahaan {{ $periodSort === 'company_id' ? ($periodDirection === 'asc' ? '↑' : '↓') : '' }}</a></th><th><a href="{{ $periodSortUrl('start_date') }}" class="workspace-sort-link">Rentang tanggal {{ $periodSort === 'start_date' ? ($periodDirection === 'asc' ? '↑' : '↓') : '' }}</a></th><th><a href="{{ $periodSortUrl('status') }}" class="workspace-sort-link">Status {{ $periodSort === 'status' ? ($periodDirection === 'asc' ? '↑' : '↓') : '' }}</a></th><th class="text-end">Aksi</th></tr></thead><tbody>
                @forelse($periods as $period)
                    <tr><td class="fw-semibold">{{ $period->name }}</td><td>{{ $periodCompanyNames[$period->company_id] ?? 'Perusahaan' }}</td><td>{{ $period->start_date->format('d/m/Y') }} – {{ $period->end_date->format('d/m/Y') }}</td><td><span class="badge text-bg-{{ $period->status === 'open' ? 'success' : 'secondary' }}">{{ $period->status === 'open' ? 'Terbuka' : 'Ditutup' }}</span></td><td class="text-end"><a class="btn btn-sm {{ $selectedPeriod?->is($period) ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ request()->fullUrlWithQuery(['period' => $period->getKey(), 'limit' => $perPage, 'eligible_page' => 1, 'recorded_page' => 1]) }}">{{ $selectedPeriod?->is($period) ? 'Dipilih' : 'Pilih' }}</a></td></tr>
                @empty<tr><td colspan="6" class="text-center text-secondary py-4">Belum ada periode penggajian. Buat periode untuk mulai menarik lembur yang sudah disetujui.</td></tr>@endforelse
            </tbody></table></div>
            <div class="card-footer bg-white workspace-list-pagination"><div class="workspace-pagination-summary">Menampilkan <strong>{{ $periods->firstItem() ?? 0 }}</strong>–<strong>{{ $periods->lastItem() ?? 0 }}</strong> dari <strong>{{ $periods->total() }}</strong> periode</div>{{ $periods->onEachSide(1)->links() }}</div>
        </section>
    </div>
</div>

@endif

@if($detailPage && $selectedPeriod)
    <a href="{{ route('workspace.hris.payroll') }}" class="btn btn-sm btn-outline-secondary mb-3 payroll-detail-back"><span aria-hidden="true">←</span> Kembali ke daftar periode</a>
    <section class="card border-0 shadow-sm mb-4 payroll-period-hero">
        <div class="card-body p-3 p-lg-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 payroll-period-hero-heading">
                <div><div class="workspace-eyebrow">{{ $selectedCompany?->name ?? 'Perusahaan' }} · {{ $selectedPeriod->start_date->format('d/m/Y') }} – {{ $selectedPeriod->end_date->format('d/m/Y') }}</div><h2 class="h5 mb-1">{{ $selectedPeriod->name }}</h2><p class="text-secondary small mb-0">Penarikan berdasarkan tanggal persetujuan final HR.</p><div class="accordion mt-2" id="payroll-selected-date-reference"><div class="accordion-item border rounded-3 overflow-hidden"><h3 class="accordion-header"><button class="accordion-button collapsed py-2 small" type="button" data-bs-toggle="collapse" data-bs-target="#payroll-selected-date-reference-panel" aria-expanded="false" aria-controls="payroll-selected-date-reference-panel">Acuan tanggal penarikan</button></h3><div id="payroll-selected-date-reference-panel" class="accordion-collapse collapse"><div class="accordion-body small text-secondary">Rincian ditarik bila tanggal persetujuan final HR (`hr_approved_at`) berada dalam rentang periode ini. Tanggal kerja menunjukkan kapan lembur dilaksanakan dan tidak menentukan periode payroll.</div></div></div></div></div>
                <div class="d-flex align-items-center gap-2 payroll-period-actions">
                    @if($canViewPayrollAuditTrail)
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#payroll-period-audit-modal">Riwayat perubahan</button>
                    @endif
                    @if(auth()->user()?->hasRole('super_admin') || auth()->user()?->can('print_hris_overtime'))
                        <a href="{{ route('workspace.hris.payroll.periods.print', $selectedPeriod) }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="16" height="16"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-4a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v4a2 2 0 0 1-2 2h-2M7 14h10v7H7z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M18 11h.01" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>Pratinjau cetak</a>
                    @endif
                    @if($selectedPeriod->status === 'open' && $canManagePayroll)
                        <form method="POST" action="{{ route('workspace.hris.payroll.periods.close', $selectedPeriod) }}" data-confirm="Tutup periode ini? Lembur yang belum dicatat tetap dapat ditinjau selama periode terbuka." data-confirm-action="Tutup periode">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Tutup periode</button></form>
                    @elseif($selectedPeriod->status === 'closed' && $canManagePayroll)
                        <span class="badge payroll-period-status-badge is-closed">Periode ditutup</span>
                        <form method="POST" action="{{ route('workspace.hris.payroll.periods.reopen', $selectedPeriod) }}" class="d-flex align-items-center gap-2" data-client-validation="overtime-payroll-reopen" data-confirm="Periode akan dibuka kembali agar lembur terlambat dapat dicatat." data-confirm-action="Buka kembali" novalidate>@csrf<div><input class="form-control form-control-sm @error('reason') is-invalid @enderror" name="reason" type="text" value="{{ old('reason') }}" maxlength="500" minlength="10" placeholder="Alasan membuka kembali" aria-label="Alasan membuka kembali periode" required>@error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror</div><button class="btn btn-sm btn-outline-primary" type="submit">Buka kembali</button></form>
                    @elseif($selectedPeriod->status === 'closed')
                        <span class="badge payroll-period-status-badge is-closed">Periode ditutup</span>
                    @endif
                </div>
            </div>
            <div class="row g-3 payroll-period-metrics">
                <div class="col-6 col-xl-3"><div class="payroll-summary-stat is-pending card border-0 p-3 h-100"><span><i aria-hidden="true">◷</i>{{ $selectedPeriod->status === 'open' ? 'Pengajuan siap dicatat' : 'Belum dicatat' }}</span><strong data-payroll-eligible-count>{{ $eligibleEntries?->total() ?? 0 }}</strong><small><span data-payroll-eligible-duration>{{ intdiv($eligibleMinutes, 60) }}j {{ $eligibleMinutes % 60 }}m</span> total lembur</small></div></div>
                <div class="col-6 col-xl-3"><div class="payroll-summary-stat is-recorded card border-0 p-3 h-100"><span><i aria-hidden="true">✓</i>Sudah dicatat</span><strong data-payroll-recorded-count>{{ $recordedCount ?? 0 }}</strong><small><span data-payroll-recorded-duration>{{ intdiv($recordedMinutes, 60) }}j {{ $recordedMinutes % 60 }}m</span> total lembur</small></div></div>
                <div class="col-6 col-xl-3"><div class="payroll-summary-stat is-period card border-0 p-3 h-100"><span><i aria-hidden="true">▦</i>Rentang periode</span><strong class="is-date-range">{{ $selectedPeriod->start_date->format('d M') }} – {{ $selectedPeriod->end_date->format('d M Y') }}</strong><small>{{ $selectedCompany?->name ?? 'Perusahaan' }}</small></div></div>
                <div class="col-6 col-xl-3"><div class="payroll-summary-stat is-status is-{{ $selectedPeriod->status }} card border-0 p-3 h-100"><span><i aria-hidden="true">●</i>Status periode</span><strong class="is-status-value">@if($selectedPeriod->status === 'open') Terbuka @else <span class="badge payroll-period-status-badge is-closed">Ditutup</span> @endif</strong><small>{{ $selectedPeriod->status === 'open' ? 'Pencatatan dapat dilanjutkan' : 'Perlu dibuka kembali untuk mencatat' }}</small></div></div>
            </div>
        </div>
    </section>

    @if($canViewPayrollAuditTrail)
        <div class="modal fade" id="payroll-period-audit-modal" tabindex="-1" aria-labelledby="payroll-period-audit-title" aria-hidden="true" data-audit-url="{{ route('workspace.hris.payroll.periods.audit-events', $selectedPeriod) }}">
            <div class="modal-dialog modal-lg modal-dialog-scrollable payroll-audit-dialog">
                <div class="modal-content border-0 shadow payroll-audit-modal">
                    <div class="modal-header payroll-audit-header"><div class="payroll-audit-header-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 8v4l2.7 1.7M20 12a8 8 0 1 1-2.34-5.66M20 4v5h-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></div><div class="flex-grow-1"><h2 class="modal-title fs-5" id="payroll-period-audit-title">Riwayat perubahan</h2><p class="small mb-0">{{ $selectedPeriod->name }}</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                    <div class="modal-body">
                        <div class="text-secondary small" data-payroll-audit-loading role="status" hidden>Memuat riwayat perubahan…</div>
                        <div class="alert alert-danger py-2" data-payroll-audit-error role="alert" hidden>Riwayat perubahan tidak dapat dimuat. Coba buka kembali dialog ini.</div>
                        <div data-payroll-audit-content></div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <section class="workspace-table-card mb-4 payroll-detail-table-card payroll-eligible-card" data-workspace-ajax-table data-page-param="eligible_page" data-table-key="eligible" data-table-label="pengajuan lembur">
        <div class="card-header bg-white"><div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2"><div><h2 class="h6 mb-0">Lembur disetujui yang belum dicatat</h2><small class="text-secondary">Pilih pengajuan; buka baris untuk meninjau rincian tanggal dan jam.</small></div>@if($selectedPeriod->status === 'open' && $canManagePayroll)<form method="POST" action="{{ route('workspace.hris.payroll.periods.entries.record-eligible', $selectedPeriod) }}" data-workspace-ajax-mutation data-confirm="Semua rincian lembur disetujui yang belum dicatat dalam periode ini akan ditarik dan dicatat. Lanjutkan?" data-confirm-action="Tarik &amp; catat semua">@csrf<button type="submit" class="btn btn-sm btn-outline-primary">Tarik &amp; catat semua</button></form>@endif</div>
            <form method="GET" action="{{ route('workspace.hris.payroll.periods.show', $selectedPeriod) }}" class="workspace-list-filter-form" data-workspace-ajax-filter>@include('modules.partials.query-hidden-inputs', ['queryHiddenValues' => request()->except(['period', 'eligible_q', 'eligible_sort', 'eligible_direction', 'eligible_page', 'period_page', 'recorded_page', 'limit', 'partial', 'table'])])<input type="hidden" name="period" value="{{ $selectedPeriod->getKey() }}"><input type="hidden" name="table" value="eligible"><div class="row g-2 align-items-end"><div class="col-12 col-md-4"><div class="workspace-floating-field"><input id="payroll-eligible-search" class="form-control" name="eligible_q" value="{{ $filters['eligible_q'] ?? '' }}" placeholder="Karyawan, nomor pengajuan, atau uraian"><label class="form-label" for="payroll-eligible-search">Cari pengajuan</label></div></div><div class="col-6 col-md-3"><div class="workspace-floating-field"><select id="payroll-eligible-sort" class="form-select" name="eligible_sort"><option value="work_date" @selected($eligibleSort === 'work_date')>Tanggal kerja</option><option value="employee" @selected($eligibleSort === 'employee')>Karyawan</option><option value="request_number" @selected($eligibleSort === 'request_number')>Nomor pengajuan</option><option value="hr_approved_at" @selected($eligibleSort === 'hr_approved_at')>Disetujui HR</option><option value="duration_minutes" @selected($eligibleSort === 'duration_minutes')>Durasi</option></select><label class="form-label" for="payroll-eligible-sort">Urutkan</label></div></div><div class="col-6 col-md-2"><div class="workspace-floating-field"><select id="payroll-eligible-direction" class="form-select" name="eligible_direction"><option value="asc" @selected($eligibleDirection === 'asc')>Naik</option><option value="desc" @selected($eligibleDirection === 'desc')>Turun</option></select><label class="form-label" for="payroll-eligible-direction">Arah</label></div></div><div class="col-6 col-md-1"><div class="workspace-floating-field"><select id="payroll-eligible-limit" name="limit" class="form-select">@foreach([10,25,50,100] as $limit)<option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }}</option>@endforeach</select><label class="form-label" for="payroll-eligible-limit">Baris</label></div></div><div class="col-6 col-md-2"><div class="workspace-filter-actions"><a href="{{ route('workspace.hris.payroll.periods.show', $selectedPeriod) }}" data-workspace-ajax-reset class="btn btn-sm btn-outline-secondary">Reset</a><button class="btn btn-sm btn-primary" type="submit">Terapkan</button></div></div></div></form>
        </div><div class="small text-secondary px-3 py-2 d-none" data-workspace-ajax-loading role="status">Memuat pengajuan…</div><div class="alert alert-danger d-none mx-3 mt-2" data-workspace-ajax-error role="alert"></div><div data-workspace-ajax-table-container>@include('modules.partials.hris-payroll-eligible-table-v2', ['eligibleRequests' => $eligibleEntries])</div>
    </section>

    <section class="workspace-table-card payroll-detail-table-card payroll-recorded-card" data-workspace-ajax-table data-page-param="recorded_page" data-table-key="recorded" data-table-label="rincian yang sudah dicatat">
        <div class="card-header bg-white"><div class="mb-2"><h2 class="h6 mb-0">Rincian yang sudah dicatat</h2><small class="text-secondary">Satu baris per pengajuan; buka rincian untuk meninjau atau membatalkan pencatatan.</small></div><form method="GET" action="{{ route('workspace.hris.payroll.periods.show', $selectedPeriod) }}" class="workspace-list-filter-form" data-workspace-ajax-filter>@include('modules.partials.query-hidden-inputs', ['queryHiddenValues' => request()->except(['period', 'recorded_q', 'recorded_sort', 'recorded_direction', 'recorded_page', 'period_page', 'eligible_page', 'limit', 'partial', 'table'])])<input type="hidden" name="period" value="{{ $selectedPeriod->getKey() }}"><input type="hidden" name="table" value="recorded"><div class="row g-2 align-items-end"><div class="col-12 col-md-4"><div class="workspace-floating-field"><input id="payroll-recorded-search" class="form-control" name="recorded_q" value="{{ $filters['recorded_q'] ?? '' }}" placeholder="Karyawan, nomor pengajuan, atau uraian"><label class="form-label" for="payroll-recorded-search">Cari rincian</label></div></div><div class="col-6 col-md-2"><div class="workspace-floating-field"><select id="payroll-recorded-sort" class="form-select" name="recorded_sort"><option value="employee" @selected($recordedSort === 'employee')>Karyawan</option><option value="request_number" @selected($recordedSort === 'request_number')>Pengajuan</option><option value="work_date" @selected($recordedSort === 'work_date')>Tanggal kerja</option><option value="duration_minutes" @selected($recordedSort === 'duration_minutes')>Durasi</option><option value="recorded_at" @selected($recordedSort === 'recorded_at')>Waktu dicatat</option></select><label class="form-label" for="payroll-recorded-sort">Urutkan</label></div></div><div class="col-6 col-md-2"><div class="workspace-floating-field"><select id="payroll-recorded-direction" class="form-select" name="recorded_direction"><option value="asc" @selected($recordedDirection === 'asc')>Naik</option><option value="desc" @selected($recordedDirection === 'desc')>Turun</option></select><label class="form-label" for="payroll-recorded-direction">Arah</label></div></div><div class="col-6 col-md-1"><div class="workspace-floating-field"><select id="payroll-recorded-limit" name="limit" class="form-select">@foreach([10,25,50,100] as $limit)<option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }}</option>@endforeach</select><label class="form-label" for="payroll-recorded-limit">Baris</label></div></div><div class="col-6 col-md-3"><div class="workspace-filter-actions"><a href="{{ route('workspace.hris.payroll.periods.show', $selectedPeriod) }}" data-workspace-ajax-reset class="btn btn-sm btn-outline-secondary">Reset</a><button class="btn btn-sm btn-primary" type="submit">Terapkan</button></div></div></div></form></div>
        <div class="small text-secondary px-3 py-2 d-none" data-workspace-ajax-loading role="status">Memuat rincian…</div><div class="alert alert-danger d-none mx-3 mt-2" data-workspace-ajax-error role="alert"></div><div data-workspace-ajax-table-container>@include('modules.partials.hris-payroll-recorded-table-v3', ['recordedEntries' => $recordedEntries])</div>
    </section>
@endif

<script>
document.addEventListener('change', (event) => {
    const input = event.target;
    if (input.matches('[data-payroll-request]')) {
        input.closest('.payroll-request-row')?.classList.toggle('is-selected', input.checked);
        return;
    }
    if (input.matches('[data-payroll-select-all]')) {
        const root = input.closest('[data-workspace-ajax-table]');
        root?.querySelectorAll('[data-payroll-request]').forEach((checkbox) => {
            checkbox.checked = input.checked;
            checkbox.closest('.payroll-request-row')?.classList.toggle('is-selected', input.checked);
        });
        return;
    }
    if (input.matches('[data-payroll-recorded-request]')) {
        const root = input.closest('[data-workspace-ajax-table]');
        input.closest('.payroll-request-row')?.classList.toggle('is-selected', input.checked);
        syncRecordedPayrollSelection(root);
        return;
    }
    if (input.matches('[data-payroll-recorded-select-all]')) {
        const root = input.closest('[data-workspace-ajax-table]');
        root?.querySelectorAll('[data-payroll-recorded-request]').forEach((checkbox) => {
            checkbox.checked = input.checked;
            checkbox.closest('.payroll-request-row')?.classList.toggle('is-selected', input.checked);
        });
        syncRecordedPayrollSelection(root);
    }
});
const payrollAuditModal = document.querySelector('#payroll-period-audit-modal');
payrollAuditModal?.addEventListener('show.bs.modal', async () => {
    const loading = payrollAuditModal.querySelector('[data-payroll-audit-loading]');
    const error = payrollAuditModal.querySelector('[data-payroll-audit-error]');
    const content = payrollAuditModal.querySelector('[data-payroll-audit-content]');
    loading.hidden = false;
    error.hidden = true;
    content.replaceChildren();
    try {
        const response = await fetch(payrollAuditModal.dataset.auditUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!response.ok) throw new Error('Audit request failed');
        const payload = await response.json();
        content.innerHTML = payload.html;
    } catch {
        error.hidden = false;
    } finally {
        loading.hidden = true;
    }
});
function syncRecordedPayrollSelection(root) {
    if (!root) return;
    const checkboxes = [...root.querySelectorAll('[data-payroll-recorded-request]')];
    const selectedCount = checkboxes.filter((checkbox) => checkbox.checked).length;
    const selectAll = root.querySelector('[data-payroll-recorded-select-all]');
    const submit = root.querySelector('[data-payroll-recorded-bulk-submit]');
    const count = root.querySelector('[data-payroll-recorded-selected-count]');
    if (selectAll) {
        selectAll.checked = checkboxes.length > 0 && selectedCount === checkboxes.length;
        selectAll.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
    }
    if (submit) submit.disabled = selectedCount === 0;
    if (count) count.textContent = String(selectedCount);
}
document.addEventListener('submit',event=>{const form=event.target;if(!(form instanceof HTMLFormElement)||!form.dataset.clientValidation?.startsWith('overtime-payroll-'))return;form.querySelectorAll('.payroll-client-validation-error').forEach(item=>item.remove());form.querySelectorAll('.payroll-client-invalid').forEach(field=>{field.classList.remove('payroll-client-invalid','is-invalid')});const value=name=>form.querySelector(`[name="${name}"]`)?.value?.trim()||'';const errors=[];const addError=(name,message,target=form.querySelector(`[name="${name}"]`))=>{if(!target)return;target.classList.add('payroll-client-invalid','is-invalid');const container=target.closest('.workspace-floating-field')||target.parentElement;const feedback=document.createElement('div');feedback.className='invalid-feedback d-block payroll-client-validation-error';feedback.textContent=message;container?.append(feedback);errors.push(target)};if(form.dataset.clientValidation==='overtime-payroll-period'){if(!value('company_id'))addError('company_id','Perusahaan wajib dipilih.');if(!value('name'))addError('name','Nama periode wajib diisi.');else if(value('name').length>120)addError('name','Nama periode maksimal 120 karakter.');if(!value('start_date'))addError('start_date','Tanggal mulai wajib diisi.');if(!value('end_date'))addError('end_date','Tanggal akhir wajib diisi.');else if(value('start_date')&&value('end_date')<value('start_date'))addError('end_date','Tanggal akhir tidak boleh sebelum tanggal mulai.');}if(form.dataset.clientValidation==='overtime-payroll-entries'&&!form.querySelector('[name="request_ids[]"]:checked'))addError('request_ids[]','Pilih minimal satu pengajuan lembur yang akan dicatat.',form.querySelector('[data-payroll-select-all]'));if(form.dataset.clientValidation==='overtime-payroll-reopen'){if(value('reason').length<10)addError('reason','Alasan membuka kembali minimal 10 karakter.');else if(value('reason').length>500)addError('reason','Alasan membuka kembali maksimal 500 karakter.')}if(errors.length){event.preventDefault();event.stopImmediatePropagation();errors[0].scrollIntoView({behavior:'smooth',block:'center'});errors[0].focus({preventScroll:true})}},true);
</script>
@endsection

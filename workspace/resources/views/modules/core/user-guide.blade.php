@extends('layouts.app', ['title' => 'Panduan Pengguna'])

@section('content')
@php($appBaseUrl = rtrim(config('app.url'), '/'))
<div class="workspace-user-guide">
    <header class="workspace-user-guide-header">
        <div class="text-uppercase text-secondary small fw-semibold mb-2">Core · Bantuan Workspace</div>
        <h1 class="h3 mb-1">Panduan pengguna</h1>
        <p class="text-secondary mb-0">Panduan awal Workspace serta petunjuk penggunaan modul Company dan HRIS.</p>
    </header>

    <div class="workspace-user-guide-layout">
        <aside class="workspace-user-guide-sidebar offcanvas offcanvas-md offcanvas-start" tabindex="-1" id="workspaceUserGuideSidebar" aria-labelledby="workspaceUserGuideSidebarTitle">
            <div class="offcanvas-header workspace-user-guide-mobile-header d-md-none">
                <h2 class="offcanvas-title h5 mb-0" id="workspaceUserGuideSidebarTitle">Daftar panduan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup menu panduan"></button>
            </div>
            <div class="workspace-user-guide-sidebar-title">Modul</div>
            @foreach($modules as $moduleKey => $module)
                <details class="workspace-user-guide-module {{ $activeModule === $moduleKey ? 'is-active' : '' }}" @if($activeModule === $moduleKey) open @endif>
                    <summary class="workspace-user-guide-module-link">
                        <span>{{ $module['label'] }}</span>
                        <span class="workspace-user-guide-count">{{ collect($module['groups'])->sum(fn ($group) => count($group['items'])) }}</span>
                    </summary>
                    <nav class="workspace-user-guide-groups" aria-label="Kelompok fitur {{ $module['label'] }}">
                        @foreach($module['groups'] as $groupKey => $group)
                            <details class="workspace-user-guide-group {{ $activeModule === $moduleKey && $activeGroup === $groupKey ? 'is-active' : '' }}" @if($activeModule === $moduleKey && $activeGroup === $groupKey) open @endif>
                                <summary class="workspace-user-guide-group-link">{{ $group['label'] }}</summary>
                                <div class="workspace-user-guide-subnav">
                                    @foreach($group['items'] as $featureKey)
                                        @php($item = $module['items'][$featureKey])
                                        <a href="{{ route('workspace.user-guide', ['module' => $moduleKey, 'group' => $groupKey, 'feature' => $featureKey]) }}" class="workspace-user-guide-subnav-link {{ $activeModule === $moduleKey && $activeFeature === $featureKey ? 'is-active' : '' }}" @if($activeModule === $moduleKey && $activeFeature === $featureKey) aria-current="page" @endif>{{ $item['label'] }}</a>
                                    @endforeach
                                </div>
                            </details>
                        @endforeach
                    </nav>
                </details>
            @endforeach
        </aside>

        <main class="workspace-user-guide-content">
            <div class="workspace-user-guide-breadcrumb"><span>{{ $moduleData['label'] }}</span><span aria-hidden="true">/</span><span>{{ $groupData['label'] }}</span><span aria-hidden="true">/</span><span>{{ $page['label'] }}</span></div>
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                <div><h2 class="h4 mb-2">{{ $page['title'] }}</h2><p class="text-secondary mb-0">{{ $page['intro'] }}</p></div>
                @if(Route::has($page['route']))<a href="{{ route($page['route']) }}" class="btn btn-sm btn-outline-primary workspace-user-guide-open">Buka fitur <span aria-hidden="true">↗</span></a>@endif
            </div>

            @if(!empty($page['links']))
                <div class="d-flex flex-wrap gap-2 mb-4" aria-label="Tautan akses Workspace">
                    @foreach($page['links'] as $link)
                        @php($appUrl = $appBaseUrl . '/' . ltrim($link['path'], '/'))
                        <div class="d-flex flex-column align-items-start gap-1">
                            <a href="{{ $appUrl }}" class="btn btn-sm btn-outline-primary">{{ $link['label'] }}</a>
                            <small class="text-secondary">{{ $appUrl }}</small>
                        </div>
                    @endforeach
                </div>
            @endif

            @if(!empty($page['install_help_button']))
                <div class="mb-4">
                    <button class="btn btn-sm btn-primary" type="button" data-pwa-help-open>
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M12 7v7m-3-3 3 3 3-3M10 18h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Buka petunjuk pemasangan
                    </button>
                </div>
            @endif

            @if(!empty($page['image']))
                <details class="workspace-user-guide-image-disclosure">
                    <summary>{{ $page['image_label'] ?? 'Lihat tangkapan layar' }}</summary>
                    <figure class="workspace-user-guide-preview">
                        @php($pageImageAlt = $page['image_alt'] ?? ('Tampilan ' . $page['label']))
                        <img src="{{ asset($page['image']) . '?v=' . ($page['image_version'] ?? '20261223') }}" alt="{{ $pageImageAlt }}" loading="lazy" decoding="async">
                        <figcaption>{{ $page['image_caption'] ?? ('Tampilan terbaru halaman ' . $page['label'] . ' pada Workspace versi web.') }}</figcaption>
                    </figure>
                </details>
                <div class="workspace-user-guide-image-open-row">
                    <button type="button" class="workspace-user-guide-preview-open" data-workspace-image-zoom data-image-src="{{ asset($page['image']) . '?v=' . ($page['image_version'] ?? '20261223') }}" data-image-alt="{{ $pageImageAlt }}" aria-label="Lihat gambar: {{ $page['label'] }}" title="Lihat gambar {{ $page['label'] }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/></svg> Lihat gambar
                    </button>
                </div>
            @endif

            @foreach($page['additional_images'] ?? [] as $additionalImage)
                @php($additionalImageAlt = $additionalImage['alt'] ?? ('Tangkapan layar ' . $page['label']))
                <details class="workspace-user-guide-image-disclosure">
                    <summary>{{ $additionalImage['label'] ?? 'Lihat tangkapan layar tambahan' }}</summary>
                    <figure class="workspace-user-guide-preview">
                        <img src="{{ asset($additionalImage['image']) . '?v=' . ($page['image_version'] ?? '20261224') }}" alt="{{ $additionalImageAlt }}" loading="lazy" decoding="async">
                        <figcaption>{{ $additionalImage['caption'] ?? $additionalImageAlt }}</figcaption>
                    </figure>
                </details>
                <div class="workspace-user-guide-image-open-row">
                    <button type="button" class="workspace-user-guide-preview-open" data-workspace-image-zoom data-image-src="{{ asset($additionalImage['image']) . '?v=' . ($page['image_version'] ?? '20261224') }}" data-image-alt="{{ $additionalImageAlt }}" aria-label="Lihat gambar: {{ $additionalImageAlt }}" title="Lihat gambar tambahan">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/></svg> Lihat gambar
                    </button>
                </div>
            @endforeach

            @if(!empty($page['purpose']) || !empty($page['features']))
                <section class="workspace-user-guide-section workspace-user-guide-feature-overview" aria-labelledby="guide-purpose-title">
                    <h3 id="guide-purpose-title">Fungsi dan isi halaman</h3>
                    @if(!empty($page['purpose']))<p>{{ $page['purpose'] }}</p>@endif
                    @if(!empty($page['features']))<ul>@foreach($page['features'] as $feature)<li>{{ $feature }}</li>@endforeach</ul>@endif
                </section>
            @endif

            @if(!empty($page['revision_types']))
                <section class="workspace-user-guide-section workspace-user-guide-revision-types" aria-labelledby="guide-revision-types-title">
                    <h3 id="guide-revision-types-title">Jenis revisi dan dampaknya</h3>
                    <div class="workspace-user-guide-revision-grid">
                        @foreach($page['revision_types'] as $revisionType)
                            <article class="workspace-user-guide-revision-card">
                                <h4>{{ $revisionType['name'] }}</h4>
                                <p>{{ $revisionType['description'] }}</p>
                                <p><strong>Dampak alur:</strong> {{ $revisionType['effect'] }}</p>
                            </article>
                        @endforeach
                    </div>
                    @if(!empty($page['revision_image']))
                        <details class="workspace-user-guide-image-disclosure">
                            <summary>Lihat proses memilih jenis revisi</summary>
                            <figure class="workspace-user-guide-preview">
                                @php($revisionImageAlt = $page['revision_image_alt'] ?? 'Dialog pemilihan jenis revisi')
                                <img src="{{ asset($page['revision_image']) . '?v=20261223-revision' }}" alt="{{ $revisionImageAlt }}" loading="lazy" decoding="async">
                                <figcaption>{{ $page['revision_image_caption'] ?? 'Contoh dialog pemilihan jenis revisi.' }}</figcaption>
                            </figure>
                        </details>
                        <div class="workspace-user-guide-image-open-row">
                            <button type="button" class="workspace-user-guide-preview-open" data-workspace-image-zoom data-image-src="{{ asset($page['revision_image']) . '?v=20261223-revision' }}" data-image-alt="{{ $revisionImageAlt }}" aria-label="Lihat gambar: proses memilih jenis revisi" title="Lihat gambar proses memilih jenis revisi">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/></svg> Lihat gambar
                            </button>
                        </div>
                    @endif
                    @if(!empty($page['revision_help']))
                        <div class="workspace-user-guide-revision-help"><strong>Jika pengajuan Anda diminta revisi</strong><p>{{ $page['revision_help'] }}</p></div>
                    @endif
                </section>
            @endif

            <section class="workspace-user-guide-section" aria-labelledby="guide-steps-title">
                <h3 id="guide-steps-title">Langkah penggunaan</h3>
                <ol class="workspace-user-guide-steps">
                    @php($stepCropCatalog = [
                        ['match' => 'tambah perusahaan', 'image' => 'tambah-perusahaan', 'label' => 'Menu Tambah perusahaan'],
                        ['match' => 'tambah vendor', 'image' => 'tambah-vendor', 'label' => 'Menu Tambah vendor'],
                        ['match' => 'tambah karyawan', 'image' => 'tambah-karyawan', 'label' => 'Menu Tambah karyawan'],
                        ['match' => 'dari hris, buka manajemen kehadiran', 'image' => 'hris-leave-navigation-detailed', 'label' => 'Navigasi HRIS ke Cuti & Sakit dengan pemilih modul dan menu yang diklik diberi kotak merah'],
                        ['match' => 'buka hris lalu pilih manajemen kehadiran', 'image' => 'hris-leave-navigation-detailed', 'label' => 'Navigasi HRIS ke Cuti & Sakit dengan pemilih modul dan menu yang diklik diberi kotak merah'],
                        ['match' => 'tulis alasan', 'image' => 'leave-reason', 'label' => 'Kolom alasan pengajuan cuti'],
                        ['match' => 'masukkan email dan kata sandi', 'image' => 'core-start-login-form', 'label' => 'Formulir login Workspace dengan field email, kata sandi, dan tombol Masuk ke Workspace'],
                        ['match' => 'buat baru', 'image' => 'buat-baru', 'label' => 'Tombol Buat Baru'],
                        ['match' => 'pilih keperluan', 'image' => 'claim-purpose-choice', 'label' => 'Pilihan keperluan reimbursement'],
                        ['match' => 'tujuan atau keterangan', 'image' => 'claim-purpose-description', 'label' => 'Kolom tujuan atau keterangan'],
                        ['match' => 'tanggal nota', 'image' => 'claim-expense-fields', 'label' => 'Bagian rincian reimbursement'],
                        ['match' => 'lampirkan bukti', 'image' => 'claim-expense-fields', 'label' => 'Bagian rincian dan lampiran bukti'],
                        ['match' => 'periksa nominal', 'image' => 'claim-total', 'label' => 'Total pengajuan reimbursement'],
                        ['match' => 'dari daftar manajemen claim', 'image' => 'claim-list-ajukan', 'label' => 'Tombol Ajukan pada daftar claim'],
                        ['match' => 'pilih jenis cuti', 'image' => 'leave-type-choice', 'label' => 'Pilihan jenis cuti atau sakit'],
                        ['match' => 'dokumen untuk pengajuan sakit', 'image' => 'leave-documents', 'label' => 'Bagian dokumen pendukung'],
                        ['match' => 'satu atau beberapa tanggal', 'image' => 'leave-date-entry', 'label' => 'Bagian tanggal pengajuan'],
                        ['match' => 'konfirmasi tugas', 'image' => 'leave-date-entry', 'label' => 'Konfirmasi hari libur dan tanggal pengajuan'],
                        ['match' => 'alasan yang menjelaskan', 'image' => 'leave-reason', 'label' => 'Kolom alasan pengajuan'],
                        ['match' => 'periksa informasi karyawan dan alur persetujuan', 'image' => 'leave-approval-info', 'label' => 'Ringkasan karyawan dan alur persetujuan'],
                        ['match' => 'dari daftar cuti & sakit', 'image' => 'leave-ajukan', 'label' => 'Tombol Ajukan pada daftar cuti dan sakit'],
                        ['match' => 'dari daftar lembur', 'image' => 'overtime-ajukan', 'label' => 'Tombol Ajukan pada daftar lembur'],
                        ['match' => 'pilih ajukan untuk membuka form baru', 'image' => 'leave-ajukan', 'label' => 'Tombol Ajukan pada daftar cuti dan sakit'],
                        ['match' => 'pilih ajukan untuk membuka form lembur', 'image' => 'overtime-ajukan', 'label' => 'Tombol Ajukan pada daftar lembur'],
                        ['match' => 'filter nomor pengajuan untuk menemukan permohonan', 'image' => 'leave-list-filtered', 'path' => 'images/user-guide/hris-leave-list-filtered.png', 'label' => 'Panel filter Cuti & Sakit dengan kotak merah pada field Kata kunci untuk nama, NIP, atau nomor pengajuan'],
                        ['match' => 'pilih jenis lembur', 'image' => 'overtime-type-location', 'label' => 'Bagian jenis dan lokasi lembur'],
                        ['match' => 'isi tanggal, jam mulai', 'image' => 'overtime-detail-fields', 'label' => 'Bagian rincian waktu dan pekerjaan lembur'],
                        ['match' => 'tambah rincian jika ada', 'image' => 'overtime-add-detail', 'label' => 'Tombol Tambah rincian lembur'],
                        ['match' => 'periksa durasi', 'image' => 'overtime-detail-fields', 'label' => 'Rincian dan durasi lembur'],
                        ['match' => 'informasi alur persetujuan', 'image' => 'overtime-approval-info', 'label' => 'Informasi alur persetujuan lembur'],
                        ['match' => 'gunakan pencarian atau filter untuk menemukan permohonan', 'image' => 'overtime-list-filters', 'label' => 'Filter daftar lembur'],
                        ['match' => 'atur filter periode atau status', 'image' => 'overtime-list-filters', 'label' => 'Filter periode dan status lembur'],
                        ['match' => 'buka detail untuk memeriksa rincian kerja', 'image' => 'overtime-list-filters', 'label' => 'Daftar pengajuan lembur dan kolom detail'],
                        ['match' => 'buka detail untuk memeriksa tanggal', 'image' => 'leave-row-actions', 'label' => 'Menu detail pengajuan cuti atau sakit'],
                        ['match' => 'buka detail untuk memeriksa tanggal, durasi, status, dan riwayat proses', 'image' => 'leave-list-action-open', 'path' => 'images/user-guide/hris-leave-list-action-open.png', 'label' => 'Baris Cuti & Sakit hasil pencarian dengan dropdown menu aksi terbuka'],
                        ['match' => 'terapkan', 'image' => 'filter-actions-reset-apply', 'path' => 'images/user-guide/steps/filter-actions-reset-apply.png', 'label' => 'Tombol Reset dan Terapkan dalam satu kelompok filter'],
                        ['match' => 'reset', 'image' => 'filter-actions-reset-apply', 'path' => 'images/user-guide/steps/filter-actions-reset-apply.png', 'label' => 'Tombol Reset dan Terapkan dalam satu kelompok filter'],
                        ['match' => 'simpan draft', 'image' => 'simpan-draft', 'label' => 'Tombol Simpan draft'],
                        ['match' => 'kirim pengajuan', 'image' => 'kirim-pengajuan', 'label' => 'Tombol Kirim pengajuan'],
                        ['match' => 'kirim ke atasan', 'image' => 'kirim-pengajuan', 'label' => 'Tombol kirim pengajuan'],
                        ['match' => 'setujui', 'image' => 'setujui', 'label' => 'Tombol Setujui pengajuan'],
                        ['match' => 'tolak', 'image' => 'tolak', 'label' => 'Tombol Tolak pengajuan'],
                        ['match' => 'minta revisi', 'image' => 'minta-revisi', 'label' => 'Tombol Minta revisi'],
                        ['match' => 'approval pengajuan', 'image' => 'hris-nav-approval-list', 'label' => 'Navigasi HRIS, menu Approval Pengajuan aktif'],
                        ['match' => 'memfilter jenis cuti & sakit dan tahap atasan', 'image' => 'approval-list-populated', 'path' => 'images/user-guide/hris-approval-list-full.png', 'label' => 'Daftar Persetujuan berisi pengajuan Cuti, Lembur, dan Reimbursement pada tahap Atasan; seluruh tombol aksi terlihat'],
                        ['match' => 'memfilter jenis lembur pada tahap atasan', 'image' => 'approval-list-populated', 'path' => 'images/user-guide/hris-approval-list-full.png', 'label' => 'Daftar Persetujuan berisi pengajuan menunggu Atasan; seluruh tombol aksi terlihat'],
                        ['match' => 'memfilter claim pada tahap atasan', 'image' => 'approval-list-populated', 'path' => 'images/user-guide/hris-approval-list-full.png', 'label' => 'Daftar Persetujuan berisi pengajuan menunggu Atasan; seluruh tombol aksi terlihat'],
                        ['match' => 'memfilter cuti & sakit pada tahap hr', 'image' => 'approval-list-filters', 'label' => 'Filter Cuti & Sakit pada tahap HR'],
                        ['match' => 'memfilter lembur pada tahap hr', 'image' => 'approval-list-filters', 'label' => 'Filter Lembur pada tahap HR'],
                        ['match' => 'memfilter claim pada tahap finance', 'image' => 'approval-list-filters', 'label' => 'Filter Reimbursement pada tahap Finance'],
                        ['match' => 'memfilter claim pada tahap approver final', 'image' => 'approval-list-filters', 'label' => 'Filter Reimbursement pada tahap Approver final'],
                        ['match' => 'setujui untuk meneruskan ke hr; tolak mengakhiri pengajuan; minta revisi mengembalikan pengajuan ke pemohon beserta catatan', 'image' => 'approval-detail-full', 'path' => 'images/user-guide/hris-approval-detail.webp', 'label' => 'Detail pengajuan approval dengan tiga tombol keputusan: Setujui, Tolak, dan Minta revisi'],
                        ['match' => 'memeriksa informasi dan dokumen, lalu memilih setujui, tolak, atau minta revisi', 'image' => 'approval-detail-hr', 'path' => 'images/user-guide/hris-approval-detail-hr.png', 'label' => 'Detail pengajuan Cuti & Sakit pada tahap HR dengan tiga tombol keputusan'],
                        ['match' => 'hasil akhir', 'image' => 'my-approvals-summary', 'label' => 'Ringkasan status akhir pengajuan'],
                        ['match' => 'simpan perubahan', 'image' => 'simpan', 'label' => 'Tombol Simpan'],
                        ['match' => 'lalu simpan', 'image' => 'simpan', 'label' => 'Tombol Simpan'],
                        ['match' => 'tambah rincian', 'image' => 'tambah-rincian', 'label' => 'Tombol Tambah rincian'],
                        ['match' => 'rincian lain', 'image' => 'tambah-rincian', 'label' => 'Tombol Tambah rincian'],
                        ['match' => 'mode tabel', 'image' => 'tabel', 'label' => 'Pilihan tampilan Tabel'],
                        ['match' => 'atau kartu', 'image' => 'kartu', 'label' => 'Pilihan tampilan Kartu'],
                    ])
                    @php($pageStepCropCatalog = [
                        'core.start-login' => [null, 'core-start-home-link', 'core-start-login-form'],
                        'company.overview' => ['company-overview-navigation-detailed', 'company-dashboard-summary', 'company-dashboard-shortcuts'],
                        'company.companies' => ['company-companies-navigation-detailed', 'company-list-filters', 'filter-actions-reset-apply', 'company-row-action-open', 'tambah-perusahaan'],
                        'company.vendors' => ['company-vendors-navigation-detailed', 'vendor-list-filters', 'tambah-vendor', 'vendor-form-fields', 'vendor-list-filters'],
                        'hris.overview' => ['hris-overview-navigation-detailed', 'hris-dashboard-summary', 'hris-dashboard-shortcuts'],
                        'hris.biodata' => ['hris-biodata-navigation-detailed', 'hris-biodata-summary', 'hris-biodata-personal-data', 'hris-biodata-organization'],
                        'hris.employees' => ['hris-employees-navigation-detailed', 'employee-list-filters', 'filter-actions-reset-apply', 'employee-row-action-open', 'tambah-karyawan', 'employee-form-fields'],
                        'hris.payment-accounts' => ['hris-employees-navigation-detailed', 'employee-row-action-open', 'employee-salary-account', false, 'employee-payment-password'],
                        'hris.employee-documents' => ['hris-employees-navigation-detailed', 'employee-list-filters', 'employee-form-fields', 'employee-row-action-open'],
                        'hris.leave' => ['hris-leave-navigation-detailed', 'leave-list-filtered', 'leave-list-action-open', 'leave-ajukan'],
                        'hris.leave-create' => ['hris-leave-navigation-detailed', 'leave-type-choice', 'leave-date-entry', 'leave-documents', 'leave-approval-info', 'kirim-pengajuan', 'hris-approvals-navigation-detailed', null, null, false],
                        'hris.leave-summary' => ['leave-summary-navigation-detailed', 'leave-summary-cards', 'leave-summary-filters', 'filter-actions-reset-apply', 'leave-summary-table', 'leave-summary-row-action-open'],
                        'hris.overtime' => ['hris-overtime-navigation-detailed', 'overtime-list-filters', 'overtime-detail-inspection', 'overtime-row-action-menu', 'overtime-ajukan'],
                        'hris.overtime-create' => ['hris-overtime-navigation-detailed', 'overtime-type-location', 'overtime-detail-fields', null, 'overtime-step-5-review', 'kirim-pengajuan', 'hris-approvals-navigation-detailed', 'overtime-approval-manager', 'overtime-approval-hr', false],
                        'hris.overtime-summary' => ['hris-overtime-summary-navigation-detailed', 'overtime-summary-filters', 'overtime-summary-table'],
                        'hris.approvals' => ['approvals-step-1', 'approvals-step-2', 'approvals-step-3', 'approvals-step-4', 'approvals-step-5'],
                        'hris.approval-detail' => ['approval-detail-step-1', 'approval-detail-step-2', 'approval-detail-step-3', 'approval-detail-step-4', 'approval-detail-step-5', 'approval-detail-step-6', 'approval-detail-step-7'],
                        'hris.my-approvals' => ['my-approvals-step-1', 'my-approvals-step-2', 'my-approvals-step-3', 'my-approvals-step-4', 'my-approvals-step-5', 'my-approvals-step-6'],
                        'hris.payroll' => ['hris-payroll-navigation-detailed', 'payroll-step-2', 'payroll-step-3', 'payroll-step-4', 'payroll-step-5'],
                        'hris.claims' => ['hris-claims-navigation-detailed', 'claim-list-filters', 'claim-approved-paid-detail', 'claim-list-paid-row-actions', 'claim-list-ajukan'],
                        'hris.claim-summary' => ['claim-summary-step-1', 'claim-summary-step-2', 'claim-summary-step-3', 'claim-summary-step-4', ['claim-summary-step-5-list', 'claim-summary-step-5-detail']],
                        'hris.settings' => ['hris-settings-navigation-detailed', 'hris-settings-parameters', 'hris-settings-workflow', 'hris-settings-save'],
                        'hris.claims-create' => ['hris-claims-navigation-detailed', 'claim-create-step-2', 'claim-create-step-3', 'claim-create-step-4', 'claim-create-step-5', 'claim-create-step-6', ['hris-approvals-navigation-detailed', 'claim-approval-manager'], ['hris-approvals-navigation-detailed', 'claim-approval-finance'], ['hris-approvals-navigation-detailed', 'claim-approval-final'], false],
                        'hris.holidays' => ['hris-holidays-navigation-detailed', 'holiday-list-filters', 'holiday-form-add', 'holiday-row-actions'],
                    ])
                    @php($stepCropLabelCatalog = [
                        'company-nav-companies' => 'Navigasi Company, menu Perusahaan aktif',
                        'company-nav-vendors' => 'Navigasi Company, menu Vendor aktif',
                        'hris-nav-biodata' => 'Navigasi HRIS, menu Biodata aktif',
                        'hris-nav-employee-list' => 'Navigasi HRIS, menu Daftar Karyawan aktif',
                        'hris-nav-approval-list' => 'Navigasi HRIS, menu Approval Pengajuan aktif',
                        'hris-nav-my-approvals' => 'Navigasi HRIS, menu Persetujuan Saya aktif',
                        'hris-nav-leave-summary' => 'Grup Manajemen Kehadiran, Ringkasan Cuti aktif',
                        'hris-nav-leave-list' => 'Grup Manajemen Kehadiran, Cuti dan Sakit aktif',
                        'hris-nav-overtime-summary' => 'Grup Manajemen Kehadiran, Ringkasan Lembur aktif',
                        'hris-nav-overtime-list' => 'Grup Manajemen Kehadiran, Pengajuan Lembur aktif',
                        'hris-nav-holidays' => 'Grup Manajemen Kehadiran, Hari Libur aktif',
                        'hris-nav-payroll' => 'Grup Keuangan, Penggajian aktif',
                        'hris-nav-claims' => 'Grup Manajemen Claim, Reimbursement aktif',
                        'hris-nav-claim-summary' => 'Grup Manajemen Claim, Ringkasan Reimbursement aktif',
                        'my-approvals-tabs' => 'Tab riwayat Cuti & Sakit, Lembur, dan Reimbursement',
                        'my-approvals-summary' => 'Ringkasan status pengajuan yang melibatkan Anda',
                        'leave-ajukan' => 'Tombol Ajukan cuti atau sakit',
                        'leave-menu-navigation' => 'Navigasi Manajemen Kehadiran dengan Cuti & Sakit aktif',
                        'leave-ajukan-button' => 'Tombol Ajukan pada daftar Cuti & Sakit',
                        'leave-type-choice' => 'Pilihan jenis Cuti atau Sakit',
                        'leave-date-entry' => 'Bagian tanggal dan sisa kuota cuti',
                        'leave-documents' => 'Bagian dokumen pendukung',
                        'leave-reason' => 'Kolom alasan pengajuan cuti',
                        'leave-approval-info' => 'Informasi pemohon, Atasan, dan HR',
                        'overtime-ajukan' => 'Tombol Ajukan lembur',
                        'overtime-type-location' => 'Pilihan jenis dan lokasi lembur',
                        'overtime-detail-fields' => 'Bagian rincian waktu dan pekerjaan lembur',
                        'overtime-approval-info' => 'Informasi Atasan dan HR untuk lembur',
                        'claim-list-ajukan' => 'Tombol Ajukan reimbursement',
                        'claim-purpose-choice' => 'Pilihan keperluan reimbursement',
                        'claim-expense-fields' => 'Field rincian dan bukti reimbursement',
                        'claim-approval-info' => 'Informasi Atasan, Finance, dan Approver final',
                        'claim-total' => 'Total biaya reimbursement',
                        'setujui' => 'Tombol Setujui pengajuan',
                        'tolak' => 'Tombol Tolak pengajuan',
                        'minta-revisi' => 'Tombol Minta revisi',
                        'switch-module' => 'Pemilih modul terbuka, HRIS aktif',
                        'switch-module-company' => 'Pemilih modul terbuka, Company aktif',
                    ])
                    @php($stepCropPathCatalog = [
                        'core-start-login-form' => ['path' => 'images/user-guide/steps/core-start-login-form.png', 'label' => 'Formulir login Workspace utuh dengan email, kata sandi, dan tombol Masuk ke Workspace'],
                        'company-overview-navigation-detailed' => ['path' => 'images/user-guide/company-overview-navigation-detailed.png', 'label' => 'Capture halaman Ringkasan Company dengan dropdown modul terbuka dan pilihan Company serta Ringkasan diberi kotak merah'],
                        'company-companies-navigation-detailed' => ['path' => 'images/user-guide/company-companies-navigation-detailed.png', 'label' => 'Capture halaman Perusahaan dengan dropdown modul terbuka dan pilihan Company serta Perusahaan diberi kotak merah'],
                        'company-vendors-navigation-detailed' => ['path' => 'images/user-guide/company-vendors-navigation-detailed.png', 'label' => 'Capture halaman Vendor dengan dropdown modul terbuka dan pilihan Company serta Vendor diberi kotak merah'],
                        'hris-biodata-navigation-detailed' => ['path' => 'images/user-guide/hris-biodata-navigation-detailed.png', 'label' => 'Capture halaman Biodata dengan dropdown modul terbuka dan pilihan HRIS serta Biodata diberi kotak merah'],
                        'hris-biodata-summary' => ['path' => 'images/user-guide/steps/hris-biodata-summary.png', 'label' => 'Panel Biodata saya dengan kotak merah; identitas pada capture memakai data contoh'],
                        'hris-biodata-personal-data' => ['path' => 'images/user-guide/steps/hris-biodata-personal-data.png', 'label' => 'Panel Data pribadi dan domisili serta tombol Simpan data pribadi dilingkari kotak merah; nilai memakai data contoh'],
                        'hris-biodata-organization' => ['path' => 'images/user-guide/steps/hris-biodata-organization.png', 'label' => 'Panel Posisi dalam organisasi dengan kotak merah; identitas pada capture memakai data contoh'],
                        'employee-payment-password' => ['path' => 'images/user-guide/steps/employee-payment-password.png', 'label' => 'Dialog Lihat nomor rekening dengan kotak merah pada field Password akun'],
                        'hris-employees-navigation-detailed' => ['path' => 'images/user-guide/hris-employees-navigation-detailed.png', 'label' => 'Capture halaman Daftar Karyawan dengan dropdown modul terbuka dan pilihan HRIS serta Daftar Karyawan diberi kotak merah'],
                        'hris-overview-navigation-detailed' => ['path' => 'images/user-guide/hris-overview-navigation-detailed.png', 'label' => 'Capture halaman Ringkasan HRIS dengan dropdown modul terbuka dan pilihan HRIS serta Ringkasan diberi kotak merah'],
                        'hris-approvals-navigation-detailed' => ['path' => 'images/user-guide/hris-approvals-navigation-detailed.png', 'label' => 'Capture halaman Approval Pengajuan dengan dropdown modul terbuka dan pilihan HRIS serta Approval Pengajuan diberi kotak merah'],
                        'hris-my-approvals-navigation-detailed' => ['path' => 'images/user-guide/hris-my-approvals-navigation-detailed.png', 'label' => 'Capture halaman Persetujuan Saya dengan dropdown modul terbuka dan pilihan HRIS serta Persetujuan Saya diberi kotak merah'],
                        'hris-payroll-navigation-detailed' => ['path' => 'images/user-guide/hris-payroll-navigation-detailed.png', 'label' => 'Capture halaman Penggajian dengan dropdown modul terbuka dan pilihan HRIS, Keuangan, serta Penggajian diberi kotak merah'],
                        'hris-claims-navigation-detailed' => ['path' => 'images/user-guide/hris-claims-navigation-detailed.png', 'label' => 'Capture halaman Reimbursement dengan dropdown modul terbuka dan pilihan HRIS, Manajemen Claim, serta Reimbursement diberi kotak merah'],
                        'hris-settings-navigation-detailed' => ['path' => 'images/user-guide/hris-settings-navigation-detailed.png', 'label' => 'Capture halaman Pengaturan HRIS dengan dropdown modul terbuka dan pilihan Pengaturan serta Pengaturan HRIS diberi kotak merah'],
                        'company-row-action-open' => ['path' => 'images/user-guide/company-row-action-open.png', 'label' => 'Baris perusahaan dengan menu aksi terbuka'],
                        'employee-row-action-open' => ['path' => 'images/user-guide/employee-row-action-open.png', 'label' => 'Baris karyawan dengan menu aksi terbuka'],
                        'leave-summary-navigation-detailed' => ['path' => 'images/user-guide/hris-leave-summary-navigation-detailed.png', 'label' => 'Navigasi terperinci ke Ringkasan Cuti dengan pemilih modul terbuka dan menu yang diklik diberi kotak merah'],
                        'hris-leave-navigation-detailed' => ['path' => 'images/user-guide/hris-leave-navigation-detailed.png', 'label' => 'Capture halaman Cuti & Sakit dengan pemilih modul terbuka dan pilihan HRIS, Manajemen Kehadiran, serta Cuti & Sakit diberi kotak merah'],
                        'hris-overtime-navigation-detailed' => ['path' => 'images/user-guide/hris-overtime-navigation-detailed.png', 'label' => 'Capture halaman Pengajuan Lembur dengan pemilih modul terbuka dan pilihan HRIS, Manajemen Kehadiran, serta Pengajuan Lembur diberi kotak merah'],
                        'overtime-detail-inspection' => ['path' => 'images/user-guide/steps/overtime-detail-inspection.png', 'label' => 'Detail pengajuan lembur dengan kotak merah pada ringkasan durasi dan status, riwayat workflow, serta rincian realisasi pekerjaan; identitas disamarkan'],
                        'overtime-row-action-menu' => ['path' => 'images/user-guide/steps/overtime-row-action-menu.png', 'label' => 'Daftar pengajuan lembur dengan menu aksi baris terbuka dan diberi kotak merah; identitas disamarkan'],
                        'overtime-approval-manager' => ['path' => 'images/user-guide/steps/overtime-approval-manager.png', 'label' => 'Detail pengajuan lembur yang menunggu Atasan, dengan kotak merah pada isi pengajuan dan panel keputusan approval; identitas disamarkan'],
                        'overtime-approval-hr' => ['path' => 'images/user-guide/steps/overtime-approval-hr.png', 'label' => 'Detail pengajuan lembur yang menunggu HR dengan kotak merah pada isi pengajuan dan panel keputusan approval; identitas disamarkan'],
                        'overtime-step-5-review' => ['path' => 'images/user-guide/steps/overtime-step-5-review.png', 'label' => 'Form pengajuan lembur dengan kotak merah pada rincian tanggal, jam, dan jenis Hari Libur, serta panel informasi karyawan, Atasan, dan HR yang terbuka; identitas disamarkan'],
                        'hris-overtime-summary-navigation-detailed' => ['path' => 'images/user-guide/hris-overtime-summary-navigation-detailed.png', 'label' => 'Capture Ringkasan Lembur dengan pemilih modul terbuka dan pilihan HRIS, Manajemen Kehadiran, serta Ringkasan Lembur diberi kotak merah'],
                        'hris-holidays-navigation-detailed' => ['path' => 'images/user-guide/hris-holidays-navigation-detailed.png', 'label' => 'Capture Hari Libur dengan pemilih modul terbuka dan pilihan HRIS, Manajemen Kehadiran, serta Hari Libur diberi kotak merah'],
                        'holiday-form-add' => ['path' => 'images/user-guide/steps/holiday-form-add.png', 'label' => 'Form Tambah Hari Libur ditandai satu kotak merah; capture diambil dengan akun HR dan data tidak disimpan'],
                        'claim-list-ajukan' => ['path' => 'images/user-guide/steps/claim-list-ajukan.webp', 'label' => 'Tombol Ajukan pada daftar reimbursement'],
                        'claim-approved-paid-detail' => ['path' => 'images/user-guide/steps/claim-approved-paid-detail.png', 'label' => 'Detail reimbursement akun Jhon Doe berstatus Disetujui dan Dibayar, dengan status dan total diberi kotak merah'],
                        'claim-list-paid-row-actions' => ['path' => 'images/user-guide/steps/claim-list-paid-row-actions.png', 'label' => 'Daftar reimbursement akun Jhon Doe dengan baris Disetujui dan Dibayar serta menu aksi terbuka dan diberi kotak merah'],
                        'claim-create-step-2' => ['path' => 'images/user-guide/steps/claim-create-step-2.png', 'label' => 'Form pengajuan reimbursement akun Jhon Doe dengan pilihan cakupan dan keterangan umum diberi kotak merah; data identitas disamarkan'],
                        'claim-create-step-3' => ['path' => 'images/user-guide/steps/claim-create-step-3.png', 'label' => 'Rincian biaya reimbursement akun Jhon Doe dengan tanggal nota, kategori, nominal, dan deskripsi diberi kotak merah'],
                        'claim-create-step-4' => ['path' => 'images/user-guide/steps/claim-create-step-4.png', 'label' => 'Lampiran bukti reimbursement akun Jhon Doe dengan kotak merah pada panel bukti'],
                        'claim-create-step-5' => ['path' => 'images/user-guide/steps/claim-create-step-5.png', 'label' => 'Form reimbursement akun Jhon Doe dengan kotak merah pada total dan informasi karyawan serta alur persetujuan; identitas disamarkan'],
                        'claim-create-step-6' => ['path' => 'images/user-guide/steps/claim-create-step-6.png', 'label' => 'Tombol Kirim pengajuan reimbursement akun Jhon Doe diberi kotak merah'],
                        'claim-approval-manager' => ['path' => 'images/user-guide/steps/claim-approval-manager.png', 'label' => 'Detail pengajuan reimbursement tahap Atasan dengan kotak merah pada panel keputusan Setujui, Tolak, dan Minta revisi; identitas disamarkan'],
                        'claim-approval-finance' => ['path' => 'images/user-guide/steps/claim-approval-finance.png', 'label' => 'Detail pengajuan reimbursement tahap Finance dengan kotak merah pada panel keputusan Setujui, Tolak, dan Minta revisi; identitas disamarkan'],
                        'claim-approval-final' => ['path' => 'images/user-guide/steps/claim-approval-final.png', 'label' => 'Detail pengajuan reimbursement tahap Approver final dengan kotak merah pada panel keputusan Setujui, Tolak, dan Minta revisi; pengajuan masih menunggu keputusan'],
                        'hris-settings-save' => ['path' => 'images/user-guide/steps/hris-settings-save.webp', 'label' => 'Tombol Simpan Pengaturan HRIS dengan satu kotak merah'],
                        'approvals-step-1' => ['path' => 'images/user-guide/steps/approvals-step-1.png', 'label' => 'Daftar Persetujuan akun Atasan dengan antrean terisi dan navigasi Approval Pengajuan diberi kotak merah'],
                        'approvals-step-2' => ['path' => 'images/user-guide/steps/approvals-step-2.png', 'label' => 'Filter antrean persetujuan akun Atasan dengan pilihan Claim dan Atasan; data pengajuan tetap terlihat'],
                        'approvals-step-3' => ['path' => 'images/user-guide/steps/approvals-step-3.png', 'label' => 'Filter yang diterapkan dan hasil antrean reimbursement akun Atasan diberi kotak merah'],
                        'approvals-step-4' => ['path' => 'images/user-guide/steps/approvals-step-4.png', 'label' => 'Baris pengajuan reimbursement yang menunggu Atasan diberi kotak merah'],
                        'approvals-step-5' => ['path' => 'images/user-guide/steps/approvals-step-5.png', 'label' => 'Baris reimbursement berisi Detail dan tindakan approval akun Atasan diberi kotak merah'],
                        'approval-detail-step-1' => ['path' => 'images/user-guide/steps/approval-detail-step-1.png', 'label' => 'Detail reimbursement aktif dengan informasi pengajuan terisi, dibuka memakai akun Atasan'],
                        'approval-detail-step-2' => ['path' => 'images/user-guide/steps/approval-detail-step-2.png', 'label' => 'Identitas, nomor, status, tahap dan perusahaan contoh pada detail approval diberi kotak merah'],
                        'approval-detail-step-3' => ['path' => 'images/user-guide/steps/approval-detail-step-3.png', 'label' => 'Rincian pengeluaran dan bukti pada detail reimbursement aktif diberi kotak merah'],
                        'approval-detail-step-4' => ['path' => 'images/user-guide/steps/approval-detail-step-4.png', 'label' => 'Panel keputusan Setujui, Tolak, dan Minta revisi pada approval Atasan diberi kotak merah'],
                        'approval-detail-step-5' => ['path' => 'images/user-guide/steps/approval-detail-step-5.png', 'label' => 'Dialog Minta revisi untuk reimbursement aktif; permintaan tidak dikirim'],
                        'approval-detail-step-6' => ['path' => 'images/user-guide/steps/approval-detail-step-6.png', 'label' => 'Jenis revisi administrasi dan catatan contoh pada dialog; tidak dikirim'],
                        'approval-detail-step-7' => ['path' => 'images/user-guide/steps/approval-detail-step-7.png', 'label' => 'Detail dan status reimbursement yang masih menunggu Atasan setelah dialog ditutup'],
                        'my-approvals-step-1' => ['path' => 'images/user-guide/steps/my-approvals-step-1.png', 'label' => 'Persetujuan Saya akun Atasan dengan data reimbursement terisi dan menu aktif diberi kotak merah'],
                        'my-approvals-step-2' => ['path' => 'images/user-guide/steps/my-approvals-step-2.png', 'label' => 'Tab Reimbursement & Cash Advance pada Persetujuan Saya diberi kotak merah dengan data terisi'],
                        'my-approvals-step-3' => ['path' => 'images/user-guide/steps/my-approvals-step-3.png', 'label' => 'Filter pencarian Persetujuan Saya akun Atasan diberi kotak merah'],
                        'my-approvals-step-4' => ['path' => 'images/user-guide/steps/my-approvals-step-4.png', 'label' => 'Tombol Terapkan dan hasil filter Persetujuan Saya berisi reimbursement diberi kotak merah'],
                        'my-approvals-step-5' => ['path' => 'images/user-guide/steps/my-approvals-step-5.png', 'label' => 'Baris riwayat reimbursement beserta status dan keputusan tercatat diberi kotak merah'],
                        'my-approvals-step-6' => ['path' => 'images/user-guide/steps/my-approvals-step-6.png', 'label' => 'Menu Lihat riwayat pada baris reimbursement Persetujuan Saya diberi kotak merah'],
                        'payroll-step-2' => ['path' => 'images/user-guide/steps/payroll-step-2.png', 'label' => 'Daftar periode penggajian akun Finance dengan periode Desember 2026 terisi dan diberi kotak merah'],
                        'payroll-step-3' => ['path' => 'images/user-guide/steps/payroll-step-3.png', 'label' => 'Daftar lembur disetujui HR yang siap dicatat ke penggajian berisi data dan diberi kotak merah'],
                        'payroll-step-4' => ['path' => 'images/user-guide/steps/payroll-step-4.png', 'label' => 'Rincian lembur yang sudah dicatat dan ringkasan total periode diberi kotak merah'],
                        'payroll-step-5' => ['path' => 'images/user-guide/steps/payroll-step-5.png', 'label' => 'Aksi Riwayat perubahan dan Pratinjau cetak periode payroll diberi kotak merah'],
                        'claim-summary-step-1' => ['path' => 'images/user-guide/steps/claim-summary-step-1.png', 'label' => 'Ringkasan Reimbursement akun Finance dengan metrik dan baris pengajuan terisi'],
                        'claim-summary-step-2' => ['path' => 'images/user-guide/steps/claim-summary-step-2.png', 'label' => 'Filter Ringkasan Reimbursement akun Finance dengan status Disetujui dan pembayaran Dibayar dipilih'],
                        'claim-summary-step-3' => ['path' => 'images/user-guide/steps/claim-summary-step-3.png', 'label' => 'Aksi Terapkan pada Ringkasan Reimbursement setelah filter dipilih'],
                        'claim-summary-step-4' => ['path' => 'images/user-guide/steps/claim-summary-step-4.png', 'label' => 'Metrik dan baris reimbursement berstatus Disetujui dan Dibayar pada ringkasan Finance'],
                        'claim-summary-step-5' => ['path' => 'images/user-guide/steps/claim-summary-step-5.png', 'label' => 'Detail reimbursement Disetujui dan Dibayar dari Ringkasan Reimbursement'],
                        'claim-summary-step-5-list' => ['path' => 'images/user-guide/steps/claim-summary-step-5-list.png', 'label' => 'Daftar reimbursement akun Finance dengan menu aksi pada pengajuan Disetujui dan Menunggu pembayaran'],
                        'claim-summary-step-5-detail' => ['path' => 'images/user-guide/steps/claim-summary-step-5-detail.png', 'label' => 'Detail pengajuan Disetujui dan Menunggu pembayaran akun Finance, dengan ringkasan status diberi kotak merah'],
                        'leave-list-filtered' => ['path' => 'images/user-guide/hris-leave-list-filtered.png', 'label' => 'Panel filter Cuti & Sakit dengan kotak merah pada field Kata kunci untuk nama, NIP, atau nomor pengajuan'],
                        'leave-summary-row-action-open' => ['path' => 'images/user-guide/leave-summary-row-action-open.png', 'label' => 'Baris ringkasan Cuti dengan menu aksi terbuka'],
                        'my-approvals-row-action-open' => ['path' => 'images/user-guide/my-approvals-row-action-open.png', 'label' => 'Baris Persetujuan Saya dengan menu aksi terbuka'],
                    ])
                    @php($stepPageKey = $activeModule . '.' . $activeFeature)
                    @foreach($page['steps'] as $stepIndex => $step)
                        @php($stepText = mb_strtolower($step))
                        @php($stepCrops = collect($stepCropCatalog)->filter(fn ($crop) => str_contains($stepText, $crop['match']))->keyBy('image'))
                        @php($singleStepCapture = $stepCrops->get('approval-detail-full') ?? $stepCrops->get('approval-detail-hr') ?? $stepCrops->get('leave-list-filtered') ?? $stepCrops->get('leave-list-action-open'))
                        @if($singleStepCapture)
                            @php($stepCrops = collect([$singleStepCapture['image'] => $singleStepCapture]))
                        @endif
                        @php($stepPageCrops = $pageStepCropCatalog[$stepPageKey] ?? [])
                        @php($hasExplicitStepCrop = array_key_exists($stepIndex, $stepPageCrops))
                        @php($stepCropImage = $stepPageCrops[$stepIndex] ?? null)
                        @if($hasExplicitStepCrop && $stepCropImage === false)
                            @php($stepCrops = collect())
                        @elseif(is_array($stepCropImage))
                            @php($stepCrops = collect($stepCropImage)->mapWithKeys(fn ($image) => [$image => ['image' => $image, 'path' => $stepCropPathCatalog[$image]['path'] ?? ('images/user-guide/steps/' . $image . '.webp'), 'label' => $stepCropPathCatalog[$image]['label'] ?? ($stepCropLabelCatalog[$image] ?? str($image)->replace('-', ' ')->title()->toString())]]))
                        @elseif($stepCropImage && isset($stepCropPathCatalog[$stepCropImage]))
                            @php($stepCropOverride = $stepCropPathCatalog[$stepCropImage])
                            @php($stepCrops = collect([$stepCropImage => ['image' => $stepCropImage, 'path' => $stepCropOverride['path'], 'label' => $stepCropOverride['label']]]))
                        @elseif($stepCropImage && ! $stepCrops->has($stepCropImage))
                            @php($stepCrops->put($stepCropImage, ['image' => $stepCropImage, 'label' => $stepCropLabelCatalog[$stepCropImage] ?? str($stepCropImage)->replace('-', ' ')->title()->toString()]))
                        @endif
                        <li>
                            <span class="workspace-user-guide-step-copy">{{ $step }}
                            @if($stepCrops)
                                <span class="workspace-user-guide-step-crops" aria-label="Tangkapan layar kontrol pada langkah ini">
                                    @foreach($stepCrops as $crop)
                                        @php($stepCropSource = $crop['path'] ?? ('images/user-guide/steps/' . $crop['image'] . '.webp'))
                                            <button type="button" class="workspace-user-guide-step-crop" data-workspace-image-zoom data-image-src="{{ asset($stepCropSource) . '?v=20261227-claim-summary-step5-finance' }}" data-image-alt="{{ $crop['label'] }}" aria-label="Buka capture: {{ $crop['label'] }}" title="{{ $crop['label'] }}" data-bs-toggle="tooltip" data-bs-placement="top">
                                            <img src="{{ asset($stepCropSource) . '?v=20261227-claim-summary-step5-finance' }}" alt="" loading="lazy" decoding="async">
                                        </button>
                                    @endforeach
                                </span>
                            @endif
                            </span>
                            @if($stepVisual = ($page['step_images'][$stepIndex] ?? null))
                                <details class="workspace-user-guide-image-disclosure workspace-user-guide-step-image-disclosure">
                                    <summary>Lihat visual untuk langkah ini</summary>
                                    <figure class="workspace-user-guide-preview">
                                        <img src="{{ asset($stepVisual['path']) . '?v=20261228-pwa-install-visuals' }}" alt="{{ $stepVisual['label'] }}" loading="lazy" decoding="async">
                                        <figcaption>{{ $stepVisual['caption'] }}</figcaption>
                                    </figure>
                                    <div class="workspace-user-guide-image-open-row">
                                        <button type="button" class="workspace-user-guide-preview-open" data-workspace-image-zoom data-image-src="{{ asset($stepVisual['path']) . '?v=20261228-pwa-install-visuals' }}" data-image-alt="{{ $stepVisual['label'] }}" aria-label="Perbesar: {{ $stepVisual['label'] }}">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/></svg> Perbesar gambar
                                        </button>
                                    </div>
                                </details>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>

            @if(!empty($page['notes']))
                <section class="workspace-user-guide-notes" aria-labelledby="guide-notes-title">
                    <h3 id="guide-notes-title">Catatan</h3>
                    <ul>@foreach($page['notes'] as $note)<li>{{ $note }}</li>@endforeach</ul>
                </section>
            @endif

            <footer class="workspace-user-guide-footer"><span>{{ $moduleData['label'] }} · {{ $groupData['label'] }} · {{ $page['label'] }}</span><a href="{{ route('workspace.user-guide', ['module' => $activeModule, 'group' => $activeGroup]) }}">Lihat topik {{ $groupData['label'] }}</a></footer>
        </main>
    </div>
</div>
@endsection

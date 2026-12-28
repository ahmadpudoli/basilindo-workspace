<!doctype html>
<html lang="{{ app()->getLocale() === 'id' ? 'id-ID' : str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — '.$workspaceBranding->fullName() : $workspaceBranding->fullName() }}</title>
    @auth
        <link rel="manifest" href="{{ route('workspace.manifest') }}">
        <meta name="theme-color" content="#0d6efd">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="{{ $workspaceBranding->name() }}">
        <script>
            (() => {
                const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
                if (!standalone) return;
                const viewport = window.visualViewport;
                const root = document.documentElement;
                root.style.setProperty('--workspace-pwa-launch-left', `${viewport?.offsetLeft ?? window.scrollX}px`);
                root.style.setProperty('--workspace-pwa-launch-top', `${viewport?.offsetTop ?? window.scrollY}px`);
                root.style.setProperty('--workspace-pwa-launch-width', `${viewport?.width ?? root.clientWidth}px`);
                root.style.setProperty('--workspace-pwa-launch-height', `${viewport?.height ?? root.clientHeight}px`);
                try {
                    const key = 'basilindo-workspace-pwa-launch-seen';
                    if (window.sessionStorage.getItem(key)) return;
                    window.sessionStorage.setItem(key, '1');
                } catch (_) {}
                document.documentElement.classList.add('workspace-pwa-launch-pending');
            })();
        </script>
        @if(filled($workspaceBranding->storedLogoPath()))
            <link rel="apple-touch-startup-image" href="{{ $workspaceBranding->logoUrl('ios-splash-phone-portrait') }}" media="screen and (max-width: 600px) and (orientation: portrait)">
            <link rel="apple-touch-startup-image" href="{{ $workspaceBranding->logoUrl('ios-splash-phone-landscape') }}" media="screen and (max-height: 600px) and (orientation: landscape)">
            <link rel="apple-touch-startup-image" href="{{ $workspaceBranding->logoUrl('ios-splash-tablet-portrait') }}" media="screen and (min-width: 601px) and (orientation: portrait)">
            <link rel="apple-touch-startup-image" href="{{ $workspaceBranding->logoUrl('ios-splash-tablet-landscape') }}" media="screen and (min-height: 601px) and (orientation: landscape)">
        @endif
    @endauth
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $workspaceBranding->logoUrl('favicon-32') }}">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ $workspaceBranding->logoUrl('favicon') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ $workspaceBranding->logoUrl('apple-touch') }}">
    <link rel="stylesheet" href="{{ asset('vendor/summernote/summernote-lite.css') }}">
    <script src="{{ asset('vendor/summernote/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('vendor/summernote/summernote-lite.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="{{ auth()->check() ? '' : 'workspace-auth-page' }}" data-workspace-loading-logo="{{ $workspaceBranding->logoUrl('loading') }}">
    @auth
        <div class="workspace-pwa-launch-screen" data-workspace-pwa-launch-screen aria-hidden="true">
            <div class="workspace-pwa-launch-content">
                <span class="workspace-pwa-launch-mark"><img src="{{ $workspaceBranding->logoUrl('app') }}" alt="" width="128" height="128"></span>
                <strong>{{ $workspaceBranding->fullName() }}</strong>
                <span class="workspace-pwa-launch-caption">Memuat workspace Anda</span>
                <span class="workspace-pwa-launch-progress" aria-hidden="true"><span></span></span>
            </div>
        </div>
    @endauth
    @php
        $moduleDefinitions = [
            'company' => [
                'label' => 'Company', 'icon' => 'company', 'url' => route('workspace.company'), 'permission' => 'access_company',
                'items' => [
                    ['label' => 'Ringkasan', 'url' => route('workspace.company'), 'permission' => 'view_any_company'],
                    ['label' => 'Perusahaan', 'url' => route('workspace.company.companies'), 'permission' => 'view_any_company'],
                    ['label' => 'Vendor', 'url' => route('workspace.company.vendors'), 'permission' => 'view_any_vendor'],
                ],
            ],
            'crm' => [
                'label' => 'CRM', 'icon' => 'crm', 'url' => route('workspace.crm'), 'permission' => 'access_crm',
                'items' => [
                    ['label' => 'Ringkasan', 'url' => route('workspace.crm'), 'permission' => 'view_any_crm_account'],
                    ['label' => 'Pipeline Sales', 'url' => route('workspace.crm.pipeline'), 'permission' => 'view_any_crm_opportunity'],
                    ['label' => 'Account', 'url' => route('workspace.crm.resource', 'accounts'), 'permission' => 'view_any_crm_account'],
                    ['label' => 'Contact', 'url' => route('workspace.crm.resource', 'contacts'), 'permission' => 'view_any_crm_account'],
                    ['label' => 'Aktivitas', 'url' => route('workspace.crm.resource', 'activities'), 'permission' => 'view_any_crm_activity'],
                    ['label' => 'Konfigurasi', 'url' => route('workspace.crm.pipeline.settings'), 'permission' => 'access_crm', 'items' => [
                        ['label' => 'Stage Pipeline', 'url' => route('workspace.crm.pipeline.settings'), 'permission' => 'manage_crm_pipeline'],
                        ['label' => 'Team Sales', 'url' => route('workspace.crm.pipeline.teams'), 'permission' => 'manage_crm_team'],
                    ]],
                ],
            ],
            'project-management' => [
                'label' => 'Project Management', 'icon' => 'project', 'url' => route('workspace.project-management'), 'permission' => 'access_project_management',
                'items' => [
                    ['label' => 'Ringkasan', 'url' => route('workspace.project-management'), 'permission' => 'view_any_project'],
                    ['label' => 'Project', 'url' => route('workspace.pm.resource', 'projects'), 'permission' => 'view_any_project'],
                    ['label' => 'Ticket', 'url' => route('workspace.pm.resource', 'tickets'), 'permission' => 'view_any_ticket'],
                    ['label' => 'Board ticket', 'url' => route('workspace.pm.board'), 'permission' => 'view_any_ticket'],
                    ['label' => 'Timeline', 'url' => route('workspace.pm.timeline'), 'permission' => 'view_any_ticket'],
                    ['label' => 'Epic', 'url' => route('workspace.pm.resource', 'epics'), 'permission' => 'view_any_project'],
                    ['label' => 'Catatan', 'url' => route('workspace.pm.resource', 'notes'), 'permission' => 'view_any_project'],
                    ['label' => 'Komentar', 'url' => route('workspace.pm.resource', 'comments'), 'permission' => 'view_any_ticket'],
                    ['label' => 'Notifikasi', 'url' => route('workspace.pm.resource', 'notifications'), 'permission' => 'view_any_ticket'],
                    ['label' => 'Kontribusi pengguna', 'url' => route('workspace.pm.contributions'), 'permission' => 'view_any_project'],
                    ['label' => 'Leaderboard', 'url' => route('workspace.pm.leaderboard'), 'permission' => 'view_any_project'],
                    ['label' => 'Status & prioritas', 'url' => route('workspace.pm.resource', 'statuses'), 'permission' => 'view_any_ticket'],
                ],
            ],
            'documents' => [
                'label' => 'Document Management', 'icon' => 'documents', 'url' => route('workspace.documents'), 'permission' => 'access_documents',
                'items' => [
                    ['label' => 'Ringkasan', 'url' => route('workspace.documents'), 'permission' => 'view_any_document'],
                    ['label' => 'Dokumen', 'url' => route('workspace.documents.list'), 'permission' => 'view_any_document'],
                    ['label' => 'Tipe dokumen', 'url' => route('workspace.documents.types'), 'permission' => 'view_any_document_type'],
                    ['label' => 'Bundel', 'url' => route('workspace.documents.bundles'), 'permission' => 'view_any_document'],
                ],
            ],
            'hris' => [
                'label' => 'HRIS', 'icon' => 'hris', 'url' => (auth()->user()?->hasRole('super_admin') || auth()->user()?->can('access_hris')) ? route('workspace.hris') : route('workspace.hris.payroll'), 'permission' => 'access_hris',
                'items' => [
                    ['label' => 'Ringkasan', 'icon' => 'dashboard', 'url' => route('workspace.hris'), 'permission' => 'access_hris'],
                    ['label' => 'Biodata', 'icon' => 'identity', 'url' => route('workspace.hris.biodata'), 'permission' => 'access_hris'],
                    ['label' => 'Daftar Karyawan', 'icon' => 'users', 'url' => route('workspace.hris.employees'), 'permission' => 'view_any_employee'],
                    ['label' => 'Dokumen Karyawan', 'icon' => 'document', 'url' => route('workspace.hris.employee-documents'), 'permission' => 'view_own_employee_documents'],
                    ['label' => 'Approval Pengajuan', 'icon' => 'verification', 'url' => route('workspace.hris.approvals'), 'permission' => 'view_hris_approvals'],
                    ['label' => 'Persetujuan Saya', 'icon' => 'my-approvals', 'url' => route('workspace.hris.my-approvals'), 'permission' => 'view_hris_approvals'],
                    ['label' => 'Manajemen Kehadiran', 'icon' => 'attendance', 'items' => [
                        ['label' => 'Ringkasan Cuti Karyawan', 'icon' => 'leave-summary', 'url' => route('workspace.hris.leave-summary'), 'permission' => 'view_hris_leave_summary'],
                        ['label' => 'Cuti & Sakit', 'icon' => 'leave-request', 'url' => route('workspace.hris.leave-requests'), 'permission' => 'access_hris'],
                        ['label' => 'Ringkasan Lembur Karyawan', 'icon' => 'overtime-summary', 'url' => route('workspace.hris.overtime-summary'), 'permission' => 'view_hris_overtime_summary'],
                        ['label' => 'Pengajuan Lembur', 'icon' => 'overtime-request', 'url' => route('workspace.hris.overtime'), 'permission' => 'view_any_overtime'],
                        ['label' => 'Hari Libur', 'icon' => 'holiday', 'url' => route('workspace.hris.holidays'), 'permission' => 'view_hris_holidays'],
                    ]],
                    ['label' => 'Keuangan', 'icon' => 'finance', 'items' => [
                        ['label' => 'Penggajian', 'icon' => 'payroll', 'url' => route('workspace.hris.payroll'), 'permission' => 'view_hris_payroll'],
                    ]],
                    ['label' => 'Manajemen Claim', 'icon' => 'claim-management', 'items' => [
                        ['label' => 'Ringkasan Reimbursement', 'icon' => 'reimbursement-summary', 'url' => route('workspace.hris.claims', ['view' => 'summary', 'type' => 'reimbursement']), 'active_key' => 'hris-claims-summary-reimbursement', 'permission' => 'view_hris_reimbursement_summary'],
                        ['label' => 'Ringkasan Cash Advance', 'icon' => 'cash-advance', 'url' => route('workspace.hris.claims', ['view' => 'summary', 'type' => 'cash_advance']), 'active_key' => 'hris-claims-summary-cash-advance', 'permission' => 'view_hris_cash_advance_summary'],
                        ['label' => 'Reimbursement & Cash Advance', 'icon' => 'claim-list', 'url' => route('workspace.hris.claims'), 'active_key' => 'hris-claims-list', 'permission' => 'view_any_claim'],
                    ]],
                ],
            ],
        ];
        $moduleDefinitions['settings'] = [
            'label' => 'Pengaturan', 'icon' => 'settings', 'url' => route('workspace.settings'),
            'items' => [
                ['label' => 'Ringkasan pengaturan', 'url' => route('workspace.settings')],
                ...(auth()->user()?->can('view_announcements') || auth()->user()?->hasRole('super_admin') ? [['label' => 'Pengumuman', 'items' => [
                    ['label' => 'Kelola pengumuman', 'url' => route('workspace.settings.announcements'), 'permission' => 'view_announcements'],
                ]]] : []),
                ...(auth()->user()?->can('view_integration') || auth()->user()?->hasRole('super_admin') ? [['label' => 'Integrasi Odoo', 'url' => route('workspace.core.integration'), 'permission' => 'view_integration', 'items' => [
                    ['label' => 'Sinkronisasi Odoo', 'url' => route('workspace.core.integration'), 'permission' => 'view_integration'],
                    ['label' => 'Mapping Perusahaan', 'url' => route('workspace.core.integration.company-mapping'), 'permission' => 'manage_integration'],
                ]]] : []),
                ...((auth()->user()?->hasAnyPermission(['view_queue_jobs', 'view_email_queue']) || auth()->user()?->hasRole('super_admin')) ? [['label' => 'Queue & Job', 'icon' => 'queue', 'items' => [
                    ...(auth()->user()?->can('view_queue_jobs') || auth()->user()?->hasRole('super_admin') ? [['label' => 'Log eksekusi job', 'url' => route('workspace.core.queue-jobs'), 'permission' => 'view_queue_jobs']] : []),
                    ...(auth()->user()?->can('view_email_queue') || auth()->user()?->hasRole('super_admin') ? [['label' => 'Antrean email', 'url' => route('workspace.core.email-queue'), 'permission' => 'view_email_queue']] : []),
                ]]] : []),
                ...(auth()->user()?->hasAnyPermission(['view_hris_settings', 'create_hris_settings', 'update_hris_settings', 'delete_hris_settings', 'view_hris_workflow', 'create_hris_workflow', 'update_hris_workflow', 'delete_hris_workflow', 'view_hris_expense_categories', 'create_hris_expense_categories', 'update_hris_expense_categories', 'delete_hris_expense_categories']) || auth()->user()?->hasRole('super_admin') ? [['label' => 'Pengaturan HRIS', 'url' => route('workspace.settings.hris'), 'items' => [
                    ...(auth()->user()?->hasAnyPermission(['view_hris_settings', 'create_hris_settings', 'update_hris_settings', 'delete_hris_settings']) || auth()->user()?->hasRole('super_admin') ? [
                        ['label' => 'Parameter HRIS', 'url' => route('workspace.settings.hris'), 'permission' => 'view_hris_settings'],
                    ] : []),
                    ...(auth()->user()?->hasAnyPermission(['view_hris_workflow', 'create_hris_workflow', 'update_hris_workflow', 'delete_hris_workflow']) || auth()->user()?->hasRole('super_admin') ? [
                        ['label' => 'Workflow Approval', 'url' => route('workspace.settings.hris.workflow'), 'permission' => 'view_hris_workflow'],
                    ] : []),
                    ['label' => 'Kategori biaya reimbursement', 'url' => route('workspace.settings.hris.expense-categories'), 'permission' => 'view_hris_expense_categories'],
                ]]] : []),
                ...((auth()->user()?->can('view_any_user') || auth()->user()?->hasRole('super_admin')
                    || auth()->user()?->can('view_any_role') || auth()->user()?->can('view_any_organization_unit')
                    || auth()->user()?->hasAnyPermission(['view_numbering_rules', 'create_numbering_rules', 'update_numbering_rules', 'view_hris_regions'])) ? [['label' => 'Pengguna & Struktur', 'icon' => 'users', 'items' => [
                    ...(auth()->user()?->can('view_any_user') || auth()->user()?->hasRole('super_admin') ? [['label' => 'Pengguna & akses', 'url' => route('workspace.core.users')]] : []),
                    ...(auth()->user()?->can('view_any_role') || auth()->user()?->hasRole('super_admin') ? [['label' => 'Role & permission', 'url' => route('workspace.core.roles')]] : []),
                    ...(auth()->user()?->can('view_any_organization_unit') || auth()->user()?->hasRole('super_admin') ? [['label' => 'Struktur organisasi', 'url' => route('workspace.core.organization-units')]] : []),
                    ...(auth()->user()?->hasAnyPermission(['view_numbering_rules', 'create_numbering_rules', 'update_numbering_rules']) || auth()->user()?->hasRole('super_admin') ? [['label' => 'Master penomoran', 'url' => route('workspace.core.numbering-rules')]] : []),
                    ['label' => 'Master wilayah', 'url' => route('workspace.settings.hris.regions'), 'permission' => 'view_hris_regions'],
                ]]] : []),
                ...((auth()->user()?->can('view_system_health') || auth()->user()?->hasRole('super_admin')
                    || auth()->user()?->can('manage_workspace_branding') || auth()->user()?->can('manage_workspace_modules')
                    || auth()->user()?->can('view_audit_trail')) ? [['label' => 'Pengaturan Sistem', 'icon' => 'settings', 'items' => [
                    ...(auth()->user()?->can('view_system_health') || auth()->user()?->hasRole('super_admin') ? [['label' => 'Kesehatan Sistem', 'url' => route('workspace.core.system-health'), 'permission' => 'view_system_health']] : []),
                    ...(auth()->user()?->can('manage_workspace_branding') || auth()->user()?->hasRole('super_admin') ? [['label' => 'Identitas aplikasi', 'url' => route('workspace.settings.branding'), 'permission' => 'manage_workspace_branding']] : []),
                    ...(auth()->user()?->can('manage_workspace_modules') || auth()->user()?->hasRole('super_admin') ? [['label' => 'Modul aktif', 'url' => route('workspace.settings.modules'), 'permission' => 'manage_workspace_modules']] : []),
                    ...(auth()->user()?->can('view_audit_trail') || auth()->user()?->hasRole('super_admin') ? [['label' => 'Audit trail', 'url' => route('workspace.core.audit-log'), 'permission' => 'view_audit_trail']] : []),
                ]]] : []),
            ],
        ];
        $canModulePermission = fn (?string $permission): bool => blank($permission)
            || auth()->user()?->hasRole('super_admin')
            || ($permission === 'view_hris_payroll' && auth()->user()?->can('manage_hris_payroll'))
            || auth()->user()?->can($permission);
        foreach (array_keys($moduleDefinitions) as $moduleKey) {
            if ($moduleKey === 'settings') {
                continue;
            }

            $filterNavigationItems = function (array $items) use (&$filterNavigationItems, $canModulePermission): array {
                $filtered = [];
                foreach ($items as $item) {
                    $children = isset($item['items']) ? $filterNavigationItems($item['items']) : [];
                    if ($canModulePermission($item['permission'] ?? null) && (! isset($item['items']) || $children !== [])) {
                        if (isset($item['items'])) $item['items'] = $children;
                        $filtered[] = $item;
                    }
                }
                return $filtered;
            };
            $moduleDefinitions[$moduleKey]['items'] = $filterNavigationItems($moduleDefinitions[$moduleKey]['items']);
            if ($moduleDefinitions[$moduleKey]['items'] === []) {
                unset($moduleDefinitions[$moduleKey]);
            }
        }
        $enabledModuleKeys = app(\App\Modules\Core\Application\Services\WorkspaceModuleRegistry::class)->enabledKeys();
        $moduleDefinitions = array_filter($moduleDefinitions, function (array $module, string $key) use ($enabledModuleKeys): bool {
            if ($key === 'settings') return auth()->user()?->hasRole('super_admin') || auth()->user()?->can('access_settings');
            $canOpenHris = $key === 'hris' && auth()->user()?->hasAnyPermission(['view_hris_payroll', 'manage_hris_payroll']);
            return ($key === 'core' || in_array($key, $enabledModuleKeys, true))
                && (auth()->user()?->hasRole('super_admin') || auth()->user()?->can($module['permission'] ?? '') || $canOpenHris);
        }, ARRAY_FILTER_USE_BOTH);
        $activeModule = collect(array_keys($moduleDefinitions))->first(fn ($module) => request()->is('workspace/'.$module.'*'));
        if (! $activeModule && request()->is('workspace/core/*') && isset($moduleDefinitions['settings'])) {
            $activeModule = 'settings';
        }
        $activeModuleDefinition = $activeModule ? $moduleDefinitions[$activeModule] : null;
        $navigationIcons = [
            'Ringkasan' => 'dashboard', 'Perusahaan' => 'company', 'Vendor' => 'vendor', 'Pengguna & akses' => 'users',
            'Pengumuman' => 'announcement', 'Kelola pengumuman' => 'announcement-manage', 'Integrasi Odoo' => 'integration',
            'Mapping Perusahaan' => 'company-map', 'Log eksekusi job' => 'job-log', 'Antrean email' => 'email-queue',
            'Parameter HRIS' => 'sliders', 'Workflow Approval' => 'workflow', 'Struktur organisasi' => 'org-chart',
            'Master penomoran' => 'numbering', 'Kesehatan Sistem' => 'health', 'Audit trail' => 'audit',
            'Account' => 'account', 'Contact' => 'contact', 'Lead' => 'lead', 'Opportunity' => 'opportunity', 'Pipeline Sales' => 'pipeline', 'Aktivitas' => 'activity',
              'Project' => 'project', 'Ticket' => 'ticket', 'Board ticket' => 'board', 'Timeline' => 'timeline', 'Epic' => 'epic', 'Integration' => 'integration', 'Dashboard' => 'dashboard', 'Sinkronisasi Odoo' => 'sync',
            'Catatan' => 'note', 'Komentar' => 'comment', 'Notifikasi' => 'notification', 'Kontribusi pengguna' => 'users',
            'Leaderboard' => 'leaderboard', 'Status & prioritas' => 'settings', 'Ringkasan pengaturan' => 'dashboard', 'Identitas aplikasi' => 'identity', 'Modul aktif' => 'toggle', 'Role & permission' => 'permissions', 'Kategori biaya reimbursement' => 'document', 'Dokumen' => 'document', 'Upload dokumen' => 'upload', 'Hari Libur' => 'calendar',
            'Tipe dokumen' => 'document-type', 'Verifikasi' => 'verification', 'Bundel' => 'bundle', 'Karyawan' => 'users', 'Daftar Karyawan' => 'users', 'Biodata' => 'users', 'Cuti & sakit' => 'calendar', 'Cuti & Sakit' => 'calendar', 'Lembur' => 'calendar', 'Reimbursement & cash advance' => 'document', 'Reimbursement & Cash Advance' => 'document', 'Pengaturan HRIS' => 'hris', 'Semua modul' => 'grid',
        ];
        $userName = \App\Support\NameFormatter::normalize(auth()->user()?->name ?: auth()->user()?->email);
        $userInitial = \App\Support\NameFormatter::initials($userName, 2, 'B');
        $userProfilePhoto = auth()->check()
            ? \Illuminate\Support\Facades\DB::table('account_profile_photos')->where('user_id', auth()->id())->first(['object_key'])
            : null;
        $userProfilePhotoUrl = $userProfilePhoto
            ? route('workspace.account.profile-photo', ['user' => auth()->id(), 'v' => substr(hash('sha256', $userProfilePhoto->object_key), 0, 16)])
            : null;
    @endphp

    <div class="workspace-app-shell">
        <header class="workspace-topbar">
            <div class="workspace-topbar-left">
                @if ($activeModuleDefinition)
                    <button class="workspace-icon-button d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#workspaceSidebar" aria-label="Buka menu">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                @endif
                @if(request()->routeIs('workspace.account.settings'))
                    <button class="workspace-navbar-menu-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#account-settings-sidebar" aria-controls="account-settings-sidebar" aria-label="Buka menu Pengaturan Akun" title="Buka menu Pengaturan Akun"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
                @elseif(request()->routeIs('workspace.user-guide'))
                    <button class="workspace-navbar-menu-toggle d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#workspaceUserGuideSidebar" aria-controls="workspaceUserGuideSidebar" aria-label="Buka menu panduan" title="Buka menu panduan"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
                @endif
                <a class="workspace-brand" href="{{ route('dashboard') }}">
                    <img class="workspace-brand-logo" src="{{ $workspaceBranding->logoUrl('navbar') }}" alt="Logo {{ $workspaceBranding->name() }}" width="38" height="38">
                    <span><strong>{{ $workspaceBranding->name() }}</strong><small>Workspace</small></span>
                </a>
                @if ($activeModuleDefinition)
                    <span class="workspace-topbar-divider d-none d-lg-inline"></span>
                    <span class="workspace-topbar-context d-none d-lg-inline">{{ $activeModuleDefinition['label'] }}</span>
                    <button class="workspace-icon-button workspace-sidebar-toggle d-none d-lg-inline-flex" type="button" data-workspace-sidebar-toggle aria-label="Perkecil sidebar" title="Perkecil sidebar">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                    </button>
                @endif
            </div>

            @auth
                @php
                    $headerNotifications = \App\Modules\ProjectManagement\Domain\Models\Notification::query()->where('user_id', auth()->id())->latest()->limit(6)->get();
                    $headerUnreadNotifications = \App\Modules\ProjectManagement\Domain\Models\Notification::query()->where('user_id', auth()->id())->whereNull('read_at')->count();
                @endphp
                <div class="workspace-topbar-actions">
                    <div class="dropdown">
                        <button class="workspace-module-launcher" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Beralih modul" title="Beralih modul">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="5" r="1.5"/><circle cx="12" cy="5" r="1.5"/><circle cx="19" cy="5" r="1.5"/><circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/><circle cx="5" cy="19" r="1.5"/><circle cx="12" cy="19" r="1.5"/><circle cx="19" cy="19" r="1.5"/></svg>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end workspace-module-menu">
                            <div class="workspace-module-menu-header"><strong>Beralih ke modul</strong><small>Satu workspace, semua pekerjaan</small></div>
                            <div class="workspace-module-grid">
                                @foreach ($moduleDefinitions as $key => $module)
                                    <a class="workspace-module-tile {{ $activeModule === $key ? 'active' : '' }}" href="{{ $module['url'] }}">
                                        <span class="workspace-launcher-icon">@include('layouts.partials.module-icon', ['module' => $module['icon']])</span>
                                        <span>{{ $module['label'] }}</span>
                                        @if ($activeModule === $key)<span class="workspace-module-current">Aktif</span>@endif
                                    </a>
                                @endforeach
                            </div>
                            <a class="workspace-module-all" href="{{ route('dashboard') }}">Lihat semua modul <span aria-hidden="true">&rarr;</span></a>
                        </div>
                    </div>
                    <button class="workspace-icon-button workspace-desktop-utility" type="button" data-workspace-theme-toggle aria-label="Ubah tema" title="Ubah tema">
                        <svg class="theme-icon-light" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
                        <svg class="theme-icon-dark" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"/></svg>
                    </button>
                    <button class="workspace-icon-button workspace-desktop-utility" type="button" data-pwa-install aria-label="Pasang aplikasi" title="Pasang aplikasi">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M12 7v7m-3-3 3 3 3-3M10 18h4"/></svg>
                    </button>
                    <div class="dropdown">
                        <button class="workspace-icon-button workspace-notification-button position-relative" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifikasi" title="Notifikasi">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                            <span class="workspace-notification-count" data-workspace-unread-badge @if($headerUnreadNotifications === 0) hidden @endif>{{ $headerUnreadNotifications > 99 ? '99+' : $headerUnreadNotifications }}</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end workspace-notification-menu">
                            <div class="workspace-notification-menu-header">
                                <div class="workspace-notification-menu-heading"><strong>Notifikasi</strong><span data-workspace-unread-label>{{ $headerUnreadNotifications }} belum dibaca</span></div>
                                <label class="workspace-notification-push-toggle" for="workspacePushToggle">
                                    <span>Perangkat</span>
                                    <input id="workspacePushToggle" class="form-check-input" type="checkbox" role="switch" data-web-push-toggle aria-label="Aktifkan atau nonaktifkan notifikasi perangkat" disabled>
                                </label>
                            </div>
                            <a href="{{ route('workspace.notifications') }}" class="workspace-notification-all workspace-notification-all-top">Lihat semua notifikasi <span aria-hidden="true">&rarr;</span></a>
                            <p class="workspace-notification-push-status" data-web-push-status aria-live="polite">Memeriksa dukungan perangkat...</p>
                            <div class="workspace-notification-list">
                                @forelse($headerNotifications as $headerNotification)
                                    <a href="{{ route('workspace.notifications.show', $headerNotification) }}" class="workspace-notification-item {{ is_null($headerNotification->read_at) ? 'unread' : '' }}"><span class="workspace-notification-dot"></span><span><strong>{{ $headerNotification->title }}</strong><small>{{ $headerNotification->message }}</small><em>{{ $headerNotification->created_at?->diffForHumans() }}</em></span></a>
                                @empty
                                    <div class="workspace-notification-empty">Belum ada notifikasi.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                    <div class="dropdown">
                        <button class="workspace-user-menu dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="workspace-avatar">@if($userProfilePhotoUrl)<img src="{{ $userProfilePhotoUrl }}" alt="Foto profil {{ $userName }}" class="workspace-avatar-photo" data-workspace-avatar-photo><span data-workspace-avatar-fallback hidden>{{ $userInitial }}</span>@else{{ $userInitial }}@endif</span>
                            <span class="workspace-user-copy d-none d-md-flex"><strong>{{ $userName }}</strong><small>Pengguna Workspace</small></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end workspace-account-menu">
                            <li><h6 class="dropdown-header">Akun aktif</h6></li>
                            <li><span class="dropdown-item-text small text-secondary">{{ auth()->user()?->email }}</span></li>
                            <li><button class="dropdown-item d-flex align-items-center gap-2" type="button" data-workspace-theme-toggle><svg class="theme-icon-light" viewBox="0 0 24 24" aria-hidden="true" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41m0-13.14-1.41 1.41M6.34 17.66l-1.41 1.41"/></svg><svg class="theme-icon-dark" viewBox="0 0 24 24" aria-hidden="true" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"/></svg><span>Ubah tema</span></button></li>
                            <li><button class="dropdown-item d-flex align-items-center gap-2" type="button" data-pwa-install><svg viewBox="0 0 24 24" aria-hidden="true" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M12 7v7m-3-3 3 3 3-3M10 18h4"/></svg><span>Pasang aplikasi</span></button></li>
                            <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('workspace.account.settings', ['section' => 'summary']) }}"><svg viewBox="0 0 24 24" aria-hidden="true" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1a1.8 1.8 0 0 1-2.5 2.5l-.1-.1a1.8 1.8 0 0 0-3 .9v.2a1.8 1.8 0 0 1-3.6 0v-.2a1.8 1.8 0 0 0-3-.9l-.1.1a1.8 1.8 0 0 1-2.5-2.5l.1-.1a1.8 1.8 0 0 0-.9-3h-.2a1.8 1.8 0 0 1 0-3.6h.2a1.8 1.8 0 0 0 .9-3l-.1-.1a1.8 1.8 0 0 1 2.5-2.5l.1.1a1.8 1.8 0 0 0 3-.9v-.2a1.8 1.8 0 0 1 3.6 0v.2a1.8 1.8 0 0 0 3 .9l.1-.1a1.8 1.8 0 0 1 2.5 2.5l-.1.1a1.8 1.8 0 0 0 .9 3h.2a1.8 1.8 0 0 1 0 3.6h-.2a1.8 1.8 0 0 0-.9 3Z"/></svg><span>Pengaturan Akun</span></a></li>
                            <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('workspace.user-guide') }}"><svg viewBox="0 0 24 24" aria-hidden="true" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H12v17H6.5A2.5 2.5 0 0 0 4 22V5.5Zm16 0A2.5 2.5 0 0 0 17.5 3H12v17h5.5A2.5 2.5 0 0 1 20 22V5.5Z"/><path d="M7 7h2m6 0h2"/></svg><span>Panduan Pengguna</span></a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li class="workspace-account-logout-item"><form method="POST" action="{{ route('logout') }}" data-confirm="Anda yakin ingin keluar dari Workspace?" data-confirm-action="Ya, keluar" data-confirm-cancel="Tidak">@csrf<button class="dropdown-item workspace-account-logout" type="submit"><span class="workspace-account-logout-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M10 4H5.5A1.5 1.5 0 0 0 4 5.5v13A1.5 1.5 0 0 0 5.5 20H10M14 16l4-4-4-4m4 4H9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Keluar</span></button></form></li>
                        </ul>
                    </div>
                </div>
            @endauth
        </header>

        <div class="workspace-shell">
            @if ($activeModuleDefinition)
                <aside class="workspace-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="workspaceSidebar" aria-label="Navigasi modul">
                    <div class="offcanvas-header d-lg-none">
                        <span class="workspace-sidebar-heading">{{ $activeModuleDefinition['label'] }}</span>
                        <button type="button" class="btn-close workspace-sidebar-close" data-workspace-sidebar-close aria-label="Tutup menu"></button>
                    </div>
                    <div class="workspace-sidebar-inner">
                        <div class="workspace-module-card">
                            <span class="workspace-module-icon">@include('layouts.partials.module-icon', ['module' => $activeModuleDefinition['icon']])</span>
                            <span><small>Modul aktif</small><strong>{{ $activeModuleDefinition['label'] }}</strong></span>
                        </div>
                        <div class="workspace-nav-label">Navigasi</div>
                        @php
                            $currentPath = parse_url(request()->url(), PHP_URL_PATH);
                            $navigationPath = $currentPath;
                            if (request()->routeIs('workspace.hris.claims', 'workspace.hris.claims.create', 'workspace.hris.claims.edit', 'workspace.hris.claims.show', 'workspace.hris.claims.summary.show', 'workspace.hris.claims.payment.store')) {
                                $navigationPath = request()->routeIs('workspace.hris.claims.summary.show') || request('view') === 'summary'
                                    ? (request('type') === 'cash_advance' ? 'hris-claims-summary-cash-advance' : 'hris-claims-summary-reimbursement')
                                    : 'hris-claims-list';
                            }
                            if ($activeModule === 'documents' && request()->routeIs('workspace.documents.create', 'workspace.documents.show', 'workspace.documents.edit')) {
                                $navigationPath = parse_url(route('workspace.documents.list'), PHP_URL_PATH);
                            }
                            $navigationPaths = function (array $items) use (&$navigationPaths): array {
                                return collect($items)->flatMap(fn (array $item) => array_merge(
                                    isset($item['url']) ? [$item['active_key'] ?? parse_url($item['url'], PHP_URL_PATH)] : [],
                                    isset($item['items']) ? $navigationPaths($item['items']) : [],
                                ))->all();
                            };
                            $activeNavPath = collect($navigationPaths($activeModuleDefinition['items']))
                                ->filter(fn (string $path) => $navigationPath === $path || str_starts_with($navigationPath, rtrim($path, '/').'/'))
                                ->sortByDesc(fn (string $path) => strlen($path))
                                ->first();
                        @endphp
                        <nav class="workspace-nav">
                            @include('layouts.partials.sidebar-nav-items', ['items' => $activeModuleDefinition['items'], 'navigationIcons' => $navigationIcons, 'activeNavPath' => $activeNavPath, 'level' => 0])
                        </nav>
                        <div class="workspace-sidebar-footer">
                            <a class="workspace-nav-link" href="{{ route('dashboard') }}"><span class="workspace-nav-icon">@include('layouts.partials.nav-icon', ['icon' => 'grid'])</span><span>Semua modul</span></a>
                        </div>
                    </div>
                </aside>
            @endif

            <main class="workspace-main @if(!empty($wide)) workspace-main-wide @endif">
                <div class="workspace-content">
                    @if (session('status') && !request()->routeIs('workspace.account.settings', 'workspace.settings.branding', 'workspace.hris.payroll.periods.show'))
                        <div class="alert alert-success workspace-alert" role="alert">{{ session('status') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger workspace-alert" role="alert">{{ session('error') }}</div>
                    @endif
                    @if (!request()->routeIs('dashboard', 'workspace.announcements.history', 'workspace.settings.announcements', 'workspace.settings.announcements.create', 'workspace.settings.announcements.edit'))
                        @include('modules.core.announcements-cards', ['announcements' => $workspaceAnnouncements ?? collect(), 'context' => $workspaceAnnouncementContext ?? null])
                    @endif
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <div class="workspace-loading-overlay" data-workspace-loading aria-hidden="true"><div class="workspace-loading-card"><span class="workspace-loading-spinner" aria-hidden="true"><img class="workspace-loading-logo" src="{{ $workspaceBranding->logoUrl('loading') }}" alt="" width="28" height="28"></span><span data-workspace-loading-message>Memproses...</span></div></div>

    @auth
        <dialog class="workspace-pwa-install-dialog" id="workspacePwaInstallHelp" aria-labelledby="workspacePwaInstallTitle">
            <div class="workspace-pwa-install-dialog-header"><span class="workspace-pwa-install-dialog-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M12 7v7m-3-3 3 3 3-3"/></svg></span><div><span class="workspace-pwa-install-dialog-kicker">Akses lebih cepat</span><h2 id="workspacePwaInstallTitle">Pasang {{ $workspaceBranding->fullName() }}</h2></div><button class="workspace-pwa-install-dialog-close" type="button" data-pwa-help-close aria-label="Tutup">&times;</button></div>
            <div class="workspace-pwa-install-dialog-body">
                <div class="alert alert-warning mb-3" data-pwa-secure-warning hidden><strong>Perlu koneksi aman (HTTPS)</strong><div class="small mt-1">Perangkat ini membuka Workspace melalui alamat HTTP. Chrome Android tidak dapat memasang PWA dari alamat IP komputer seperti <code>http://192.168.x.x:8080</code>. Gunakan alamat HTTPS atau akses pengembangan melalui port forwarding USB agar alamat di ponsel menjadi <code>http://localhost:8080</code>.</div></div>
                <p class="mb-3" data-pwa-install-intro>Tambahkan Workspace ke layar utama agar mudah dibuka seperti aplikasi.</p>
                <div class="workspace-pwa-install-step"><strong>Android</strong><div>Di Chrome, buka menu <strong>⋮</strong> lalu pilih <em>Install app</em> atau <em>Install and create shortcut</em>. Ikuti konfirmasi pemasangan.</div></div>
                <div class="workspace-pwa-install-step"><strong>iPhone atau iPad</strong><div>Di Safari, ketuk Bagikan lalu pilih <em>Add to Home Screen</em>. Aktifkan <em>Open as Web App</em> jika tersedia, lalu ketuk Add.</div></div>
                <div class="workspace-pwa-install-step"><strong>Windows dengan Chrome</strong><div>Pilih ikon Install di bilah alamat, atau buka menu <strong>⋮</strong> → <em>Cast, save and share</em> → <em>Install page as app</em>.</div></div>
                <div class="workspace-pwa-install-step"><strong>MacBook dengan Safari</strong><div>Di macOS Sonoma 14 atau lebih baru, buka menu <em>File</em> → <em>Add to Dock</em>, atau pilih Bagikan → <em>Add to Dock</em>, lalu pilih Add.</div></div>
            </div>
            <div class="workspace-pwa-install-dialog-footer"><button type="button" class="btn btn-primary" data-pwa-help-close>Mengerti</button></div>
        </dialog>
    @endauth

    <div class="modal fade workspace-preview-modal" id="workspacePreviewModal" tabindex="-1" aria-labelledby="workspacePreviewTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content workspace-modal-content">
                @include('modules.partials.workspace-modal-header', ['title' => 'Dokumen pendukung', 'titleId' => 'workspacePreviewTitle', 'icon' => 'document', 'titleClass' => 'h6', 'numberAttribute' => 'data-workspace-preview-number'])
                  <div class="modal-body p-0"><div class="claim-image-viewer workspace-preview-viewer" data-claim-image-viewer><div class="claim-image-zoom-toolbar" data-claim-image-zoom-toolbar hidden><button type="button" class="btn btn-sm btn-outline-secondary" data-claim-zoom-out aria-label="Perkecil gambar">−</button><span data-claim-zoom-level>100%</span><button type="button" class="btn btn-sm btn-outline-secondary" data-claim-zoom-in aria-label="Perbesar gambar">+</button><button type="button" class="btn btn-sm btn-outline-secondary" data-claim-zoom-reset>Sesuaikan</button></div><div class="workspace-preview-stage" data-workspace-preview-stage><iframe class="claim-attachment-preview-frame" data-workspace-preview-frame title="Preview dokumen" referrerpolicy="no-referrer"></iframe><div data-workspace-preview-pdf hidden>@include('modules.partials.pdf-viewer', ['url' => '', 'downloadUrl' => ''])</div></div></div></div>
                <div class="modal-footer"><a class="btn btn-outline-primary" data-workspace-preview-fallback target="_blank" rel="noopener">Buka di tab baru</a><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button></div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="workspaceConfirmModal" tabindex="-1" aria-labelledby="workspaceConfirmTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm workspace-confirm-dialog"><div class="modal-content workspace-modal-content workspace-confirm-modal">@include('modules.partials.workspace-modal-header', ['title' => 'Konfirmasi tindakan', 'titleId' => 'workspaceConfirmTitle', 'kicker' => 'Perhatian', 'icon' => 'warning', 'titleClass' => ''])<div class="modal-body workspace-confirm-body"><div data-workspace-confirm-message>Apakah Anda yakin ingin melanjutkan tindakan ini?</div><div class="workspace-confirm-comment-wrap d-none" data-workspace-confirm-comment-wrap><label for="workspaceConfirmComment" class="form-label">Catatan persetujuan <span class="text-secondary fw-normal">(opsional)</span></label><textarea id="workspaceConfirmComment" class="form-control" data-workspace-confirm-comment rows="3" maxlength="2000" placeholder="Tambahkan catatan jika diperlukan..."></textarea></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal" data-workspace-confirm-cancel>Batal</button><button type="button" class="btn btn-danger workspace-confirm-submit" data-workspace-confirm-submit>Lanjutkan</button></div></div></div>
    </div>

    @stack('scripts')
    @livewireScripts
</body>
</html>

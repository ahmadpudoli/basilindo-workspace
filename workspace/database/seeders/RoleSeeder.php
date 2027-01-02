<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Core\Models\Role;
use Core\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run()
    {
        // Daftar permission aplikasi Workspace
        $resources = [
            'company',
            'project',
            'vendor',
            'document_type',
            'document',
            'user',
            'crm_account',
            'crm_lead',
            'crm_opportunity',
            'crm_activity',
            'ticket',
            'employee',
            'leave_request',
            'overtime',
            'claim',
            'organization_unit',
        ];

        $actions = ['view', 'view_any', 'create', 'update', 'delete'];

        // Buat permission granular untuk setiap resource
        $permissions = [];
        foreach ($resources as $resource) {
            foreach ($actions as $action) {
            $permissions[] = $action . '_' . $resource;
            }
        }

        // Insert permissions jika belum ada
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        Permission::firstOrCreate(['name' => 'access_settings', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view_document_audit_trail', 'guard_name' => 'web']);
        foreach (['access_company', 'access_crm', 'access_project_management', 'access_documents', 'access_integration', 'view_integration', 'manage_integration', 'run_integration_sync', 'view_queue_jobs', 'view_email_queue', 'retry_queue_jobs', 'manage_workspace_modules', 'manage_workspace_branding', 'view_system_health', 'test_system_connections', 'manage_hris_expense_categories', 'view_hris_regions', 'manage_hris_regions', 'manage_crm_pipeline', 'manage_crm_team'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        foreach (['view_role', 'view_any_role', 'create_role', 'update_role', 'delete_role', 'view_audit_trail'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        foreach ([
            'access_hris',
            'approve_hris_request',
            'manage_hris_settings',
            'view_hris_approvals',
            'view_hris_leave_summary',
            'view_hris_overtime_summary',
            'view_hris_payroll',
            'manage_hris_payroll',
            'view_hris_payroll_audit_trail',
            'view_hris_reimbursement_summary',
            'view_hris_cash_advance_summary',
            'print_hris_reimbursement',
            'print_hris_cash_advance',
            'print_hris_overtime',
            'print_hris_leave',
            'process_hris_payment',
            'view_employee_payroll_account',
            'update_employee_payroll_account',
            'view_employee_reimbursement_account',
            'update_employee_reimbursement_account',
        ] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Buat role super_admin, admin, member
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $member = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web']);
        $financeAdmin = Role::firstOrCreate(['name' => 'finance_admin', 'guard_name' => 'web']);
        $financeReviewer = Role::firstOrCreate(['name' => 'finance_reviewer', 'guard_name' => 'web']);
        $documentAdmin = Role::firstOrCreate(['name' => 'document_admin', 'guard_name' => 'web']);
        $crmAdmin = Role::firstOrCreate(['name' => 'crm_admin', 'guard_name' => 'web']);
        $projectAdmin = Role::firstOrCreate(['name' => 'project_admin', 'guard_name' => 'web']);
        $crmMember = Role::firstOrCreate(['name' => 'crm_member', 'guard_name' => 'web']);
        $projectMember = Role::firstOrCreate(['name' => 'project_member', 'guard_name' => 'web']);
        $auditor = Role::firstOrCreate(['name' => 'auditor', 'guard_name' => 'web']);

        // super_admin: semua permission
        $superAdmin->syncPermissions(Permission::all());

        // admin: semua permission kecuali user delete
        $adminPermissions = Permission::whereNotIn('name', [
            'delete_user', 'view_email_queue', 'retry_queue_jobs',
            'print_hris_reimbursement', 'print_hris_cash_advance', 'print_hris_overtime', 'print_hris_leave',
            'process_hris_payment', 'view_hris_payroll', 'manage_hris_payroll',
        ])->get();
        $admin->syncPermissions($adminPermissions);

        $documentPermissions = Permission::whereIn('name', [
            'view_company', 'view_any_company',
            'view_project', 'view_any_project',
            'view_vendor', 'view_any_vendor',
            'view_document_type', 'view_any_document_type',
            'view_document', 'view_any_document', 'create_document', 'update_document',
            'delete_document', 'create_document_type', 'update_document_type',
        ])->get();
        $documentAdmin->syncPermissions($documentPermissions);
        $financeAdmin->syncPermissions($documentPermissions);
        $financeAdmin->givePermissionTo(Permission::firstOrCreate(['name' => 'process_hris_payment', 'guard_name' => 'web']));
        $financeAdmin->givePermissionTo(Permission::whereIn('name', ['view_hris_payroll', 'manage_hris_payroll'])->get());
        $financeAdmin->givePermissionTo(Permission::where('name', 'print_hris_overtime')->first());
        $financeAdmin->givePermissionTo(Permission::where('name', 'view_hris_payroll_audit_trail')->first());
        $financeReviewer->syncPermissions($documentPermissions->filter(fn ($permission) => str_starts_with($permission->name, 'view')));
        $documentAuditPermission = Permission::firstOrCreate(['name' => 'view_document_audit_trail', 'guard_name' => 'web']);
        $documentAdmin->givePermissionTo($documentAuditPermission);
        $financeAdmin->givePermissionTo($documentAuditPermission);
        $financeReviewer->givePermissionTo($documentAuditPermission);
        $auditor->syncPermissions([$documentAuditPermission]);

        $crmPermissions = Permission::whereIn('name', [
            'view_company', 'view_any_company',
            'view_crm_account', 'view_any_crm_account', 'create_crm_account', 'update_crm_account', 'delete_crm_account',
            'view_crm_lead', 'view_any_crm_lead', 'create_crm_lead', 'update_crm_lead', 'delete_crm_lead',
            'view_crm_opportunity', 'view_any_crm_opportunity', 'create_crm_opportunity', 'update_crm_opportunity', 'delete_crm_opportunity',
            'view_crm_activity', 'view_any_crm_activity', 'create_crm_activity', 'update_crm_activity', 'delete_crm_activity',
            'manage_crm_pipeline', 'manage_crm_team',
        ])->get();
        $crmAdmin->syncPermissions($crmPermissions);
        $crmMember->syncPermissions($crmPermissions->filter(fn ($permission) => str_starts_with($permission->name, 'view')));
        $integrationPermissions = Permission::whereIn('name', ['access_integration', 'view_integration', 'manage_integration', 'run_integration_sync'])->get();
        $admin->givePermissionTo($integrationPermissions);
        $admin->givePermissionTo(Permission::where('name', 'view_queue_jobs')->first());

        $projectPermissions = Permission::whereIn('name', [
            'view_company', 'view_any_company', 'view_project', 'view_any_project', 'create_project', 'update_project', 'delete_project',
            'view_ticket', 'view_any_ticket', 'create_ticket', 'update_ticket', 'delete_ticket',
            'view_note', 'view_any_note', 'create_note', 'update_note', 'delete_note',
            'view_comment', 'view_any_comment', 'create_comment', 'update_comment', 'delete_comment',
        ])->get();
        $projectAdmin->syncPermissions($projectPermissions);
        $projectMember->syncPermissions($projectPermissions->filter(fn ($permission) => str_starts_with($permission->name, 'view')));

        // Role dan permission HRIS adalah master data migration
        // 2026_10_26_000006_reconcile_hris_role_permission_master.
        $hrisAdmin = Role::query()->where('name', 'hris_admin')->where('guard_name', 'web')->first();
        $hrisMember = Role::query()->where('name', 'hris_member')->where('guard_name', 'web')->first();
        $claimAuditPermission = Permission::firstOrCreate(['name' => 'view_claim_audit_trail', 'guard_name' => 'web']);
        $superAdmin->givePermissionTo($claimAuditPermission);
        $hrisAdmin?->givePermissionTo($claimAuditPermission);

        // Member hanya melihat katalog dan metadata dokumen.
        $memberPermissions = Permission::where(function($q) {
            $q->whereIn('name', [
                'view_company', 'view_any_company',
                'view_project', 'view_any_project',
                'view_vendor', 'view_any_vendor',
                'view_document_type', 'view_any_document_type',
                'view_document', 'view_any_document',
            ]);
        })->get();
        $member->syncPermissions($memberPermissions);

        // Akses modul dipisahkan dari permission resource agar kartu dan menu
        // modul dapat disembunyikan tanpa mengubah kontrol CRUD per resource.
        $moduleAccess = [
            'access_company' => ['view_any_company', 'view_any_vendor'],
            'access_crm' => ['view_any_crm_account', 'view_any_crm_lead', 'view_any_crm_opportunity', 'view_any_crm_activity'],
            'access_project_management' => ['view_any_project', 'view_any_ticket'],
            'access_documents' => ['view_any_document', 'view_any_document_type'],
            'access_hris' => ['view_any_employee', 'view_any_leave_request'],
            'access_integration' => ['view_integration'],
        ];
        foreach ([$admin, $member, $financeAdmin, $financeReviewer, $documentAdmin, $crmAdmin, $projectAdmin, $crmMember, $projectMember, $hrisAdmin, $hrisMember] as $role) {
            foreach ($moduleAccess as $modulePermission => $signals) {
                if ($role->hasAnyPermission($signals)) {
                    $role->givePermissionTo($modulePermission);
                }
            }
        }
        $superAdmin->givePermissionTo(array_keys($moduleAccess));

        // Otomatis assign role member ke user baru (hanya contoh, implementasi production sebaiknya di observer User::created)
        // User::whereDoesntHave('roles')->update(['role_id' => $member->id]);
    }
}

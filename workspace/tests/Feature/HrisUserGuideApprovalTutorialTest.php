<?php

use Core\Models\User;

it('documents each HRIS request approval workflow through its final status', function () {
    $user = User::factory()->create();

    $leave = $this->actingAs($user)->get(route('workspace.user-guide', [
        'module' => 'hris', 'group' => 'attendance', 'feature' => 'leave-create',
    ]));
    $leave->assertOk()
        ->assertSee('status awal menjadi Menunggu Atasan')
        ->assertSee('leave-menu-navigation.webp')
        ->assertSee('leave-ajukan-button.webp')
        ->assertSee('hris-approval-list-full.png')
        ->assertSee('seluruh tombol aksi terlihat')
        ->assertSee('hris-approval-detail.webp')
        ->assertSee('Detail pengajuan approval dengan tiga tombol keputusan')
        ->assertSee('Setelah Atasan menyetujui, HR')
        ->assertSee('hris-approval-detail-hr.png')
        ->assertSee('Detail pengajuan Cuti &amp; Sakit pada tahap HR')
        ->assertSee('Proses berakhir setelah HR menetapkan keputusan')
        ->assertDontSee('my-approvals-summary.webp')
        ->assertSee('minta-revisi.webp')
        ->assertSee('my-approvals-tabs.webp')
        ->assertSee('my-approvals-summary.webp');

    $overtime = $this->actingAs($user)->get(route('workspace.user-guide', [
        'module' => 'hris', 'group' => 'attendance', 'feature' => 'overtime-create',
    ]));
    $overtime->assertOk()
        ->assertSee('Workflow lembur adalah Atasan')
        ->assertSee('HR membuka Approval Pengajuan')
        ->assertSee('Alur selesai setelah HR menetapkan keputusan')
        ->assertSee('hris-nav-approval-list.webp')
        ->assertSee('hris-approval-list-full.png');

    $claim = $this->actingAs($user)->get(route('workspace.user-guide', [
        'module' => 'hris', 'group' => 'finance', 'feature' => 'claims-create',
    ]));
    $claim->assertOk()
        ->assertSee('status awal menjadi Menunggu Atasan')
        ->assertSee('Finance membuka Approval Pengajuan')
        ->assertSee('Approver final membuka Approval Pengajuan')
        ->assertSee('pencatatan pembayaran Finance adalah proses terpisah')
        ->assertSee('my-approvals-tabs.webp');

    $approvals = $this->actingAs($user)->get(route('workspace.user-guide', [
        'module' => 'hris', 'group' => 'approvals', 'feature' => 'approvals',
    ]));
    $approvals->assertOk()
        ->assertSee('hris-approval-list-full.png')
        ->assertSee('semua tombol aksi terlihat tanpa terpotong');

    $leaveList = $this->actingAs($user)->get(route('workspace.user-guide', [
        'module' => 'hris', 'group' => 'attendance', 'feature' => 'leave',
    ]));
    $leaveList->assertOk()
        ->assertSee('hris-leave-list-filtered.png')
        ->assertSee('Gunakan pencarian atau filter nomor pengajuan')
        ->assertSee('Buka detail untuk memeriksa tanggal, durasi, status, dan riwayat proses')
        ->assertSee('hris-leave-list-action-open.png')
        ->assertDontSee('leave-list-filters.webp')
        ->assertDontSee('leave-row-actions.webp')
        ->assertDontSee('overtime-list-filters.webp');

    $contextualActionGuides = [
        ['module' => 'company', 'group' => 'master-data', 'feature' => 'companies', 'image' => 'company-row-action-open.png', 'old' => 'company-row-actions.webp'],
        ['module' => 'hris', 'group' => 'employee-data', 'feature' => 'employees', 'image' => 'employee-row-action-open.png', 'old' => 'employee-row-actions.webp'],
        ['module' => 'hris', 'group' => 'employee-data', 'feature' => 'payment-accounts', 'image' => 'employee-row-action-open.png', 'old' => 'employee-row-actions.webp'],
        ['module' => 'hris', 'group' => 'attendance', 'feature' => 'leave-summary', 'image' => 'leave-summary-row-action-open.png', 'old' => 'leave-summary-row-actions.webp'],
        ['module' => 'hris', 'group' => 'approvals', 'feature' => 'my-approvals', 'image' => 'my-approvals-row-action-open.png', 'old' => 'my-approvals-row-action.webp'],
    ];

    foreach ($contextualActionGuides as $guide) {
        $response = $this->actingAs($user)->get(route('workspace.user-guide', [
            'module' => $guide['module'], 'group' => $guide['group'], 'feature' => $guide['feature'],
        ]));
        $response->assertOk()->assertSee($guide['image'])->assertDontSee($guide['old']);
    }

    $leaveSummary = $this->actingAs($user)->get(route('workspace.user-guide', [
        'module' => 'hris', 'group' => 'attendance', 'feature' => 'leave-summary',
    ]));
    $leaveSummary->assertOk()
        ->assertSee('hris-leave-summary-navigation-detailed.png')
        ->assertSee('pemilih modul terbuka');

    $filterActionGuides = [
        ['module' => 'company', 'group' => 'master-data', 'feature' => 'companies'],
        ['module' => 'hris', 'group' => 'employee-data', 'feature' => 'employees'],
        ['module' => 'hris', 'group' => 'attendance', 'feature' => 'leave-summary'],
        ['module' => 'hris', 'group' => 'approvals', 'feature' => 'approvals'],
        ['module' => 'hris', 'group' => 'approvals', 'feature' => 'my-approvals'],
    ];

    foreach ($filterActionGuides as $guide) {
        $response = $this->actingAs($user)->get(route('workspace.user-guide', [
            'module' => $guide['module'], 'group' => $guide['group'], 'feature' => $guide['feature'],
        ]));
        $response->assertOk()
            ->assertSee('filter-actions-reset-apply.png')
            ->assertDontSee('images/user-guide/steps/terapkan.webp')
            ->assertDontSee('images/user-guide/steps/reset.webp');
    }
});

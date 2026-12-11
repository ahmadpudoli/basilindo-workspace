# Dokumentasi Basilindo Workspace

Dokumentasi ini menjadi sumber kebenaran proyek selain kode. Agen wajib membaca dokumen yang relevan sebelum bekerja dan memperbarui checklist serta log setelah bekerja.

## Peta dokumen

- [Arsitektur](architecture.md)
- [Pedoman UI/UX template `pos-laravel-admin`](ui-reference-pos-laravel-admin.md)
- [Domain model](domain-model.md)
- [Keamanan](security.md)
- [Identitas dan login lokal](identity.md)
- [Roadmap](roadmap.md)
- [Checklist fitur](feature-checklist.md)
- [Keputusan arsitektur](decisions.md)
- [Keputusan timestamp event approval HRIS](decisions/hris-approval-event-timestamps.md)
- [Keputusan pencatatan lembur ke penggajian HRIS](decisions/hris-overtime-payroll.md)
- [Keputusan preferensi email notifikasi per kategori](decisions/email-notification-preferences.md)
- [Keputusan pengelolaan sesi akun](decisions/account-session-management.md)
- [Keputusan baseline runtime PHP 8.5](decisions/php-runtime-85.md)
- [Keputusan instalasi PWA Workspace](decisions/workspace-pwa-install.md)
- [Keputusan notifikasi perangkat Workspace](decisions/workspace-web-push-notifications.md)
- [Keputusan pengumuman Workspace](decisions/workspace-announcements.md)
- [Keputusan rendering PDF pada dokumen cetak reimbursement](decisions/hris-claim-print-pdf-rendering.md)
- [Requirement provisioning akun dan akses aplikasi](requirements/account-provisioning-and-application-access.md)
- [Requirement ubah password akun Workspace](requirements/account-password-change.md)
- [Requirement pengelolaan sesi akun Workspace](requirements/account-session-management.md)
- [Requirement preferensi email notifikasi](requirements/notification-email-preferences.md)
- [Requirement notifikasi perangkat dan badge Workspace](requirements/workspace-web-push-notifications.md)
- [Requirement Basilindo Workspace modular monolith](requirements/workspace-modular-monolith.md)
- [Requirement zoom gambar pada modal preview Workspace](requirements/workspace-image-preview.md)
- [Requirement tampilan mobile popup dokumen](requirements/workspace-document-preview-mobile.md)
- [Batas unggah file Workspace](requirements/workspace-file-upload-limits.md)
- [Requirement projection application access](requirements/application-access-projection.md)
- [Panduan provisioning akun (Markdown)](panduan-provisioning-akun.md)
- [Panduan provisioning akun (Markdown canonical)](panduan-provisioning-akun.md)
- `panduan-provisioning-akun.docx` adalah artefak versi sebelumnya dan perlu diregenerasi sebelum dibagikan.
- [Requirement shared core](requirements/shared-core-architecture.md)
- [Requirement modul Pengaturan Workspace](requirements/workspace-settings.md)
- [Requirement pengumuman Workspace](requirements/workspace-announcements.md)
- [Requirement locale tanggal dan waktu Workspace](requirements/workspace-date-locale.md)
- [Requirement identitas aplikasi Workspace](requirements/workspace-branding-settings.md)
- [Requirement company visibility scope](requirements/company-visibility-scope.md)
- [Requirement company detail dan brand asset](requirements/company-detail-and-brand-assets.md)
- [Requirement company vendor management](requirements/company-vendor-management.md)
- [Panduan validasi form CRUD](requirements/crud-form-validation.md)
- [Requirement audit trail Workspace](requirements/audit-trail.md)
- [Standard pagination Workspace](requirements/workspace-ui-pagination.md)
- [Requirement halaman Integrasi Odoo](requirements/integration-dashboard-ui.md)
- [Requirement daftar Role Core](requirements/core-role-list.md)
- [Log pekerjaan](logs/)
- [Audit pemakaian kolom HRIS, Pengaturan, dan Perusahaan (2026-12-08)](logs/2026-12-08-database-column-usage-audit.md)
- [Runbook backup dan restore](operations/backup-restore.md)
- [Runbook deployment Workspace dan sinkronisasi asset](operations/workspace-deployment.md)
- [Monitoring](operations/monitoring.md)
- [Requirement health dan monitoring](requirements/monitoring-and-health.md)
- [Requirement halaman Kesehatan Sistem Core](requirements/system-health-page.md)
- [Requirement modul HRIS](requirements/hris-module.md)
- [Requirement Panduan Pengguna Workspace](requirements/workspace-user-guide.md)
- [Requirement AJAX form pengajuan lembur](requirements/hris-overtime-form-ajax.md)
- [Requirement data pembayaran karyawan HRIS](requirements/hris-employee-payment-accounts.md)
- [Keputusan sumber dan identitas master bank HRIS](decisions/hris-bank-master-source.md)
- [Requirement reimbursement HRIS](requirements/hris-reimbursement.md)
- [Requirement approval final pada cetakan reimbursement](requirements/hris-claim-print-final-approval.md)
- [Requirement ringkasan reimbursement dan cash advance HRIS](requirements/hris-claim-summary-dashboard.md)
- [Requirement ringkasan cuti dan sakit HRIS](requirements/hris-leave-summary.md)
- [Requirement penghapusan kolom rentang tanggal legacy pengajuan cuti](requirements/hris-leave-request-date-columns.md)
- [Requirement ringkasan lembur HRIS](requirements/hris-overtime-summary.md)
- [Requirement Pengajuan Saya HRIS](requirements/hris-my-approvals.md)
- [Requirement pencatatan lembur ke penggajian HRIS](requirements/hris-overtime-payroll.md)
- [Requirement batas durasi lembur HRIS](requirements/hris-overtime-duration-limits.md)
- [Requirement pratinjau lembar A4 cetakan reimbursement](requirements/hris-claim-print-a4-preview.md)
- [Requirement master kategori biaya reimbursement HRIS](requirements/hris-expense-categories.md)
- [Requirement single-app identity](requirements/single-app-identity.md)
- [Requirement Workspace runtime tunggal](requirements/workspace-runtime.md)
- [Requirement layout Docker image Workspace](requirements/docker-runtime-image-layout.md)
- [Requirement sinkronisasi asset Docker Workspace](requirements/workspace-docker-asset-sync.md)
- [Requirement secret Redis dan MinIO pada Docker Compose](requirements/infra-service-secrets.md)
- [Requirement route IP publik ke Workspace melalui Nginx](requirements/workspace-ip-nginx-route.md)
- [Requirement runtime PHP 8.5](requirements/php-runtime.md)
- [Requirement registry worker dan email notifikasi](requirements/queue-worker-registry-and-email-notifications.md)
- [Requirement rotasi log harian container](requirements/daily-container-logs.md)
- [Requirement integrasi Odoo read-only](requirements/integration-odoo-readonly.md)
- [Requirement tautan detail pengajuan pada notifikasi](requirements/notification-request-links.md)
- [Requirement PWA Workspace](requirements/workspace-pwa.md)
- [Requirement navigasi mobile Workspace](requirements/workspace-mobile-navigation.md)
- [Requirement utilitas navbar pada menu akun](requirements/workspace-account-menu-utilities.md)
- [Requirement loading navigasi global Workspace](requirements/workspace-global-navigation-loading.md)
- [Requirement posisi notifikasi hasil aksi Workspace](requirements/workspace-global-feedback-position.md)
- [Requirement migrasi fitur legacy ke Workspace](requirements/legacy-feature-migration-to-workspace.md)
- [Release checklist dan rollback](operations/release-checklist.md)
- CI baseline: `.github/workflows/workspace-ci.yml`

## Lingkup MVP

MVP berfokus pada penyimpanan dokumen privat, metadata terstruktur, pencarian multi-kriteria, relasi antar-dokumen, review manual, dan download bundel. OCR, automated extraction, integrasi akuntansi, dan machine learning diperlakukan sebagai fase lanjutan sampai alur bisnis dan kualitas data stabil.

## Cara memakai dokumentasi

1. Mulai dari `agents.md` di root untuk urutan kerja dan aturan implementasi.
2. Gunakan `architecture.md` dan `domain-model.md` saat membuat migration/service.
3. Gunakan `security.md` dan `sso.md` sebelum menyentuh authentication, authorization, upload, atau download.
4. Ambil pekerjaan dari `feature-checklist.md` sesuai urutan roadmap.
5. Catat pekerjaan pada file log dengan format tanggal `YYYY-MM-DD-agent-name.md`.

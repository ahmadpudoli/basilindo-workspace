# Migrasi ownership Project ke tabel `pm_`

## Perubahan

- Menambahkan migration additive untuk membuat `pm_projects`, `pm_project_parties`, dan `pm_project_members`, menyalin data dengan ID asli secara upsert, menjaga `project_number`, metadata integrasi/timestamps, dan menyelaraskan sequence. Tabel `core_` tetap dipertahankan; rollback migration tidak menghapus hasil backfill.
- Menambahkan model Project dan ProjectParty di Project Management pada koneksi `pm`.
- Mengarahkan CRUD Project, policy, ticket, import/export, relasi User/Company, CRM, Documents, dan HRIS ke model Project Management. Validasi Ticket kini memakai `pm_projects`.
- Mengubah sinkronisasi Project Odoo agar menulis melalui `ProjectIntegrationService` Project Management.
- Memperbarui requirement, arsitektur, domain model, checklist, serta keputusan penomoran Project.

## Verifikasi

- Review statis lintas Core/User/Company, Project Management, CRM, Documents, HRIS, routes/views, dan Odoo menemukan serta memperbaiki dua referensi tersisa: validasi `project_id` Dokumen yang menunjuk `core.projects` dan policy CTA dashboard yang memakai model Core lama.
- Pencarian ulang tidak menemukan query/runtime reference tersisa ke tabel/model Core Project. Model Core lama hanya tersisa untuk kompatibilitas arsip; migration historis tetap menyebut tabel Core sebagai sumber backfill.
- Sinkronisasi Odoo membaca pemetaan `external_references` dari Core, tetapi create/update Project kini melewati `ProjectIntegrationService` pada koneksi `pm`; ID lokal yang sama tetap digunakan untuk relasi opportunity CRM.
- Pada pemeriksaan awal, migration target belum dijalankan. Status dan rekonsiliasi terkini pada database lokal dicatat di bagian `Rekonsiliasi database lokal`; database rilis tetap perlu diverifikasi sebelum deployment.
- `php artisan test --filter=ProjectDomainOwnershipMigrationTest --no-ansi -vvv`: 4 test lulus, 15 assertion. Test mencakup backfill dan ID, pivot `pm_`, idempotensi upsert service, serta alur normalisasi Odoo dari mapped company sampai local reference.
- Pest memberi warning non-blocking karena tidak dapat menulis cache hasil pada `vendor/pestphp/pest/.temp/test-results`; seluruh assertion tetap lulus.
- Source Odoo eksternal dimock dalam test; koneksi Odoo aktual dan migration pada database non-test belum dijalankan.

## Risiko tersisa

- Tabel Core dipertahankan tanpa penghapusan; aplikasinya tidak lagi menggunakannya sebagai write path. Penetapan read-only operasional dan masa observasi dilakukan saat cutover database.
- Perubahan deployment harus memastikan database target menggunakan migration set Workspace dan koneksi `pm` ke database PostgreSQL yang sama dengan `core`.

## Perbaikan cakupan akses Project Management

- Query daftar Project/Tugas/Catatan/Komentar sekarang dibatasi memakai visibilitas Project dan membership PM; KPI dan pilihan filter memakai cakupan Project yang sama.
- `TicketPolicy::viewAny()` sekarang memeriksa relasi Project Management pada pivot `pm_project_members`, bukan relasi Core yang membaca pivot arsip.
- Menambahkan test untuk memastikan project di luar membership tidak muncul pada daftar dan membership PM memberi akses daftar Tugas.
- Query daftar Project/Tugas/Catatan/Komentar dan opsi/KPI menggunakan subquery langsung ke pivot `pm_project_members`, sehingga query lintas koneksi tidak menambahkan prefix atau tabel User yang salah.
- Verifikasi: test terarah daftar Project lulus (3 assertion), test policy membership Tugas lulus (1 assertion), dan test daftar Tugas lulus (3 assertion). `php -l` pada controller, kedua policy, dan test lulus.
- `WorkspaceAuthorizationTest`: 5 test lulus; satu test lama untuk `CrmAccountPolicy` gagal pada assertion cakupan perusahaan. Test itu berada di luar file policy yang diubah. Pest juga memberi warning cache hasil tidak dapat ditulis pada `vendor/pestphp/pest/.temp/test-results`.

## Perbaikan review sebelum rilis

- Dashboard Project Management, board, timeline, dan ekspor CSV tugas sekarang mengambil data melalui query visibilitas membership Project Management.
- CRUD Catatan/Komentar memakai permission resource masing-masing dan memeriksa scope Project/Tugas pada record; Status/Prioritas memakai permission Tugas. Aksi edit dan hapus memeriksa authorization record.
- Pilihan Project dokumen hanya memuat project milik perusahaan operasional pengguna. Create dan update dokumen menolak relasi project dan perusahaan yang tidak cocok.
- Acceptance criteria dan checklist diperbarui; test regresi mencakup dashboard/board/timeline/ekspor dan write tanpa permission.
- Verifikasi: `php artisan test --filter=ProjectManagementVisibilityRegressionTest --no-ansi` — 3 test lulus, 18 assertion. Cakupan: dashboard/board/timeline/ekspor berdasarkan membership, write catatan/status tanpa permission, dan update dokumen dengan Project perusahaan lain.
- Pest mengeluarkan warning non-blocking karena cache hasil tidak dapat ditulis di `vendor/pestphp/pest/.temp/test-results`; assertion test tetap lulus.

## Perbaikan review 1–2

- Validasi status dan prioritas tugas serta aturan import diarahkan ke tabel pada koneksi `pm`; tautan menu Catatan dan Komentar memakai permission `view_any_note` dan `view_any_comment` yang sama dengan controller.
- Verifikasi: test membuat tugas dengan status dan prioritas pada koneksi PM lulus (3 assertion); test navigasi Catatan/Komentar dengan permission yang sesuai juga lulus (3 assertion).
- Pest tetap memberi warning non-blocking karena cache hasil test tidak dapat ditulis di `vendor/pestphp/pest/.temp/test-results`.

## Rekonsiliasi database lokal

- `php artisan migrate:status --path=../core/database/migrations/file-organizer/2026_12_31_000001_migrate_project_ownership_to_pm.php --no-ansi` menunjukkan migration ownership berstatus `Ran` pada environment `local`; migration tidak dijalankan ulang.
- Koneksi `core` dan `pm` menunjuk database yang sama. Tabel Project berisi 10 row di kedua sisi; seluruh ID sama dan 0 perbedaan isi pada kolom yang dibackfill. Tabel party/member masing-masing berisi 0 row di kedua sisi.
- Tidak ada ID yang hilang pada kedua arah untuk ketiga tabel. Referensi project CRM, dokumen, claim HRIS, dan overtime HRIS masing-masing 0; orphan reference 0.
- Sequence Project PM berada pada ID maksimum 10 dan siap menghasilkan ID berikutnya. Sequence party/member masih pada state awal karena tabelnya kosong.
- Database environment selain target lokal ini belum diperiksa; rekonsiliasi deployment tetap wajib sebelum cutover rilis.

## Pembersihan review

- Menghapus `TicketsImport`, class import Excel tanpa pemanggil di repository. Route import tugas yang aktif tetap menggunakan CSV melalui `TicketDataController`.

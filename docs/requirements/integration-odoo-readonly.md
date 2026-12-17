# Requirement Integration Odoo Read-only

## Tujuan

Menyediakan boundary integrasi untuk mengambil referensi Odoo yang dibutuhkan CRM, project, lembur, dan reimbursement tanpa menulis ke database Odoo.

Fitur ini dimiliki platform Core dan diakses melalui **Pengaturan → Integrasi Odoo**, bukan sebagai modul launcher bisnis terpisah.

## Scope MVP

- koneksi PostgreSQL Odoo melalui environment, dengan akses database read-only;
- scheduler hanya dispatch job sinkronisasi melalui queue; service sync dijalankan oleh queue worker;
- job sinkronisasi menggunakan queue bernama odoo-sync;
- initial sync dan incremental sync melalui queue;
- initial sync manual dan incremental sync scheduler menggunakan kelas job serta queue `odoo-sync` yang sama dan diserialisasi agar tidak saling menimpa;
- projection `res_partner`, `crm_lead`, dan `project_project` ke database Workspace;
- projection `res_company` dan mapping manual `res_company` Odoo ke `core_companies` Workspace;
- normalisasi runtime berbasis upsert untuk pipeline CRM ke satu tabel `crm_opportunities` dengan `record_type` `lead` atau `opportunity`;
- normalisasi runtime project Odoo ke `core_projects` hanya setelah company mapping tersedia;
- external reference berdasarkan source system, database, entity type, dan external ID;
- riwayat proses dan error tanpa menyimpan credential atau isi sensitif;
- scheduler dapat diaktifkan melalui `ODOO_SYNC_ENABLED`;
- setiap tick scheduler (setiap menit) mencoba dispatch job incremental Odoo; heartbeat kesehatan juga berjalan setiap menit;
- output command pemicu scheduler ditambahkan ke file harian
  `storage/logs/integration-sync-odoo-scheduler-YYYY-MM-DD.log`; setiap baris
  stdout command diawali timestamp `[YYYY-MM-DD HH:MM:SS]` agar pesan dispatch
  dan kegagalan command mudah direkonsiliasi;
- transaksi HRIS tetap menjadi source of truth Workspace.
- Cursor incremental mengonversi waktu mulai run completed terakhir dari zona waktu aplikasi ke UTC sebelum dibandingkan dengan `write_date` Odoo (timestamp UTC tanpa zona waktu). Query mengulang rentang 15 menit secara inklusif dan idempotent untuk menangkap perubahan batas maupun perubahan yang terlewat saat perbaikan cursor.
- Run dengan satu atau lebih kegagalan record tidak memajukan cursor sukses; scheduler mencoba ulang perubahan dari cursor sukses sebelumnya.
- Resolver mapping CRM memvalidasi keberadaan akun/contact lokal yang dirujuk; referensi usang dipulihkan dari projection Odoo sebelum peluang di-upsert.
- Nama pada `core_companies` dengan `entity_type=company` dan `classification=internal` dikelola lokal dan tidak ditimpa oleh nilai nama dari Odoo; projection/reference Odoo tetap diperbarui.

## Kebijakan data integrasi

- Migration hanya membuat struktur tabel integrasi, index, constraint, dan permission yang diperlukan.
- Data perusahaan, contact, opportunity, dan project dari Odoo tidak boleh ditanam sebagai seed/master migration.
- Data Odoo masuk melalui proses sync runtime dan disimpan sebagai projection/reference record.
- Mapping perusahaan Odoo ke perusahaan Workspace adalah data operasional yang disimpan melalui menu Integrasi Odoo, bukan data migration.
- Jika kelak project diproyeksikan ke tabel domain Workspace, prosesnya tetap dilakukan oleh service sync/normalisasi setelah mapping tersedia; bukan melalui migration atau seeder.

## Boundary

Odoo adalah source of truth CRM/Sales/Project. Workspace hanya menyimpan projection referensi untuk kebutuhan pemilihan project dan konteks pengajuan. Tidak ada INSERT, UPDATE, atau DELETE ke database Odoo.

## Alur teknis dengan bahasa sederhana

Initial dan incremental memakai job serta queue yang sama. Bedanya hanya cara memilih record Odoo yang dibaca:

1. Tombol **Mulai initial sync** mengirim `RunOdooReferenceSync(full: true)` ke queue `odoo-sync`. Scheduler setiap menit mengirim job yang sama dengan `full: false`.
2. Worker mengambil job dan menjalankan `OdooReferenceSyncService`. Middleware mencegah initial dan incremental berjalan bersamaan.
3. **Initial sync** membaca semua record Odoo yang aktif untuk perusahaan, partner/contact, opportunity/pipeline, dan project. Setiap record disimpan atau diperbarui berdasarkan identitas eksternal Odoo, jadi initial sync dapat dijalankan ulang tanpa membuat duplikat.
4. **Incremental sync** hanya membaca record dengan `write_date` pada atau setelah cursor. Cursor diambil dari waktu mulai run sukses terakhir, ditafsirkan dalam zona waktu aplikasi, dikonversi ke UTC, lalu dimundurkan 15 menit. Karena query memakai batas inklusif (`>=`), record di sekitar batas dapat dibaca lagi; upsert membuat pengulangan itu aman.
5. Contoh: cursor run sukses pukul 16.45 WIB dikonversi menjadi 09.45 UTC lalu dimundurkan ke 09.30 UTC. Perubahan Odoo dengan `write_date` 09.41 UTC akan diambil.
6. Record yang lolos seleksi menjalani jalur projection dan normalisasi yang sama pada kedua mode. Perubahan stage opportunity, misalnya, dipetakan dari stage Odoo ke stage Workspace lalu meng-update opportunity yang sudah memiliki external reference.
7. Jika semua record berhasil, run berstatus `completed` dan menjadi dasar cursor berikutnya. Jika ada record gagal, run berstatus `failed`, error dicatat, dan cursor sukses tidak maju agar rentang tersebut dicoba lagi.
8. Untuk perusahaan internal yang dipetakan, nama lokal Workspace tetap dipertahankan. Nama Odoo tetap diperbarui pada projection/reference Odoo, tetapi tidak mengganti `core_companies.name`.

Record yang saat ini diarsipkan/nonaktif di Odoo tidak termasuk query sinkronisasi karena sumber hanya membaca record aktif.

## Acceptance criteria

1. User dengan permission Integration dapat menguji koneksi dan menjalankan initial/incremental sync.
2. Job yang diulang tidak membuat duplicate karena unique external reference.
3. Kegagalan pada satu record dicatat tanpa menghentikan seluruh batch.
4. Form HRIS tetap menggunakan transaksi lokal dan tidak bergantung pada query langsung saat halaman dibuka.
5. Adapter data Odoo dapat diganti dari PostgreSQL read-only ke API tanpa mengubah service sync.
6. Project Odoo membawa `company_id` pemilik; project yang belum memiliki mapping perusahaan tidak boleh dinormalisasi sebagai project HRIS.
7. Sync berulang mempertahankan mapping perusahaan dan tidak membuat duplicate CRM pipeline item atau project.
8. Halaman riwayat sinkronisasi menyediakan pencarian, filter jenis/status, pagination 10/25/50/100, dan sorting server-side melalui query string.
9. Status pipeline hasil sync merepresentasikan closing status; jika Odoo belum menunjukkan closing/lost/closed, `status` dan `closing_status_id` tetap `null`.
10. Field closing dan komersial (`lost_reason`, `won_at`, `closed_at`, `po_number`, `po_document_id`, `team_id`) hanya diisi dari sumber atau mapping yang tersedia; field tanpa sumber tidak boleh diisi dengan asumsi.
11. Mapping perusahaan menggunakan external key Odoo; pencocokan nama hanya menghasilkan kandidat dan tidak menyimpan mapping tanpa konfirmasi user.
12. Satu perusahaan Workspace tidak boleh dipetakan ke lebih dari satu perusahaan Odoo dalam source database yang sama.
13. Command scheduler tidak menjalankan service sinkronisasi secara langsung; command hanya dispatch RunOdooReferenceSync dan queue worker menjalankannya.
14. Job sync incremental dan full tidak boleh berjalan bersamaan dengan jenis yang sama karena job memiliki unique lock.
15. Output command scheduler Odoo ditambahkan ke file log khusus, bukan dibuang ke `NUL`; file tersebut menunjukkan hasil dispatch command, sedangkan hasil pemrosesan sync dicatat oleh queue job/worker.
16. Scheduler mencoba dispatch incremental Odoo setiap menit; command hanya dispatch job dan tidak menjalankan proses sinkronisasi berat pada proses scheduler.
17. Initial sync dan scheduler menjalankan `RunOdooReferenceSync` pada queue `odoo-sync`; full vs incremental hanya menentukan rentang record, sedangkan normalisasi/upsert dan penanganan error menggunakan pipeline service yang sama.
18. Run gagal/parsial tidak menjadi cursor incremental. Run sukses berikutnya mengulang timestamp batas sebelumnya untuk menghindari record yang berubah pada presisi waktu yang sama atau saat run sebelumnya berlangsung.
19. Sinkronisasi company tidak menulis `display_name` Odoo ke `core_companies.name` untuk perusahaan internal; seluruh projection Odoo tetap menyimpan nama dari sumber.
20. Perubahan `write_date` Odoo dalam jendela incremental UTC diambil dan memperbarui record lokal yang sama melalui external reference, tanpa membuat duplikat.

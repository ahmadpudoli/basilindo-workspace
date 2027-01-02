# Requirement: migrasi ownership domain Project ke Project Management

## Tujuan

Menjadikan Project Management satu-satunya pemilik data Project. Integrasi Odoo di Core menjadi adapter yang memanggil application service Project Management.

## Acceptance criteria

- Schema target memakai `pm_projects`, `pm_project_parties`, dan `pm_project_members` pada koneksi `pm`.
- Backfill mempertahankan seluruh ID Project dan `project_number`, relasi client/vendor/partner, membership, timestamps, serta data integrasi Odoo.
- Tidak ada duplikasi Project kanonis setelah cutover.
- Seluruh CRUD Project, CRM conversion/link, Document Management, HRIS, authorization, import/export, dan pencarian memakai kontrak/model Project Management yang baru.
- Daftar Project, Tugas, Catatan, dan Komentar hanya mengembalikan data dalam cakupan policy/member pengguna; KPI dan opsi filter Project mengikuti cakupan yang sama.
- Dashboard, papan, timeline, dan ekspor Tugas memakai cakupan data Project/Tugas yang sama dengan daftar.
- CRUD Catatan/Komentar memakai permission granular; Status/Prioritas memakai permission Tugas, termasuk authorization pada record saat edit/hapus.
- Opsi Status/Prioritas Tugas dan validasi import memeriksa tabel pada koneksi Project Management; tautan navigasi Catatan/Komentar mengikuti permission halaman masing-masing.
- Relasi Project pada dokumen dibatasi ke perusahaan operasional yang sama saat tampil, dibuat, dan diperbarui.
- Dashboard, board, timeline, dan ekspor Tugas tidak membocorkan Project/Tugas di luar cakupan membership pengguna.
- Pemeriksaan akses daftar Tugas membaca keanggotaan melalui pivot `pm_project_members` setelah cutover.
- Adapter Odoo tidak menulis langsung ke model atau tabel Core lama dan tetap idempotent berdasarkan sumber/external ID.
- Referensi lintas modul divalidasi server-side; authorization company scope tetap berlaku.
- Cutover memiliki rekonsiliasi jumlah row, ID, party, member, project number, referensi CRM/dokumen/HRIS, sequence, dan pemeriksaan orphan.
- Tabel Core lama dipertahankan selama dan setelah cutover sebagai arsip read-only; migrasi ini tidak menghapus tabel atau kolom lama.
- Migration up/down aman, dapat dijalankan ulang sesuai pola repository, mempertahankan data, dan tidak memakai `migrate:fresh` di database berisi data.
- Test mencakup backfill, idempotensi, referensi lintas modul, Odoo sync, authorization list/pivot, dan rollback/failure path.

## Rencana migrasi

1. **Discovery dan baseline:** inventarisasi seluruh model, query mentah, validation rule, FK, job, import/export, policy, integration writer, seeder, test, dan dashboard yang membaca atau menulis project, parties, atau members. Rekam row count dan checksum/reference sample tanpa menampilkan data rahasia.
2. **Schema additive:** buat tiga tabel `pm_` dengan kolom, index, unique constraint, dan FK internal yang sesuai. Tidak menghapus atau rename tabel `core_`.
3. **Backfill terkontrol:** salin data dengan ID asli melalui migration/job one-off yang idempotent; set sequence; verifikasi row count dan relasi. Saat cutover, hentikan sementara mutasi project/Odoo sync untuk final delta dan validasi.
4. **Pindahkan boundary code:** tetapkan model/service PM sebagai write path; migrasikan consumer PM, CRM, Document Management, HRIS, policy, import/export, dan raw validation query. Ubah Core Odoo adapter agar memanggil application service PM.
5. **Cutover:** arahkan read/write ke PM; jalankan rekonsiliasi semua referensi. Jangan dual-write tanpa mekanisme konsistensi yang eksplisit.
6. **Kompatibilitas dan rollback:** pertahankan tabel Core sebagai snapshot read-only selama periode rollback. Jika gagal sebelum cutover final, kembalikan aplikasi ke Core tanpa kehilangan write karena mutasi dibekukan pada fase cutover; jika setelah write PM aktif, rollback memerlukan reverse reconciliation yang terdokumentasi.
7. **Retensi lama:** setelah periode observasi, tandai tabel Core lama sebagai arsip read-only dan keluarkan dari runtime. Jangan menghapus tabel atau kolom; pembersihan data hanya boleh menjadi keputusan terpisah dengan kebijakan retensi, backup tervalidasi, audit, dan jalur rollback.

## Status implementasi — 2026-12-31

- Migration additive membuat `pm_projects`, `pm_project_parties`, dan `pm_project_members`, menyalin ID/metadata dari tabel `core_`, dan menyelaraskan sequence PostgreSQL. Migration tidak menghapus tabel lama; `down()` mempertahankan salinan PM agar rollback aplikasi tidak membuang data.
- Model Project dan ProjectParty, CRUD, relasi User/Company, CRM, Documents, HRIS, import/export, dan validasi ticket kini memakai model Project Management pada koneksi `pm`.
- Sinkronisasi Odoo mengirim perubahan Project melalui `ProjectIntegrationService`.
- Pada 2026-12-31, migration dan rekonsiliasi telah diverifikasi pada database lokal yang aktif; database rilis di luar lingkungan lokal tetap harus diverifikasi sebelum deployment/cutover. Tabel Core lama tetap dipertahankan; tidak ada penghapusan schema.

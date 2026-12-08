# Audit pemakaian kolom HRIS, Pengaturan, dan Perusahaan

## Lingkup dan metode

- Memeriksa skema database development yang terhubung melalui Laravel, migration aktif, model, controller/service, dan Blade yang terkait HRIS, Pengaturan/Core, serta Perusahaan.
- Metadata database menunjukkan 103 tabel pada database Workspace dengan ukuran total sekitar 11,78 MB; terdapat data pada tabel yang diperiksa, sehingga audit ini tidak menghapus kolom.
- Status pemakaian ditentukan dari referensi runtime dan data non-null. Nama kolom yang hanya tidak muncul di halaman UI tidak dianggap bukti bahwa kolomnya mati.

## Hasil database aktual

| Tabel | Kondisi aktual | Kesimpulan |
| --- | --- | --- |
| `core_companies` | 57 baris, 27 kolom; 50 baris memiliki flag integrasi atau `source_system` | Kolom identitas, klasifikasi/roles, hierarki, visibility, logo, dan penanda integrasi memiliki consumer aktif. Tidak ditemukan kandidat drop yang aman. |
| `core_company_user` | Pivot membership dengan `company_id`, `user_id`, `scope_role`, timestamps | Semua kolom dipakai oleh relasi user–company atau timestamp pivot. |
| `core_users` | 8 akun; `google_id` terisi pada 0 akun | `google_id` tidak dipakai oleh autentikasi Workspace; selain definisi migration, hanya ada di `$fillable`. `$fillable` sudah dihentikan agar aplikasi tidak lagi menerima mass assignment untuk kolom ini. Kolom fisik menjadi kandidat deprecate/drop setelah kebijakan migrasi mengizinkan. |
| `core_settings` | 3 baris | `key`, `value`, dan `user_id` dipakai untuk pengaturan global/per-user; `group` ditulis sebagai metadata pengelompokan. Tidak ada kandidat yang terbukti mati. |
| `hris_employees` | 15 kolom pada skema aktual | Identitas, kontak, status, atasan, tanggal kerja, dan unit organisasi dipakai dalam form, daftar, scope, atau workflow HRIS. |
| `hris_settings` | 6 baris, 10 kolom | `company_id`, `key`, `value`, `effective_from`, `is_active`, `archived_at`, dan `archived_by` dipakai resolver serta pengelolaan aktif/arsip. Pertahankan semuanya. |
| `hris_leave_requests` | 37 baris; `start_date` dan `end_date` kosong pada seluruh baris; tabel `hris_leave_request_dates` memiliki 33 rincian tanpa orphan | Workflow aktif menulis dan membaca tanggal dari relasi rincian. Controller menyortir lewat subquery `leave_date`; accessor model bernama `start_date`/`end_date` menghitung dari relasi tersebut. Form lama yang menampilkan rentang tanggal tidak dikembalikan controller aktif. Indeks gabungan lama `employee_id/start_date/end_date` masih bergantung pada kedua kolom. |
| `hris_claims` | 36 klaim; `supporting_document_id` dan `accountability_document_id` kosong, `payment_proof_id` terisi pada 1 klaim, `payment_proof_object_key` pada 4 klaim | `supporting_document_id` masih jalur kompatibilitas input/kode klaim dan fallback migrasi lampiran. `accountability_document_id` wajib ditulis pada pengiriman pertanggungjawaban cash advance. `payment_proof_id` masih field validasi, form, dan disimpan saat pencatatan pembayaran; object key adalah sumber file aktual untuk pratinjau/unduh. Tidak satu pun aman dihapus saat ini. |
| `hris_claim_expense_items` / `hris_claim_expense_attachments` | 25 item; `attachment_reference` terisi 2, `attachment_object_key` terisi 25; 38 attachment dengan 35 aktif dan semua memiliki object key | Object key item dan tabel attachment aktif untuk simpan, tampil, pratinjau, dan penghapusan bukti. `attachment_reference` masih dibawa pada konversi form lama, snapshot, dan tampilan detail; nilai non-null juga masih ada. Jangan hapus. |
| `hris_expense_categories` | 9 kolom | Kolom aktif/nonaktif dan arsip termasuk `archived_at`/`archived_by` digunakan untuk audit dan pemulihan. |
| `core_announcements` / `core_announcement_targets` | Tabel target terpisah sudah digunakan | `audience_type` dan `audience_value` pada announcement masih ditulis dan dibaca sebagai fallback kompatibilitas; belum aman dihapus. |

## Perubahan yang diterapkan

- Menghapus `google_id` dari mass-assignment allowlist model User. Kolom database tetap dipertahankan agar data/schema tidak dihapus oleh migration.
- Setelah dikonfirmasi bahwa 37 pengajuan pada database lokal adalah data uji, ditambahkan dan diterapkan migration `2026_12_08_000002_remove_legacy_leave_request_range_columns` untuk menghapus indeks gabungan legacy lalu kolom `start_date` dan `end_date`.
- Migration `down()` menambahkan kembali kedua kolom sebagai nullable, menyusun batas min/max dari tanggal rincian, lalu membuat ulang indeks lama. Jika tanggal rincian tidak berurutan, rollback ke bentuk rentang lama tidak dapat mempertahankan celah; tabel rincian tetap merupakan sumber tanggal lengkap.

## Kandidat tindak lanjut

1. `core_users.google_id`: tidak ada nilai pada 8 akun dan tidak ada consumer auth runtime. Kolom dapat dipertimbangkan untuk dihapus hanya setelah kebijakan migrasi proyek mengizinkan penghapusan kolom dan backup/rollback terencana.
2. `hris_leave_requests.start_date`, `hris_leave_requests.end_date`: telah dihapus dari database lokal melalui migration setelah pengguna mengonfirmasi bahwa isinya merupakan data uji. Runtime memakai tanggal detail; migration baru menghapus indeks terkait dan menyediakan rollback dengan rekonstruksi batas min/max.
3. Kolom dokumen klaim: tidak boleh dianggap satu kelompok mati. `supporting_document_id`, `accountability_document_id`, `payment_proof_id`, `payment_proof_object_key`, `attachment_reference`, dan `attachment_object_key` masih dipakai kode aktif atau masih menyimpan nilai. Tabel `hris_claim_expense_attachments` adalah penyimpanan attachment kanonik yang juga aktif.

## Batas audit

Audit ini berfokus pada tabel HRIS, Core Pengaturan/akun, Perusahaan, serta tabel announcement yang terkait dengan sasaran. Pencarian kode dilakukan di source runtime, route, view, dan migration terkait, lalu diperiksa terhadap agregat metadata database. Tabel infrastruktur Laravel, CRM, Document Management, serta semua 103 tabel belum menjalani pencocokan setiap kolom secara exhaustif. Tidak ada nilai kolom/dokumen pribadi yang dicatat pada log ini.

## Verifikasi

- Pemeriksaan read-only terhadap metadata tabel/kolom dan agregat jumlah/non-null pada database development.
- Pencarian referensi kolom pada migration, model, controller/service, route, dan view.
- Pemeriksaan indeks aktual, relasi tanggal orphan, dan jumlah nilai non-null pada field dokumen klaim.
- Migration penghapusan kolom tanggal legacy diterapkan pada database lokal; metadata skema diperiksa kembali setelah penerapan.
- Verifikasi pasca-migration: kedua kolom dan indeks gabungan lama sudah tidak ada; 37 pengajuan dan 33 detail tanggal tetap tersedia pada tabel masing-masing.
- PHP lint untuk model User dan `git diff --check`.
- Tidak menjalankan test suite atau migration.

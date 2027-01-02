# Domain Model Awal

Pengajuan lembur HRIS untuk jenis `external_project` memiliki referensi pekerjaan
opsional yang dapat menunjuk ke Project milik Project Management atau CRM opportunity. Referensi
disimpan sebagai `project`, `opportunity`, atau `none`; nama dan status referensi juga
disimpan sebagai snapshot agar histori pengajuan tetap dapat dibaca ketika data sumber
berubah atau dihapus. Jenis internal tidak menyimpan relasi pekerjaan.

## Entitas inti

### Pemilik data

- `core/`: users, companies, organization units, vendors, external identities, dan settings general. Tabel Project `core_` lama dipertahankan sebagai arsip; runtime Project dimiliki Project Management.
- `app/file-organizer/` Workspace: Core/Identity, Company, CRM, Project Management, dan Document Management dalam satu modular monolith.
- `project-sso/`: adapter OIDC opsional/future federation; bukan bagian dari runtime domain utama Workspace.

- `companies`: satu-satunya master seluruh entitas legal/bisnis; mencakup Group Basilindo, perusahaan internal yang berada di bawah Basilindo, serta client/vendor/partner eksternal. `classification` membedakan `internal` dan `external`, sedangkan `roles` menyimpan peran bisnis (`operating_company`, `client`, `vendor`, `partner`). Tidak ada master vendor terpisah untuk data baru.
- `parent_company_id`: hierarki Group Basilindo dan anak perusahaan.
- `users`: akun aplikasi; email bukan identifier lintas IdP; dimiliki `core`.
- `account_profile_photos`: metadata foto profil Workspace per user (disk private, object key, MIME, ukuran); binary berada di MinIO dan metadata tidak mengubah tabel identitas `core.users`.
- `company_user`: keanggotaan user dan role/scope; satu user dapat memiliki banyak perusahaan/pihak. Hak akses dokumen dibatasi berdasarkan company ID yang terhubung pada user; dimiliki `core`.
- `announcements`: informasi admin dengan audience global atau satu kategori perusahaan/role/modul, prioritas, masa tayang, dan isi rich text tersanitasi. `announcement_targets` menyimpan satu atau beberapa target pada kategori terpilih; kolom target tunggal lama dibackfill dan dipertahankan untuk kompatibilitas. `announcement_user_states` menyimpan status baca/sembunyikan per pengguna.
- `projects`: proyek yang dijalankan oleh anak perusahaan internal; dimiliki Project Management dan disimpan di `pm_projects`. Tabel legacy `core_projects` dipertahankan untuk kompatibilitas/rollback.
- `project_parties`: relasi project dengan perusahaan client/vendor/partner; target tabel `pm_project_parties`. Vendor adalah role perusahaan, bukan master entity terpisah.
- `project_members`: membership user pada project; target tabel `pm_project_members`, dipindahkan bersama Project agar authorization tidak terbelah.
- `document_parties`: pihak yang menerbitkan, menerima, membayar, atau menerima pembayaran dokumen.
- `document_types`: Invoice, PO, Receipt, Contract, Payment Proof, dan tipe custom.
- `documents`: metadata dokumen, owner scope, status lifecycle, tanggal, nomor referensi, nominal, checksum.
- `document_versions`: object key MinIO, size, MIME, checksum, uploader, dan version number.
- `document_relations`: relasi PO-invoice-receipt-payment atau relasi generic yang memiliki relation type.
- `verification_cases`: kasus review dengan status open/in_review/approved/rejected.
- `verification_items`: hasil rule, discrepancy, evidence, dan keputusan reviewer.
- `bundles`: snapshot filter/IDs, status job, object key, expiry, dan requester.
- `core_audit_logs`: actor, action, subject, scope, request ID, IP, device, metadata aman, snapshot perubahan, dan timestamp. Event lama dari `doc_audit_events` dibackfill ke tabel Core melalui migration incremental.
- `crm_accounts`: extension CRM untuk company, status prospect/customer, segment, owner, dan estimated value.
- `crm_contacts`: contact person eksternal milik account; bukan user login workspace.
- `crm_leads`: lead dengan source, status, owner, dan optional account.
- `crm_opportunities`: pipeline opportunity milik account yang dapat menghasilkan project.
- `crm_activities`: call, meeting, email, task, atau note dengan due date dan completion state.
- `tickets`: ticket/task milik project dengan status, priority, assignee, dan due date.
- `organization_units`: hierarchy direktorat/divisi/departemen/tim/unit milik satu
  perusahaan operasional internal; dimiliki Core dan dapat dipakai lintas modul.
- `employees.organization_unit_id`: referensi opsional dari HRIS ke unit organisasi
  Core. Konsistensi company scope divalidasi pada service karena koneksi memiliki
  prefix tabel berbeda.
- `overtime_requests`: header laporan realisasi lembur, pemohon, snapshot unit/jabatan,
  jenis/lokasi, total durasi, dan status workflow Atasan -> HR. Header tidak menyimpan
  tanggal atau jam pelaksanaan; informasi tersebut hanya bersumber dari entri.
- `overtime_request_entries`: rincian tanggal, waktu mulai/selesai, uraian pekerjaan,
  urutan, dan durasi hasil kebijakan pembulatan untuk satu pengajuan lembur.
- `payroll_periods`: periode rekonsiliasi penggajian per perusahaan, status buka/tutup,
  rentang tanggal, serta kebijakan pencatatan lembur terlambat.
- `payroll_overtime_entries`: snapshot rincian lembur approved yang dicatat Finance ke
  satu periode; referensi rincian overtime unik agar tidak tercatat dua kali.
- `payroll_events`: jejak pembuatan periode, pencatatan rincian lembur, penutupan, dan
  pembukaan kembali atau pembatalan pencatatan beserta actor, waktu, alasan, dan metadata ID.

## Aturan data

- Setiap document memiliki company scope dari perusahaan internal yang mengelola data; pihak client/vendor disimpan melalui `document_parties` dan/atau diturunkan dari `project_parties`.
- Reference number harus dinormalisasi untuk pencarian dan tetap menyimpan display value.
- Nominal menggunakan `numeric`, bukan floating point.
- Tanggal dokumen dipisahkan dari `created_at`.
- Duplicate detection minimum memakai company + document type + normalized reference number + checksum, dengan pengecualian yang terdokumentasi.
- Penghapusan memakai soft delete/quarantine; hard delete hanya lewat retention job yang terkontrol.
- Upload dokumen baru langsung berstatus `ready` setelah file, metadata, dan relasi tervalidasi. Status `quarantine` dan `rejected` tetap dibaca untuk kompatibilitas data lama, sedangkan pengarsipan dilakukan dengan soft delete.
- `DocumentType.required_fields` mendefinisikan metadata wajib dan divalidasi pada boundary upload. Reference number dinormalisasi untuk pencarian/matching dan tag disimpan dalam bentuk lowercase unik.
- `SavedSearch` dimiliki user dan dibatasi ke company scope; filter disimpan sebagai JSON agar dapat diperluas tanpa mengubah skema dokumen.
- Semua relation dan verification wajib menyimpan actor serta timestamps.

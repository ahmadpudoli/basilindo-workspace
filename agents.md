# File Organizer — Agent Instructions

## Tujuan proyek

Bangun aplikasi manajemen dokumen perusahaan untuk membantu tim Finance dan admin:

- menyimpan dokumen secara terpusat;
- mencari dokumen dengan banyak kriteria sekaligus;
- menghubungkan dokumen berdasarkan proyek, perusahaan, vendor, periode, dan nomor referensi;
- melakukan verifikasi dan validasi dokumen;
- mengunduh kumpulan dokumen sebagai bundel ZIP;
- menyediakan audit trail dan kontrol akses yang dapat dipertanggungjawabkan.

Implementasi runtime aplikasi berada di `workspace/`. Basilindo Workspace adalah satu aplikasi Laravel modular monolith berbasis Blade + Bootstrap dengan Livewire selektif yang memuat Core, Company, CRM, Project Management, dan Document Management. Dokumentasi, keputusan arsitektur, log pekerjaan, dan checklist berada di `docs/`. `app/file-organizer/`, `app/project-management/`, dan `app/project-sso/` adalah sumber legacy selama migrasi dan tidak boleh dijalankan sebagai runtime.

## Kontrak teknologi

- PHP 8.2+ dan Laravel 12.
- Laravel Blade + Bootstrap sebagai UI dasar.
- Livewire hanya untuk komponen yang membutuhkan interaksi dinamis.
- PostgreSQL sebagai database utama.
- Redis sebagai cache, queue, lock, dan rate limiting jika sesuai kebutuhan.
- MinIO sebagai object storage S3-compatible untuk file dokumen dan hasil bundling sementara.
- Docker Compose untuk lingkungan pengembangan lokal.
- Spatie Laravel Permission atau mekanisme permission setara untuk role dan permission.
- Gunakan pola, kualitas UI, warna, dan pengalaman pengguna dari `project-management`, tetapi buat domain model dan navigasi khusus untuk document management.
- Gunakan `pos-laravel-admin/` sebagai template/acuan UI/UX sesuai `docs/ui-reference-pos-laravel-admin.md`. Adaptasikan layout, warna, tabel, pagination, modal, dan interaksi ke kebutuhan Basilindo; jangan menyalin domain POS, route, migration, payment flow, kredensial, atau konfigurasi. Blade + Bootstrap menjadi fondasi dan Livewire digunakan secara selektif.

## Aturan kerja agen

1. Baca `docs/README.md`, dokumen arsitektur yang relevan, dan checklist sebelum mengubah kode.
2. Baca kode di `app/project-management/` hanya sebagai referensi. Jangan menyalin konfigurasi secara membabi buta, terutama kredensial, migration domain, dan data proyek.
3. Sebelum implementasi fitur, tulis atau perbarui requirement dan acceptance criteria di `docs/`.
4. Setiap pekerjaan harus memperbarui checklist fitur dan menambahkan entri pada `docs/logs/`.
5. Jangan menyimpan file dokumen di local public disk. Semua file bisnis harus melalui MinIO/private S3 disk.
6. Jangan menaruh isi file sensitif di log. Log hanya boleh memuat ID, tipe aktivitas, status, dan metadata non-rahasia.
7. Semua query yang menampilkan atau mengunduh dokumen wajib melewati authorization policy dan scope organisasi/perusahaan.
8. Jangan menghapus dokumen secara permanen tanpa kebijakan retensi, permission khusus, audit event, dan mekanisme soft delete/quarantine.
9. Validasi input di boundary, gunakan Form Request/Laravel validation, service class untuk proses domain, dan job untuk pekerjaan berat.
10. Hindari query N+1, akses object storage yang tidak perlu, dan pemuatan file penuh ke memory untuk proses bundling.
11. Tambahkan test untuk rule bisnis, authorization, upload, pencarian, matching, download bundle, dan failure path.
12. Jangan menambahkan library baru sebelum memeriksa apakah Laravel atau package yang sudah tersedia dapat menyelesaikan kebutuhan.
13. Gunakan Bahasa Indonesia untuk label antarmuka bisnis, tetapi gunakan nama class, table, enum, dan kode internal dalam Bahasa Inggris yang konsisten.
14. Setiap halaman daftar berbasis tabel wajib menyediakan filter yang relevan, pagination dengan pilihan 10/25/50/100 (default 10), dan sorting server-side pada kolom yang dapat diurutkan. State filter, pagination, dan sorting harus dipertahankan melalui query string; indikator arah sorting harus terlihat pada header kolom.
14a. Setiap tabel baru wajib memakai style global `.workspace-table-card` pada container dan `.workspace-data-table` pada tabel yang didefinisikan di `workspace/resources/css/app.css`; gunakan `.workspace-list-pagination` untuk footer pagination dan `.workspace-table-action-toggle`/`.workspace-table-action-menu` untuk menu aksi per baris. Menu aksi harus tetap terlihat di luar overflow tabel. Atur `--workspace-table-min-width` atau tambahkan modifier khusus hanya untuk kebutuhan kolom/layout, dan jangan menulis ulang style dasar tabel secara inline/per-halaman.
14b. Menu dropdown aksi harus compact dan hanya menampilkan item tindakan; hindari header, deskripsi, atau panel tambahan. Gunakan ikon SVG kontekstual dalam tile kecil beraksen lembut, label satu baris, bayangan dan radius halus, animasi ringan, serta state hover/focus yang jelas melalui style global `.workspace-table-action-menu`. Jangan menulis ulang style dropdown per halaman.
14c. Semua input form (termasuk text, number, date, select, dan textarea) yang menggunakan floating label wajib memakai markup global `.workspace-floating-field` dengan `.form-control`/`.form-select` dan `<label class="form-label">`; jangan memakai Bootstrap `.form-floating` atau membuat ulang style floating label lokal.
14d. Setiap field form baru wajib memiliki validasi client-side yang memberi umpan balik pada field terkait dan validasi server-side Laravel. Atribut HTML seperti `required`, `pattern`, atau `maxlength` hanya pelengkap dan tidak boleh menjadi satu-satunya validasi client maupun server.
14e. Semua halaman daftar berbasis tabel wajib mengikuti kerangka visual yang sama: header halaman dan aksi utama, panel filter global `.workspace-list-filter-form`, lalu kartu tabel `.workspace-table-card` dengan `.workspace-data-table` dan `.workspace-list-pagination`. Gunakan spacing, ukuran tombol, warna status, sorting, empty/loading/error state, serta menu aksi global; jangan membuat komponen tabel atau filter lokal yang menyimpang tanpa requirement khusus.
14f. Filter, sorting, reset, pagination, dan perubahan jumlah baris di semua tabel wajib memperbarui data melalui AJAX tanpa reload penuh. Pencarian/filter baru dikirim ketika pengguna menekan `Terapkan` atau Enter; perubahan field saja tidak boleh mengambil data. `Reset` segera memuat default melalui AJAX dan setelah respons selesai wajib mengembalikan semua kontrol visual ke default, termasuk teks input, tanggal/date picker, select, checkbox, dan label multiselect; mengosongkan query atau tabel saja tidak cukup. Gunakan `data-workspace-ajax-table`, `data-workspace-ajax-filter`, `data-workspace-ajax-table-container`, `data-workspace-ajax-sort`, `data-workspace-ajax-reset`, dan `data-workspace-ajax-error`; controller mengembalikan JSON `{ "html": "..." }` untuk request `partial=1`. Gunakan handler bersama di `workspace/resources/js/app.js`, pertahankan state pada query string dan browser history, dukung tombol back/forward, batalkan request lama saat request baru dimulai, serta tampilkan loading pada kartu tabel sampai request selesai dan tampilkan error jika gagal. Endpoint GET biasa tetap merender halaman penuh sebagai fallback.
14g. Seluruh aksi baris tabel harus memakai `.workspace-table-action-toggle` dan `.workspace-table-action-menu` dengan handler bersama di `workspace/resources/js/app.js`; jangan membuat tombol Edit/Detail terpisah berjajar di setiap row atau menulis ulang handler aksi per halaman. Menu tetap compact, berikon kontekstual, dan tampil di luar overflow tabel.
14h. Setiap halaman daftar baru yang menampilkan tabel wajib menyediakan pilihan tampilan **Tabel/Kartu** melalui toolbar global `.workspace-table-view-toggle`. Mode awal Tabel; pilihan disimpan per halaman di `localStorage` dan harus tetap aktif setelah filter, Reset, sorting, pagination, dan pembaruan AJAX. Kartu harus responsif, menampilkan label field yang jelas, mempertahankan status/aksi dan authorization yang sama dengan tabel, serta tidak menghilangkan informasi penting. Gunakan handler bersama `data-workspace-table-view-root`, `data-workspace-table-view`, dan `data-workspace-table-view-storage` di `workspace/resources/js/app.js`; halaman hanya menambahkan markup/data dan modifier CSS spesifik bila perlu.
14i. Sorting dan pagination wajib tetap memakai AJAX meskipun kartu tabel berada di luar elemen form filter; gunakan delegated event handler bersama di `workspace/resources/js/app.js`, jangan mengandalkan bubbling ke form. Pastikan respons parsial mengganti tabel dan pagination, state URL/history tetap diperbarui, loading muncul selama request, dan Reset mengembalikan kontrol ke default eksplisit.
14j. Header halaman fitur baru menggunakan judul, kicker, dan deskripsi teks tanpa gambar atau tile ikon dekoratif di sebelah judul. Tombol aksi ringkas memakai `btn btn-sm`, warna kontekstual, dan treatment global; CTA utama boleh memakai ukuran satu tingkat di atas `sm` melalui `.workspace-primary-action` jika hierarki halaman memerlukannya. Tombol filter `Reset` dan `Terapkan` secara default berupa teks tanpa ikon dan memakai bentuk terpisah/radius global `.workspace-filter-actions--spaced`. Aksi lain menyertakan ikon SVG kontekstual sebelum label. Tombol ikon saja hanya untuk kontrol ringkas yang memiliki `aria-label` jelas. Gunakan hover/focus yang terlihat dan jangan membuat ulang warna, ukuran, bayangan, radius, atau ikon tombol per halaman.
14k. Terapkan class global `.workspace-spring-button` pada tombol aksi biasa di seluruh aplikasi. Jangan menerapkannya pada pemicu menu akun atau kontrol di dalam popup/dropdown mana pun, semua item menu aksi tabel `.workspace-table-action-menu`, pemicu dropdown di topbar, atau tombol header accordion/collapse (`.accordion-button`, termasuk Timeline approval). Area pengecualian memakai treatment popup/header masing-masing. Classifier global wajib menghormati pengecualian ini untuk markup awal dan elemen dinamis/AJAX; fitur baru di area tersebut jangan menambahkan class spring secara manual.
14l. Setiap pemilih dropdown dengan banyak opsi yang menggunakan pencarian wajib memakai pola searchable dropdown global. Pada desktop, opsi terbuka sebagai popover yang menempel pada field; pada viewport mobile, pemilih tampil sebagai dialog terpusat dengan backdrop agar daftar dan pencarian nyaman digunakan. Gunakan `data-workspace-searchable-dialog` untuk mode dialog mobile komponen bersama. Pertahankan nilai pilihan, keyboard/focus, validasi, dan nama input yang dikirim ke server. Jangan membuat implementasi pencarian/dropdown lokal per halaman jika komponen global dapat dipakai.
14l. Setiap pemilih dropdown dengan banyak opsi yang menggunakan pencarian wajib memakai pola searchable dropdown global. Pada desktop, opsi terbuka sebagai popover yang menempel pada field; pada viewport mobile, pemilih tampil sebagai dialog terpusat dengan backdrop agar daftar dan pencarian nyaman digunakan. Gunakan `data-workspace-searchable-dialog` untuk mode dialog mobile komponen bersama. Pertahankan nilai pilihan, keyboard/focus, validasi, dan nama input yang dikirim ke server. Jangan membuat implementasi pencarian/dropdown lokal per halaman jika komponen global dapat dipakai.
15. Bila ada keputusan yang belum pasti, catat asumsi dan alternatifnya di `docs/decisions.md`; jangan menyembunyikan keputusan di dalam kode.
16. Migration database wajib incremental dan mempertahankan data lama. Jangan menggunakan `migrate:fresh`, `DROP TABLE`, penghapusan kolom, atau reset database pada database development/production yang berisi data. Untuk perubahan struktur, gunakan backfill, kompatibilitas sementara, validasi jumlah data, dan rollback yang aman; `migrate:fresh` hanya boleh digunakan pada database testing disposable.
16. Semua daftar server-side yang menyediakan pilihan jumlah baris wajib menggunakan opsi standar `10`, `25`, `50`, dan `100`. Nilai `limit`/`per_page` harus di-whitelist di server; gunakan default `10` kecuali requirement fitur menetapkan default lain secara eksplisit.
17. Setiap panel audit trail baru pada modul apa pun wajib memakai permission granular milik modul tersebut (contoh: `view_document_audit_trail`, `view_crm_audit_trail`), policy subject scope, dan pemeriksaan authorization di controller/service serta Blade. Akses melihat subject tidak otomatis memberikan akses audit trail. Halaman audit global adalah pengecualian dengan akses khusus sesuai kebijakan (saat ini `super_admin`). Permission, role assignment, acceptance criteria, dan test unauthorized/authorized wajib dibuat atau diperbarui bersama fitur.
18. Semua queue/job yang memakai worker wajib dicatat pada `workspace/config/workers.php` (worker group, queue, dan kelas job). Docker Compose dan command worker harus membaca group dari inventaris tersebut. Semua jadwal wajib didaftarkan pada `workspace/routes/console.php`. Perubahan worker/scheduler wajib memperbarui requirement, checklist, dan log pekerjaan.

## Urutan agen dan fase pekerjaan

### Agent 0 — Discovery dan baseline

- Audit isi `workspace/` dan sumber legacy hanya sebagai referensi migrasi.
- Pastikan versi Laravel, Livewire, PHP, dan paket yang dipakai terdokumentasi.
- Buat `.env.example`, Docker Compose, health checks, dan README setup tanpa secret.
- Output: baseline yang dapat dijalankan, dokumentasi setup, dan log.

### Agent 1 — Domain model dan database

- Definisikan organisasi/perusahaan, user, project, vendor, document type, document, document relation, verification, bundle, dan audit event.
- Gunakan UUID/ULID untuk identifier publik dan index PostgreSQL yang sesuai.
- Simpan object key, checksum, MIME, ukuran, versi, dan status file; jangan simpan binary di PostgreSQL.
- Output: migration, model, enum/value object, factory/seeder minimal, dan test integritas.

### Agent 2 — Identity, SSO internal, dan authorization

- Bangun login lokal Laravel pada `workspace/` sebagai satu-satunya authentication runtime.
- Jangan menambahkan SSO, OIDC, Google login, atau login lintas aplikasi tanpa ADR baru dan persetujuan arsitektur.
- Terapkan role, permission, company/project scope, session security, dan audit login.
- Output: policy, role matrix, session security, audit login, dan test authorization.

### Agent 3 — Object storage dan dokumen

- Konfigurasikan private MinIO disk S3-compatible.
- Bangun upload aman, checksum, nama object key acak/terstruktur, download melalui temporary signed URL atau streamed response terotorisasi.
- Tambahkan versioning metadata, soft delete, quarantine, dan retry job bila diperlukan.
- Output: document service, upload UI, detail/preview metadata, dan test storage.

### Agent 4 — Search dan metadata

- Bangun filter berdasarkan project, company, vendor, document type, date range, year, amount, status, tags, reference number, dan full-text metadata/OCR bila sudah tersedia.
- Gunakan PostgreSQL search terlebih dahulu; siapkan interface agar search engine khusus dapat ditambahkan tanpa mengubah domain.
- Pastikan semua hasil search sudah terfilter authorization scope.
- Output: halaman pencarian utama, saved filters jika diperlukan, pagination, sorting, dan query tests.

### Agent 5 — Matching, verification, dan validation

- Definisikan rule pencocokan sebagai rule yang dapat dijelaskan, bukan skor AI yang tidak transparan.
- Tahap awal mendukung relasi PO–invoice–receipt/payment, tetapi domain harus dapat diperluas.
- Simpan hasil, rule yang terpenuhi/gagal, reviewer, waktu, komentar, dan evidence.
- Pisahkan `system_match_result` dari keputusan manual reviewer.
- Output: workflow verifikasi, discrepancy list, approval/review action, dan audit events.

### Agent 6 — Bundling dan export

- Sediakan bundling berdasarkan project, vendor, company, periode, status, atau hasil pencarian tersimpan.
- Gunakan queued job, manifest file, batas ukuran/jumlah, expiry, dan status progress.
- Buat ZIP di storage private, berikan download authorization dan automatic cleanup.
- Output: bundle request UI, job, manifest, download, expiry/cleanup, dan test concurrency.

### Agent 7 — Dashboard, reporting, dan UX

- Ikuti gaya visual `app/project-management`: sidebar, cards, tables, filters, status colors, dan responsive layout yang dibangun dengan Bootstrap.
- Prioritaskan dashboard: dokumen masuk, belum lengkap, perlu review, mismatch, dan aktivitas terbaru.
- Sediakan empty state, error state, confirmation, dan bahasa yang mudah dipahami admin.
- Output: dashboard dan resource/page lengkap untuk MVP.

### Agent 8 — Security, quality, dan release

- Jalankan test suite, lint/format, static checks bila tersedia, dependency audit, dan security review.
- Verifikasi secret hygiene, object access, tenant isolation, rate limits, upload limits, backup/restore, dan retention.
- Buat deployment checklist, observability, health endpoint, dan rollback plan.
- Output: release candidate dan laporan verifikasi di `docs/logs/`.

## Definition of Done

Fitur dianggap selesai apabila:

- acceptance criteria terdokumentasi;
- migration dan rollback aman;
- policy/authorization sudah diuji;
- happy path dan failure path memiliki test;
- tidak ada secret atau binary sensitif di repository;
- status checklist diperbarui;
- log pekerjaan berisi perubahan, verifikasi, dan risiko tersisa;
- UI memiliki loading, empty, validation, dan error state yang layak.

## Perintah verifikasi minimum

Sesuaikan dengan isi `workspace/`, tetapi target akhirnya adalah:

```bash
php artisan test
php artisan migrate:fresh --seed
php artisan optimize:clear
npm run build
```

Untuk pekerjaan yang mengubah storage, queue, auth, atau permission, verifikasi juga dengan stack Docker Compose dan test integrasi yang relevan.

## Dokumentasi wajib

- `docs/README.md` — peta dokumentasi dan cara kerja.
- `docs/architecture.md` — arsitektur, boundary, dan aliran data.
- `docs/domain-model.md` — entitas dan relasi utama.
- `docs/security.md` — threat model dan kontrol keamanan.
- `docs/sso.md` — strategi SSO/OIDC dan migrasi identitas.
- `docs/roadmap.md` — fase delivery.
- `docs/feature-checklist.md` — checklist status fitur.
- `docs/decisions.md` — keputusan arsitektur penting.
- `docs/logs/` — log kronologis pekerjaan agen.

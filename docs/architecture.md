# Arsitektur Sistem

## Prinsip

`workspace` menjadi Basilindo Workspace modular monolith yang memuat Core/Identity, Company, CRM, Project Management, dan Document Management. Domain dipisahkan melalui service, policy, job, event, dan permission, tetapi seluruh modul berjalan dalam satu aplikasi Laravel, satu session, satu database, dan satu deployment pada `http://localhost:8080` untuk development.

Filament tidak digunakan sebagai runtime maupun dependency aplikasi. UI menggunakan pola visual dari template `pos-laravel-admin`, diadaptasi dengan Blade dan Bootstrap sebagai fondasi, dengan Livewire hanya pada komponen yang membutuhkan interaksi dinamis. Template tetap hanya menjadi acuan dan bukan runtime/domain source. HRIS disiapkan sebagai modul bisnis berikutnya tanpa membuat aplikasi, database, atau login baru.

## Komponen

```text
Browser
  -> Nginx/TLS
  -> workspace: Laravel + Blade + Bootstrap + Livewire selektif (mengikuti pedoman UI template)
       -> PostgreSQL terpusat `db_basilindo_workspace` (tabel shared `core_` dan tabel Workspace `ws_`)
       -> Redis       (cache, queue, lock, rate limit)
       -> MinIO/S3    (binary file, preview, bundle ZIP)
```

- **Identity**: Core/Identity mengelola user, password lokal, role, permission, company membership, session, dan audit login. Tidak ada SSO pada runtime.
- **core/**: shared code untuk model general, migration, factory, dan library. Core bukan aplikasi terpisah.
- **Laravel UI**: Blade + Bootstrap untuk layout, navigation, halaman, form, dan tabel dasar. Livewire hanya menjadi adapter presentasi untuk pencarian dinamis, wizard, review interaktif, dan status progress. Controller/Form Request/Policy serta service domain tetap berada di Laravel.
- **PostgreSQL**: source of truth terpusat untuk metadata dan status bisnis. Binary tidak disimpan di database. Tabel platform bersama memakai prefix `core_`, domain Project Management memakai prefix `pm_`, dan tabel Workspace memakai prefix `ws_`.
- **Redis**: cache hasil yang aman, queue backend, distributed lock, dan throttling. Redis bukan source of truth.
- **MinIO**: bucket private dengan object key acak yang tidak berasal langsung dari nama file pengguna dan menyertakan ekstensi berdasarkan tipe file tervalidasi.
- **Queue worker**: OCR, checksum, preview, matching berat, dan bundling berjalan asynchronous.
- **Worker registry**: `workspace/config/workers.php` adalah inventaris pusat worker group, queue, dan job. Scheduler tetap terdaftar di `workspace/routes/console.php`. Job domain tetap berada di modul pemiliknya.
- **Email notifications**: Core Notifications menyiapkan outbox email dari notifikasi aplikasi. Worker `email` hanya mengirim outbox; log status khusus berada di `core_email_notification_logs`.
- **Announcements**: Core menyimpan pengumuman, beberapa target dalam satu kategori melalui `announcement_targets`, dan status baca per user. Isi rich text Summernote disanitasi oleh server; admin mengelola pengumuman dari Pengaturan.
- **Web Push notifications**: listener notifikasi Core mengantrekan Web Push setelah record notifikasi tersimpan; worker `notifications` mengirim ke subscription perangkat. Service worker menampilkan notification center sistem, sedangkan badge unread di halaman diperbarui melalui endpoint privat saat halaman aktif.
- **Application payload encryption**: service bersama `Core\Application\Services\PayloadCipher` memakai key global dari `config/encryption.php`; IV acak disimpan bersama ciphertext. Transport SMTP tetap di `config/mail.php`, sedangkan pemetaan template email berada di `config/notifications.php`.

## Boundary modul

### Shared core

- `Core\\Models\\User`: identitas aplikasi dan relasi membership general.
- `Core\\Models\\Company`: master seluruh entitas perusahaan, baik Group/anak perusahaan internal maupun client/vendor eksternal.
- `Core\\Models\\Setting` dan `Roles`: fungsi general aplikasi.
- Project, project parties, dan project membership dimiliki `ProjectManagement` dan runtime memakai tabel `pm_`. Tabel `core_` lama dipertahankan sebagai arsip kompatibilitas sampai periode rollback/observasi berakhir.
- Seluruh file migration aktif berada di `core/database/migrations`, dikelompokkan menjadi `shared/`, `file-organizer/`, dan `project-management/`.
- Ownership logic tetap mengikuti domain, tetapi `core` menjadi satu-satunya source of truth untuk schema database.
- Migration `shared/` dan migration Workspace dijalankan oleh `workspace` sebagai owner tunggal database.

Ownership perubahan data harus mengikuti pemilik domain. Aplikasi lain menyimpan reference ID dan memakai service/API/event ketika boundary dipisahkan; tidak boleh membuat salinan model yang sama dengan aturan bisnis berbeda.

- `Identity`: user, external identity, company membership, roles, permissions.
- `Catalog`: group/anak perusahaan, client/vendor sebagai role perusahaan, document type, tags.
- `ProjectManagement`: project, project parties, project membership, ticket, status, priority, dan notes.
- `Documents`: upload, versions, metadata, object storage, lifecycle.
- `Search`: filter, sorting, full-text metadata, saved searches.
- `Verification`: relations, matching rules, review decisions, discrepancies.
- `Bundles`: selection snapshot, ZIP generation, expiry, download log.
- `Audit`: append-oriented activity and security events.

Gunakan `core/src` untuk shared general code dan `app/Modules` untuk boundary modul aplikasi. Setiap modul memiliki `Domain`, `Application`, `Http`, `Livewire`, `Resources`, dan `Views` sesuai kebutuhan. Jangan menaruh aturan bisnis di Blade, Livewire component, atau controller.

### Boundary kode modul

```text
workspace/app/Modules/
├── Core/                 # login, user, role, permission, session, audit security
├── Company/              # master company, membership, company scope
├── CRM/                  # account, contact, lead, opportunity, activity
├── ProjectManagement/    # project, member, ticket, notes, timeline
├── DocumentManagement/   # document, storage, search, verification, bundle
└── HRIS/                 # future: employee, organization, attendance, payroll
```

Core adalah platform bersama, sedangkan Company, CRM, ProjectManagement, dan DocumentManagement adalah empat modul bisnis aktif. HRIS akan mengikuti kontrak yang sama. Model shared di `core/src` menjadi source of truth untuk User dan Company. Project dimiliki ProjectManagement; modul lain memakai kontrak publiknya dan tidak membuat salinan Project.

Aturan boundary:

- Modul boleh memakai kontrak/service publik modul lain, bukan mengakses implementasi internalnya.
- Cross-module write wajib melalui application service/orchestrator dan transaction bila atomik.
- Cross-module event/job harus idempotent dan tidak membawa data sensitif.
- Route, controller, request, policy, Livewire component, dan view diberi namespace/module ownership yang jelas.
- Modul baru tidak boleh menambah guard, login, database, atau deployment sendiri.

## Aliran upload

1. User membuka form upload dan melewati policy.
2. Server memvalidasi MIME allowlist, ukuran, extension, dan batas jumlah.
3. File masuk ke quarantine/private object key dan checksum dihitung.
4. Metadata disimpan dalam transaksi PostgreSQL.
5. Job asynchronous melakukan scan/preview/OCR sesuai konfigurasi.
6. Dokumen menjadi `ready` setelah upload dan validasi berhasil; arsip menggunakan soft delete dan setiap perubahan tercatat di audit.

## Aliran pencarian

Search selalu membangun authorization scope lebih dahulu, kemudian filter metadata. Hasil harus paginated, memiliki index yang tepat, dan tidak mengungkap URL object permanen. Full-text isi dokumen adalah fase tambahan; metadata terstruktur tetap wajib.

## Aliran bundling

1. User memilih filter atau dokumen dan mengajukan bundle.
2. Aplikasi menyimpan snapshot kriteria dan daftar ID yang diizinkan.
3. Queue job membaca object secara streaming, membuat ZIP di bucket private, dan menulis manifest.
4. UI menampilkan progress/status.
5. User yang memiliki permission mengunduh melalui URL singkat/temporary signed URL.
6. Job cleanup menghapus bundle yang expired dan mencatat event.

## Deployment dan operasional

Development memakai Docker Compose: satu Workspace app, nginx, PostgreSQL, Redis, dan MinIO. Production wajib memisahkan secret, memakai TLS, backup PostgreSQL, lifecycle/backup MinIO, monitoring queue, log aggregation, dan health checks. Jangan menggunakan default credential atau exposed MinIO console tanpa kontrol jaringan.

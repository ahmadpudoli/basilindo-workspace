# Penyelarasan visual Project Management dengan HRIS

## Catatan lanjutan

- Menetapkan standar reusable header, KPI, filter, dan tombol halaman daftar di `docs/ui-global-list-page-standard.md`.
- Daftar Project menerapkan pola halaman HRIS Cuti & Sakit melalui class global dan panel KPI sumber data.
- Menambah class `.workspace-list-kpi-panel` dan `.workspace-list-kpi-item` pada stylesheet global; header menggunakan `.workspace-page-header-with-action` dan CTA `.workspace-primary-action--header`.
- Daftar Project menampilkan total project, project Odoo, dan data lokal; KPI memakai model query yang sama dengan daftar.
- Grid filter Project mengikuti urutan HRIS Cuti & Sakit; Reset/Terapkan kini berada tepat setelah kontrol Baris pada baris yang sama.
- Tombol filter memakai `.workspace-filter-actions` untuk susunan dasar dan modifier khusus yang ditetapkan dari contoh visual pengguna.
- Sesuai contoh HRIS yang dikirim, Reset memakai latar putih dan border abu-abu, sementara Terapkan tetap biru; tombol tersambung dengan radius hanya di sudut luar.
- Verifikasi render lewat Playwright MCP: Reset 80 × 44 px dengan latar putih/border abu-abu, Terapkan 108 × 44 px berwarna biru, tersambung dengan radius hanya di sudut luar; keduanya bertipografi 12.16 px dengan bobot 650.
- CTA Tambah pada header diberi `white-space: nowrap` dan `flex-wrap: nowrap` agar label tidak terpecah di Firefox.
- Error GET `/workspace/project-management/projects/create` terjadi karena route show Project menerima `{id}` tanpa constraint dan menangkap string `create`; route detail dibatasi ke numeric ID dan route create diprioritaskan.
- Verifikasi route melalui Playwright MCP dengan sesi development: `/workspace/project-management/projects/create` merender halaman “Tambah Project”; tidak lagi query `core_projects.id = 'create'`.
- Menambahkan requirement untuk menyamakan panel, heading section, field spacing, footer, dan tombol pada form CRUD Project Management dengan form HRIS melalui class global reusable.
- Form Project sekarang memakai panel global ber-header gradient halus, heading section, field spacing responsif, serta footer tombol Batal/Simpan seperti pola form HRIS. Render MCP menunjukkan card ber-radius 16 px, shadow lembut, dan tombol aksi 38 px.
- Requirement diperluas: form Project dibuat compact, tombol Batal/Simpan diberi ikon, dan nomor project otomatis disimpan serta ditampilkan untuk identifikasi.

## Perubahan

- Menambahkan acceptance criteria agar header Project Management tanpa gambar/ikon dan gaya panel, KPI, tombol, serta pewarnaan sejalan dengan HRIS.
- Menyelaraskan dashboard Project Management dengan pola hero, KPI, dan panel daftar HRIS.

## Verifikasi

- `php -l` lulus untuk `ProjectManagementController.php`.
- `php artisan view:cache` tidak dapat selesai karena environment menolak pembuatan file temporary saat Blade mengganti file cache (`tempnam()` fallback ke system temp).
- Vite memuat konfigurasi dengan `--configLoader runner`, tetapi build tidak dapat membersihkan file lama pada `public/build` karena EPERM.
- Test otomatis tidak dijalankan.
- Pada tahap penyelarasan dashboard sebelumnya, `php artisan view:cache`, `php artisan view:clear`, dan Build Vite lulus; Vite memberi peringatan ukuran chunk PDF di atas 500 kB.
- Inspeksi source memastikan header Project Management tidak memuat gambar atau ikon.
- Pseudo-element global yang sebelumnya menyisipkan tile ikon pada header form/daftar PM dinonaktifkan untuk semua `.pm-page-heading`, termasuk form Project, Tugas, Catatan, Komentar, Status, Prioritas, daftar CRUD, dan detail Project.
- Perataan header form diatur vertikal mulai dari garis kiri container; header daftar/detail tidak menyisakan padding ikon dan aksi tetap rata kanan.
- Browser lokal mengarahkan ke login sehingga tampilan dengan data dan sesi pengguna belum dapat diperiksa.

## Risiko tersisa

- Review visual interaktif memerlukan sesi development yang sudah login.

# CRUD Project Management mengikuti standar global

## Perubahan

- Mencatat requirement dan acceptance criteria penyelarasan seluruh CRUD Project Management dengan standar global serta referensi HRIS.
- Implementasi mencakup daftar/filter/sort/pagination AJAX, mode Tabel/Kartu, menu aksi, form, dan validasi untuk Project, Tugas, Catatan, Komentar Tugas, Status, dan Prioritas.
- Status dan Prioritas tetap menjadi resource terpisah di balik menu induk yang sama. Epic tetap ditangguhkan dan route-nya tetap nonaktif.
- Tombol Reset/Terapkan pada daftar Project memakai `btn-sm` terpisah, rounded, tanpa ikon; CTA Tambah memakai ukuran satu tingkat di atas `sm` dengan ikon tambah.
- Daftar Project menampilkan badge sumber Odoo/Lokal, ID eksternal Odoo, waktu sinkronisasi, perusahaan, dan filter sumber; detailnya ikut tersedia pada mode Kartu.
- Perusahaan pemilik Project dikunci setelah pembuatan pada UI dan perubahan `company_id` diabaikan oleh controller saat edit.

## Verifikasi

- `php -l` lulus untuk controller, dua Form Request, dan `routes/web.php`.
- `node --check resources/js/app.js` lulus.
- `php artisan route:list --path=workspace/project-management --except-vendor` menampilkan route CRUD yang diharapkan; route resource `notifications` tidak dibuka.
- `php artisan view:cache` dan `php artisan view:clear` lulus.
- `npm.cmd run build` lulus setelah pembaruan tombol dan informasi integrasi Project; Vite memberi peringatan ukuran chunk PDF yang melampaui 500 kB.
- `git diff --check` lulus setelah merapikan akhir file checklist.
- Test otomatis tidak dijalankan.

## Risiko tersisa

- Tampilan akhir belum diverifikasi melalui browser dengan sesi pengguna aktif.

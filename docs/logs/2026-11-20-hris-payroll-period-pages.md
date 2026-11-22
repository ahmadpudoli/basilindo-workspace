# Pemisahan daftar dan detail periode penggajian HRIS — 2026-11-20

## Perubahan

- Halaman utama Penggajian kini hanya menampilkan daftar periode dengan filter, pagination, dan aksi Detail/Edit.
- Detail periode menggunakan URL tersendiri dan tetap menampilkan ringkasan serta tabel lembur siap dicatat dan sudah dicatat.
- Form tambah periode dipindahkan ke dialog. Submit menggunakan AJAX, validasi client-side dan server-side; saat berhasil pengguna diarahkan ke detail periode.
- Edit periode menggunakan dialog dan endpoint terotorisasi; tanggal/kebijakan tidak dapat diubah sesudah lembur dicatat, perusahaan tetap terkunci, dan periode yang tumpang tindih ditolak.
- Menyelaraskan halaman daftar dengan pola header/filter/table global; aksi per baris digabungkan ke dropdown aksi berikon yang diposisikan di luar overflow tabel.
- Filter, sorting, reset, pagination, dan jumlah baris memuat HTML tabel via AJAX; query string/history dipertahankan, request lama dibatalkan, dan tersedia loading/error state.
- Menambahkan kontrak AJAX tabel dan handler menu aksi bersama ke `AGENTS.md`, requirement pagination, dan checklist agar menjadi standar untuk tabel berikutnya.

## Verifikasi

- PHP lint untuk controller dan service berhasil.
- `php artisan view:cache` berhasil.
- `php artisan route:list --name=workspace.hris.payroll` menampilkan tujuh route daftar, detail, create, update, catat, tutup, dan buka kembali.
- `git diff --check` lolos; hanya ada peringatan line ending pada beberapa berkas lama.
- Test suite dan pemeriksaan browser tidak dijalankan.
- Perbaikan lanjutan: hapus `@endif` berlebih yang menyebabkan ParseError pada halaman daftar; `view:clear` lalu `view:cache` berhasil setelah perbaikan.
- Verifikasi perubahan keseragaman/AJAX: `node --check resources/js/app.js`, `php artisan view:clear`, `php artisan view:cache`, lint controller, `route:list`, dan `git diff --check` berhasil. Build Vite mentransformasi 119 modul tetapi tidak dapat mengganti `public/build/assets/app-Bb6Ku8yu.js` karena Windows mengembalikan `EPERM` saat menghapus file yang sedang dipakai; tidak dilakukan penghapusan paksa.
- Verifikasi ulang setelah penyeragaman: `node --check`, lint controller, `view:clear`, `view:cache`, `route:list`, dan `git diff --check` kembali berhasil. Browser QA belum dijalankan; `public/hot` menunjuk ke Vite dev server sehingga perubahan JavaScript dilayani oleh server pengembangan yang aktif.
- Sesudah memindahkan handler dropdown aksi karyawan ke handler global dan menambahkan perlindungan race condition AJAX, `node --check`, lint controller, `view:cache`, dan `git diff --check` berhasil kembali.

## Catatan

- Aksi edit hanya mengganti nama, rentang, dan kebijakan dalam batas validasi; penggantian perusahaan tidak didukung agar scope dan integritas catatan tetap konsisten.

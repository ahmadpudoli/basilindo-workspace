# Standar global header, KPI, filter, dan tombol halaman daftar

## Keputusan

Halaman daftar Workspace memakai pola visual yang konsisten dengan HRIS Cuti & Sakit. Implementasi menggunakan class reusable di `workspace/resources/css/app.css`; halaman hanya menyediakan markup dan modifier seperlunya.

## Class global

- `.workspace-page-header-with-action` menyusun judul/deskripsi di kiri dan aksi utama di kanan.
- `.workspace-page-header-copy` membungkus kicker, judul, dan deskripsi.
- `.workspace-list-kpi-panel` menampilkan ringkasan KPI dalam panel horizontal responsif dengan aksen lembut.
- `.workspace-list-kpi-item` mengatur satu nilai KPI, label, dan konteks singkat.
- `.workspace-list-filter-form` menjadi kartu filter; `.workspace-filter-actions` memakai ukuran, radius, warna, dan jarak tombol yang sama dengan filter HRIS Cuti & Sakit.
- `.workspace-projects-filter` menyusun filter Project responsif dengan pasangan Reset/Terapkan tepat setelah pilihan Baris, mengikuti komposisi HRIS.
- `.workspace-filter-actions--end` meletakkan aksi filter pada baris penuh dan meratakannya ke sisi kanan.
- `.workspace-filter-actions--outline-reset` menampilkan Reset putih ber-border abu-abu dan Terapkan biru sebagai pasangan menyatu tanpa jarak, mengikuti contoh HRIS.
- `.workspace-primary-action` menjadi CTA utama beraksen gradien; modifier `--compact` hanya dipakai bila ruang header menuntutnya.
- `.workspace-primary-action--header` menjaga label CTA satu baris lintas browser dan mempertahankan ukuran header.
- `.workspace-resource-form`, `.workspace-resource-form-heading`, `.workspace-resource-form-body`, dan `.workspace-submit-actions` membentuk panel form HRIS yang konsisten dengan judul section dan footer aksi.
- `.workspace-resource-form--compact` mengurangi padding tanpa menghilangkan panel, section heading, atau footer aksi.

## Aturan pemakaian

1. Header tidak memakai gambar atau ikon dekoratif di samping judul. Aksi utama boleh memakai ikon kontekstual sesuai standar tombol global.
2. Urutan halaman daftar adalah header, KPI bila berguna bagi tugas pengguna, filter, lalu tabel/kartu.
3. KPI menunjukkan label, angka, dan konteks yang dapat dipahami; KPI yang dapat difilter memakai link/button semantik dan akses keyboard.
4. Tombol Reset dan Terapkan tidak memakai ikon. Gunakan `.workspace-filter-actions--outline-reset` untuk Reset putih ber-border abu-abu dan Terapkan biru; modifier menjaga ukuran, warna, fokus, radius sisi luar, dan state hover tetap seragam.
5. Data KPI harus tunduk pada scope/authorization dan konteks filter yang dijelaskan pada halaman.
6. Gunakan class global, bukan CSS inline atau aturan halaman lokal untuk membuat ulang panel, tombol, dan header.

## Acuan

Komposisi HRIS Cuti & Sakit pada `/workspace/hris/leave-requests` menjadi contoh header, panel KPI, filter, dan CTA.

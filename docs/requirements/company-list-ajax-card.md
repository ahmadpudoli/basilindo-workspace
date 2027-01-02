# Requirement daftar Perusahaan

## Tujuan

Pengguna yang berwenang mengelola master perusahaan dengan daftar yang responsif dan tetap menjaga batas visibilitas perusahaan.

## Acceptance criteria

- Pencarian, filter jenis, klasifikasi, peran, status, Reset, jumlah baris, sorting, dan pagination memperbarui hasil melalui AJAX tanpa reload penuh.
- Filter hanya dikirim saat Terapkan atau Enter; Reset memuat default melalui AJAX dan mengatur ulang seluruh kontrol termasuk multiselect.
- Request `partial=1` mengembalikan JSON `{ "html": "..." }`; GET biasa tetap merender halaman penuh.
- Loading tampil di kartu tabel, error ditampilkan, request lama dibatalkan, dan query string/browser history memulihkan keadaan daftar.
- Jumlah baris memakai pilihan 10/25/50/100 dan divalidasi server-side.
- Sorting server-side memakai whitelist dan arah sort ditunjukkan pada header.
- Aksi baris memakai popup menu global, mempertahankan kebijakan perusahaan terintegrasi, serta authorization show/edit/archive yang berlaku.
- Mode Tabel/Kartu tersimpan per halaman. Kartu responsif dan tetap menampilkan logo, nama, kode, jenis, klasifikasi, status, dan aksi.
- Daftar tetap memakai `Company::visibleTo` dan `viewAny` authorization.
- Pada layar mobile, panel filter dapat ditutup dan dibuka; aturan state tertutup tetap berlaku pada form filter dengan layout flex/grid khusus.
- Aksi tambah perusahaan menggunakan tombol utama ringkas dengan ikon kontekstual dan label visual “Tambah”.
- Pada perangkat mobile, wrapper daftar dan kartu tabel mengikuti lebar viewport. Lebar minimum tabel hanya berlaku di dalam area scroll horizontal, sehingga tidak mengubah skala atau lebar seluruh halaman.
- Pada viewport desktop (mulai 769 px), seluruh kontrol panel filter Perusahaan mengikuti alur horizontal dengan lebar nyaman dan tombol Reset/Terapkan berada setelah field; jika ruang tidak cukup, kontrol membungkus alami ke baris berikutnya tanpa dipadatkan. Field Jenis minimal 130 px dan Klasifikasi minimal 165 px agar pilihan terbaca. Susunan mobile tetap vertikal.

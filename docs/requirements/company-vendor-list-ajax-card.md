# Requirement daftar Vendor

## Tujuan

Pengguna yang berwenang menemukan dan mengelola vendor yang terhubung dengan perusahaan operasional dalam scope aksesnya.

## Acceptance criteria

- Pencarian, filter perusahaan, status, Reset, jumlah baris, sorting, dan pagination memperbarui hasil lewat AJAX tanpa reload penuh.
- Pencarian/filter dikirim saat Terapkan atau Enter; jumlah baris dan pagination memperbarui data lewat AJAX.
- Reset memuat default melalui AJAX dan mengatur ulang semua kontrol, termasuk multiselect perusahaan.
- Request `partial=1` mengembalikan JSON `{ "html": "..." }`; GET biasa tetap merender halaman penuh.
- Loading tampil pada kartu daftar; error ditampilkan, request lama dibatalkan, dan query string/browser history mempertahankan state.
- Pilihan baris 10/25/50/100 divalidasi server-side. Sorting server-side memakai whitelist dan indikator arah terlihat.
- Aksi Edit/Arsip berada dalam popup menu global dan hanya tersedia sesuai permission/policy.
- Mode Tabel/Kartu responsif tersimpan per halaman dan kartu memberi label pada nama, kode, master vendor, perusahaan operasional, Tax ID, status, dan aksi.
- `viewAny`, scope perusahaan vendor, serta policy show/update/delete tetap berlaku.
- Tombol aksi tambah tetap berada di sisi kanan header pada layar mobile seperti daftar Perusahaan, memakai ikon kontekstual, style utama compact, dan label “Tambah”.
- Pada perangkat mobile, wrapper daftar dan kartu tabel mengikuti lebar viewport. Lebar minimum tabel hanya berlaku di dalam area scroll horizontal, sehingga tidak mengubah skala atau lebar seluruh halaman.
- Pada viewport desktop, filter Vendor mengikuti alur horizontal dengan lebar minimum yang nyaman untuk pencarian, perusahaan, status, jumlah baris, dan aksi; bila ruang tidak cukup, field membungkus alami tanpa menyusut hingga label terpotong. Layout mobile tetap responsif.

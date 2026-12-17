# Requirement daftar Antrean Email Core

## Tujuan

Admin memantau riwayat pengiriman email notifikasi dan melakukan retry email gagal sesuai permission, dengan navigasi daftar yang cepat tanpa memuat ulang halaman.

## Acceptance criteria

- Pencarian penerima/subjek/template, status, rentang tanggal, Reset, sorting, jumlah baris, dan pagination memperbarui daftar melalui AJAX tanpa reload penuh.
- Pencarian/filter baru dikirim melalui Terapkan atau Enter. Reset segera memuat default melalui AJAX dan kontrol kembali ke nilai default.
- Request `partial=1` mengembalikan JSON `{ "html": "..." }`; GET biasa tetap merender halaman penuh.
- Loading muncul pada kartu daftar; request yang lebih lama dibatalkan, error ditampilkan, URL dan browser history mempertahankan filter/sort/pagination.
- Ukuran halaman menggunakan whitelist 10/25/50/100 dan default 10.
- Sorting server-side memakai kolom whitelist dan arah sorting terlihat pada header.
- Aksi baris memakai menu global `.workspace-table-action-toggle`/`.workspace-table-action-menu`; detail tidak menampilkan body email dan retry tetap memerlukan permission `retry_queue_jobs` serta konfirmasi.
- Mode Tabel/Kartu responsif memakai handler global, label field pada kartu, dan preferensi tersimpan per halaman.
- Dalam mode Kartu, separator setiap field membentang selebar kartu; isi subjek tetap boleh membungkus tanpa membatasi lebar sel.
- Status, percobaan, waktu antrean, dan waktu terkirim ditampilkan dalam dua kolom agar kartu lebih ringkas, termasuk pada layar kecil.
- Authorization `view_email_queue`, filter query, perlindungan data email, dan aturan transaksi retry tetap berlaku.

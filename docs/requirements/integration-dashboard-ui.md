# Requirement halaman Integrasi Odoo

## Tujuan

Menyajikan ringkasan projection dan riwayat sinkronisasi Odoo dengan layout yang compact, responsif, serta konsisten dengan standar UI Workspace.

## Kriteria penerimaan

- Header menampilkan konteks Integrasi Odoo dan mempertahankan aksi uji koneksi, sinkronisasi, serta initial sync sesuai permission yang sudah berlaku.
- Kartu projection menggunakan ikon dan ringkasan yang ringkas serta responsif.
- Filter pencarian, jenis sinkronisasi, status, dan jumlah baris menggunakan `.workspace-list-filter-form` dan `.workspace-floating-field`.
- Riwayat memakai `.workspace-table-card`, `.workspace-data-table`, dan `.workspace-list-pagination`; sorting server-side menampilkan arah urut aktif.
- Filter, reset, sorting, pagination, dan jumlah baris bekerja melalui handler AJAX global, menyimpan state di query string, mendukung history browser, loading, error, dan fallback GET penuh.
- Nilai sortir tersembunyi pada filter disinkronkan setelah sorting AJAX agar pencarian/filter selanjutnya mempertahankan urutan yang dipilih.
- Riwayat sinkronisasi menyediakan pilihan Tabel/Kartu tersimpan per halaman; mode kartu memberi label setiap metrik dan tetap menampilkan pesan/status run.
- Aksi Uji koneksi, Sinkronkan sekarang, dan Initial sync tersedia melalui popup menu global sesuai permission masing-masing; konfirmasi Initial sync tetap berlaku.
- Tombol pemicu menu aksi di header mempertahankan label dan ikon chevron pada satu baris dengan modifier global `.workspace-table-action-toggle--label`.
- Jumlah baris dibatasi ke 10/25/50/100 (default 10); kolom sorting dan nilai filter di-whitelist/validasi di server.
- Perubahan tampilan tidak mengubah job, alur sync, authorization, atau data Odoo.

## Implementasi

View terpisah untuk halaman dan partial tabel, filter/sorting tervalidasi di controller, dan reset AJAX generik pada handler tabel bersama. Verifikasi runtime browser masih pending.

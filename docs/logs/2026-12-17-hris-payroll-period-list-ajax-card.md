# Daftar Periode Penggajian HRIS: AJAX dan Tabel/Kartu

## Perubahan

- Filter periode, Reset, jumlah baris, sorting, dan pagination memakai handler AJAX global dengan loading/error serta URL/history.
- Endpoint partial mengembalikan `{html}`; GET normal tetap menjadi fallback.
- Aksi Detail/Cetak/Edit menggunakan popup menu global dan kondisi permission/status yang sudah berlaku.
- Pilihan Tabel/Kartu tersimpan; kartu periode berlabel dan responsif.
- Scope payroll dan alur modal tambah/edit dipertahankan.
- Perbaikan lanjutan: handler tampilan global dipisahkan dari inisialisasi halaman yang panjang agar tetap terpasang meski handler lain gagal lebih dulu. Selector kartu payroll memakai container AJAX aktual, yang tidak selalu membawa `data-table-owner` setelah inisialisasi.

## Verifikasi

- JavaScript syntax check dan `git diff --check` berhasil; hanya ada peringatan konversi line ending pada file lain.
- Browser lokal memverifikasi pilihan Kartu mengatur layout ke `card`, tabel berubah menjadi `display: block`, baris menjadi grid kartu, dan tombol Kartu tetap terpilih.
- Test aplikasi tidak dijalankan.

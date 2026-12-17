# Optimasi Daftar Pengaturan HRIS dan Audit

## Perubahan

- Requirement mencakup daftar Parameter HRIS, tabel Konfigurasi Workflow aktif, Kategori Biaya, dan Audit Trail.
- Seluruh daftar memakai handler AJAX bersama, loading/error global, popup aksi global, serta pilihan Tabel/Kartu persisten.
- GET reguler tetap tersedia sebagai fallback dan permission/scope yang sudah ada tetap digunakan.

## Verifikasi

- PHP lint controller dan pemeriksaan sintaks JavaScript berhasil; `git diff --check` bersih selain peringatan line ending dokumentasi.
- Browser lokal memuat keempat daftar, mode kartu mengubah isi `tbody` menjadi grid, dan pilihan layout tetap aktif sesudah filter AJAX.
- Filter Pengaturan HRIS, Workflow, Kategori Biaya, dan Audit Trail teruji memperbarui hasil tanpa navigasi penuh; Reset/sorting/pagination mengikuti handler global.
- Popup menu Edit/Arsipkan/Pulihkan tersedia sesuai permission pada daftar HRIS; popup Lihat detail membuka modal detail Audit Trail.
- Perbaikan lanjutan kartu Parameter HRIS: setiap field menempati lebar penuh agar garis pemisah membentang utuh; ukuran kolom dan border dikonfirmasi melalui browser.
- Perapihan kartu Parameter HRIS: field Nilai, Berlaku mulai, dan Status disusun dua kolom, lalu kembali satu kolom pada layar ponsel. Browser mengonfirmasi kolom Nilai/Berlaku mulai berdampingan pada desktop dan seluruh field satu kolom pada viewport 390 px.
- Perbaikan lanjutan kartu Konfigurasi Workflow aktif: seluruh field juga menggunakan lebar penuh agar garis pemisah berakhir rata di ujung kartu.
- Audit Trail: kolom Modul/Aksi diperlebar dengan membatasi lebar kolom Aksi, teks panjang membungkus; filter memakai floating field global dan date range picker Bulan Ini. Browser mengonfirmasi rentang awal hingga hari ini, kolom Modul/Aksi tidak overflow, dan preset date range tersedia.
- Test otomatis aplikasi tidak dijalankan.

# Log: AJAX Ringkasan Reimbursement/Cash Advance

## Perubahan

- Mengaktifkan endpoint `partial=1` untuk ringkasan perusahaan, dengan fragment tabel dan KPI yang diperbarui dari filter yang sama.
- Menghubungkan form ringkasan ke handler tabel AJAX bersama, termasuk Reset, pagination, sorting, query string/history, loading, error, serta fallback GET penuh.
- Mengganti grid rapuh berbasis urutan elemen dengan modifier filter global dan class field semantik agar input tidak sempit/terpotong dan tombol tetap berada di panel.
- Mengganti kartu Total nominal dengan nilai di KPI Total pengajuan, serta menampilkan jumlah dan nilai untuk status Dalam proses, Disetujui/Selesai, dan Ditolak. Nominal dikelompokkan per mata uang; warna status mengikuti kuning, hijau, dan merah.
- Memperbarui requirement dan checklist fitur.

## Verifikasi

- `php -l` untuk controller berhasil; halaman Blade berhasil dirender oleh aplikasi.
- `npm run build` berhasil; Vite hanya menampilkan peringatan ukuran chunk PDF yang sudah ada.
- Browser menampilkan empat KPI: total pengajuan beserta nilai, dalam proses, disetujui/selesai, dan ditolak. KPI proses/approved/rejected menampilkan count dan nilai dengan warna kuning/hijau/merah; kartu Total nominal terpisah tidak ada.
- Browser mengirim request `partial=1` saat Terapkan dan Reset, memperbarui URL lewat history tanpa reload penuh, memperbarui KPI dan tabel, lalu menutup loading serta tidak menampilkan error.
- Reset browser mengembalikan keyword kosong, periode default 1–3 Desember 2026, dan jumlah baris 10. Filter desktop memiliki lebar proporsional; panel mobile tetap responsif.
- `git diff --check` berhasil. Dataset ringkasan lokal hanya memiliki 5 pengajuan, jadi halaman kedua pagination tidak tersedia untuk diuji.

## Risiko tersisa

- Interaksi halaman kedua tidak dapat diverifikasi karena hasil lokal berjumlah kurang dari 10; pagination memakai handler global yang sama.

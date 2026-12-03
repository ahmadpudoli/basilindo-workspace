# Ringkasan Cuti & Sakit interaktif via AJAX

## Perubahan

- Form filter Ringkasan Cuti & Sakit menggunakan handler tabel AJAX bersama Workspace.
- Pencarian hanya dijalankan setelah Terapkan; Reset kembali ke default; pagination tetap menjaga state filter pada query string.
- Respons `partial=1` mengembalikan isi kartu tabel dan metrik KPI yang diperbarui dari filter aktif.
- KPI juga menghitung pengajuan berstatus ditolak dan menampilkan angka dengan aksen merah; tata letak diperluas agar empat metrik tetap proporsional.
- Loading ditampilkan pada elemen tabel, error pada panel filter, dan navigasi back/forward tetap ditangani oleh mekanisme tabel bersama.
- Endpoint GET biasa tetap merender halaman penuh sebagai fallback.

## Verifikasi

- `php -l` pada controller dan `php artisan view:cache` berhasil.
- `npm run build -- --configLoader runner --emptyOutDir false` berhasil.
- Browser menerima respons `partial=1` berstatus 200 berisi fragmen tabel dan KPI, pencarian menampilkan empty state tanpa mengganti halaman, Reset mengembalikan tahun aktif/10 baris, pagination berpindah ke halaman 2, dan sorting memperbarui URL serta indikator arah.
- KPI pengajuan ditolak tampil pada load awal; saat filter status Ditolak diterapkan, total dan KPI diperbarui melalui AJAX (data lokal: 5 ditolak).
- KPI disetujui menampilkan jumlah pengajuan berstatus disetujui dengan jumlah harinya sebagai keterangan; warna hijau dipakai untuk disetujui dan merah untuk ditolak. Grid mobile diubah menjadi dua kolom agar empat metrik seimbang.
- Verifikasi mobile (viewport 390px) menunjukkan metrik berada dalam dua baris, dua kolom dengan lebar sama; label disetujui menampilkan jumlah pengajuan dan rincian hari. Warna nilai ditolak merah dan disetujui hijau.
- KPI Masih diproses memakai aksen global `is-pending` dengan nilai kuning amber yang lebih jelas.
- Loading kartu tabel tertutup setelah setiap respons berhasil.
- Test suite tidak dijalankan.

## Risiko tersisa

- KPI mengikuti definisi agregasi halaman yang sudah berlaku: filter jenis/status/approval/tahun, tanpa filter kata kunci.

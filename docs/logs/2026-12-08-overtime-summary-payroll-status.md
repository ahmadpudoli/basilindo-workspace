# Tanggal dan status payroll pada Ringkasan Lembur

## Perubahan

- Menampilkan tanggal pengajuan efektif serta tanggal persetujuan HR/penolakan pada tab Per pengajuan dan rincian expandable Rekap per karyawan.
- Menambahkan kolom Status pencatatan payroll yang menampilkan Belum dicatat, Sebagian dicatat, atau Sudah dicatat untuk pengajuan disetujui.
- Menampilkan periode payroll dan waktu pencatatan terakhir jika rincian sudah dicatat.
- Menghapus kolom Jadwal yang mengulang jumlah rincian pada kolom Realisasi dan menyesuaikan lebar tabel.
- Memuat approval event dan record payroll secara eager serta menghitung status berdasarkan jumlah rincian pengajuan yang dicatat.
- Memperbarui requirement dan checklist.

## Verifikasi

- Pemeriksaan sintaks PHP, `php artisan view:clear`, dan `git diff --check`.
- Test suite dan build tidak dijalankan.

## Risiko tersisa

- Data penolakan historis tanpa approval event tidak menyediakan tanggal penolakan.

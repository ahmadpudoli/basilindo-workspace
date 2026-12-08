# Tanggal pengajuan dan keputusan Cuti & Sakit

## Perubahan

- Menampilkan tanggal pengajuan efektif di bawah nomor pengajuan: tanggal kirim ulang, tanggal pengajuan awal, atau `created_at` sebagai fallback.
- Menampilkan tanggal persetujuan di bawah status Disetujui dan tanggal event penolakan terbaru di bawah status Ditolak.
- Memuat event approval bersama daftar untuk menghindari query per baris dan mengganti label kolom menjadi Tanggal cuti/sakit.
- Memperbarui requirement dan checklist.

## Verifikasi

- Pemeriksaan sintaks PHP, `php artisan view:clear`, dan `git diff --check`.
- Test suite dan build tidak dijalankan.

## Risiko tersisa

- Data historis tanpa event `reject` tidak memiliki tanggal penolakan yang dapat ditampilkan.

# Tanggal pengajuan, keputusan, dan payroll pada daftar lembur

## Perubahan

- Menampilkan tanggal pengajuan efektif di bawah nomor, memakai tanggal kirim ulang terbaru, pengajuan awal, atau `created_at`.
- Menampilkan tanggal persetujuan HR atau tanggal event penolakan terbaru di bawah status.
- Menampilkan tanggal dan waktu pencatatan payroll terakhir ketika sudah ada rincian yang dicatat.
- Memuat event approval bersama daftar dan menggunakan relasi payroll yang telah di-eager-load agar tidak menambah query per baris.
- Memperbarui requirement dan checklist.

## Verifikasi

- Pemeriksaan sintaks PHP, `php artisan view:clear`, dan `git diff --check`.
- Test suite dan build tidak dijalankan.

## Risiko tersisa

- Pengajuan historis tanpa event penolakan tidak memiliki timestamp penolakan untuk ditampilkan.

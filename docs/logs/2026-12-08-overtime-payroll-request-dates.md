# Tanggal pengajuan lembur pada detail payroll

## Perubahan

- Menambahkan timestamp pengajuan awal dan pengiriman ulang untuk lembur melalui migration incremental yang mempertahankan data saat rollback.
- Membackfill tanggal pengajuan awal klaim lembur historis dari `created_at` dan tanggal pengiriman ulang dari approval event `resubmit`.
- Mengisi timestamp saat pengajuan lembur baru/draft dikirim atau dikirim ulang.
- Menampilkan tanggal pengajuan efektif dan tanggal persetujuan HR di bawah nomor pengajuan pada daftar payroll tercatat.
- Menampilkan tanggal yang sama pada daftar lembur disetujui yang belum dicatat.
- Pada daftar eligible, tanggal persetujuan dipertahankan hanya di kolom Disetujui HR agar tidak berulang di kolom Pengajuan.
- Badge jenis hari pada tabel rincian eligible menggunakan gradasi merah untuk hari libur, hijau untuk hari kerja, dan biru untuk akhir pekan.
- Memperbarui requirement dan checklist.

## Verifikasi

- Pemeriksaan sintaks PHP dan `git diff --check`.
- Migration incremental `2026_12_08_000001_add_overtime_submission_timestamps` berhasil diterapkan.
- Test suite dan build tidak dijalankan.

## Risiko tersisa

- Untuk pengajuan historis, tanggal pengajuan pertama dibackfill dari `created_at` karena timestamp kirim awal sebelumnya tidak disimpan.

# Periode dan tanggal efektif pengajuan klaim

## Perubahan

- Mengubah filter periode daftar klaim ke tanggal efektif `COALESCE(revision_submitted_at, submitted_at, created_at)`.
- Mengurutkan klaim secara default berdasarkan tanggal efektif pengajuan terbaru.
- Menampilkan tanggal di bawah nomor klaim dengan label Dikirim ulang, Diajukan, atau Dibuat untuk draft.
- Menerapkan tanggal tampilan dan filter yang sama pada daftar klaim dan ringkasan.
- Memperbarui requirement dan checklist.

## Verifikasi

- Pemeriksaan sintaks PHP dan `git diff --check`.
- Tidak menjalankan test suite atau build.

## Risiko tersisa

- Tanggal efektif draft memakai `created_at` karena draft belum memiliki waktu pengajuan.

# Tanggal persetujuan dan pembayaran pada daftar klaim

## Perubahan

- Menampilkan tanggal tahap persetujuan terakhir di bawah badge Disetujui/Selesai.
- Menampilkan tanggal `paid_at` di bawah badge Dibayar bila pembayaran sudah dicatat.
- Menambahkan aksesori tanggal persetujuan pada model Claim untuk memakai tahap final, Finance, lalu Atasan sebagai fallback.
- Memperbarui requirement dan checklist.

## Verifikasi

- Pemeriksaan sintaks PHP dan `git diff --check`.
- Tidak menjalankan test suite atau build.

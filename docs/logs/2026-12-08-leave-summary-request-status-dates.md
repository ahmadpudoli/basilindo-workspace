# Tanggal pengajuan dan keputusan pada Ringkasan Cuti & Sakit

## Perubahan

- Menampilkan tanggal pengajuan efektif di bawah nomor pengajuan pada tabel Ringkasan Cuti & Sakit.
- Menampilkan tanggal persetujuan HR/atasan atau tanggal penolakan terbaru di bawah badge status.
- Menggunakan kolom tanggal untuk tanggal cuti/sakit agar tidak rancu dengan tanggal pengajuan.
- Memuat event approval bersama data ringkasan untuk menghindari query tambahan per baris.

## Verifikasi

- Validasi sintaks PHP, kompilasi Blade melalui penghapusan cache view, dan `git diff --check`.
- Test otomatis tidak dijalankan.

## Risiko tersisa

- Record penolakan historis yang tidak memiliki event `reject` tidak menampilkan tanggal penolakan.

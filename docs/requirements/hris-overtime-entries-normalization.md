# Normalisasi rincian pengajuan lembur HRIS

## Tujuan

Menghindari perbedaan antara satu tanggal/jam pada header pengajuan dan beberapa realisasi lembur yang disimpan pada tabel rincian.

## Acceptance criteria

- Tanggal kerja, jam mulai, dan jam selesai hanya disimpan pada `overtime_request_entries`.
- `overtime_requests` tetap menyimpan total durasi sebagai agregat dan status workflow, tetapi tidak memiliki kolom `work_date`, `start_time`, atau `end_time`.
- Form, daftar, persetujuan, ringkasan, pengurutan, dan payroll membaca realisasi tanggal/jam dari entri.
- Migrasi mengisi entri untuk pengajuan legacy yang belum memiliki entri sebelum kolom header dihapus.
- Rollback migration memulihkan kolom dan memproyeksikan entri pertama sebagai nilai kompatibilitas.

## Asumsi

Entri pertama saat rollback hanya proyeksi kompatibilitas untuk schema lama. Data multi-rincian tetap tersimpan pada tabel entri.

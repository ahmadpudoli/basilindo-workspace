# Cetak dokumen pengajuan Lembur

Status: implementasi.

## Acceptance criteria

- Pengajuan lembur berstatus `approved` menyediakan aksi **Cetak dokumen** pada Ringkasan Lembur, Pengajuan Lembur, dan halaman detail.
- Aksi dan endpoint memeriksa policy `print` serta status approved. Pemohon/pemilik dapat mencetak pengajuannya; pengguna lain perlu permission `print_hris_overtime` dan scope perusahaan; super admin diizinkan.
- Preview memakai pola dokumen reimbursement: toolbar pilihan ukuran kertas, lembar informasi pengajuan, tabel rincian kerja, dan kartu persetujuan Pemohon/Atasan/HR.
- Total durasi tampil sebagai badge yang menonjol; jenis hari memakai badge hijau untuk Hari Kerja dan merah untuk Hari Libur, termasuk pada hasil cetak.
- Cetak direkam sebagai audit event `hris.overtime.printed` dengan metadata non-rahasia.

## Batasan

Lembar ini merangkum pengajuan dan persetujuan lembur, bukan bukti pencatatan payroll. Pengajuan lembur tidak memiliki lampiran dokumen pada model saat ini.

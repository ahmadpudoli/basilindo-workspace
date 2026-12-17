# Cetak dokumen pengajuan Lembur

Status: implementasi.

## Acceptance criteria

- Pengajuan lembur berstatus `approved` menyediakan aksi **Cetak dokumen** pada Ringkasan Lembur, Pengajuan Lembur, dan halaman detail.
- Aksi dan endpoint memeriksa policy `print` serta status approved. Pemohon/pemilik dapat mencetak pengajuannya; pengguna lain perlu permission `print_hris_overtime` dan scope perusahaan; super admin diizinkan.
- Preview memakai pola dokumen reimbursement: toolbar pilihan ukuran kertas, lembar informasi pengajuan, tabel rincian kerja, dan kartu persetujuan Pemohon/Atasan/HR.
- Total durasi tampil sebagai badge yang menonjol; jenis hari memakai badge hijau untuk Hari Kerja dan merah untuk Hari Libur, termasuk pada hasil cetak.
- Cetak direkam sebagai audit event `hris.overtime.printed` dengan metadata non-rahasia.
- Cetakan juga menampilkan status pencatatan payroll, tanggal pencatatan, nama periode, dan rentang tanggal periode untuk setiap rincian lembur yang sudah dicatat; bila belum ada pencatatan, tampilkan keterangan yang jelas.
- Ringkasan pengajuan dan pencatatan payroll berada dalam satu panel informasi yang compact; tata letak cetak A4 menghemat ruang agar dokumen lebih mudah dimuat dalam satu halaman.
- Kop cetakan menampilkan logo perusahaan tersimpan di samping nama perusahaan melalui endpoint logo privat yang memeriksa Company policy; jika logo belum tersedia, nama perusahaan tetap ditampilkan.

## Batasan

Lembar ini merangkum pengajuan, persetujuan, dan status pencatatan payroll. Pencatatan payroll tetap bukan bukti pembayaran gaji. Pengajuan lembur tidak memiliki lampiran dokumen pada model saat ini.

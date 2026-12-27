# Capture Finance dan Persetujuan pada Panduan Pengguna

Tanggal: 2026-12-27

## Perubahan

- Tutorial Reimbursement langkah 7, 8, dan 9 kini masing-masing memiliki dua
  capture berurutan: navigasi HRIS → Approval Pengajuan, lalu detail keputusan
  Atasan, Finance, atau Approver final. Capture final tidak mengirim keputusan.
- Capture terakhir pada topik Pengaturan HRIS dibatasi satu gambar.
- Langkah 2–5 Penggajian lembur ditangkap ulang memakai akun approval Finance
  pada periode Desember 2026 yang memiliki pengajuan lembur siap dicatat dan
  rincian yang sudah dicatat.
- Langkah 3–4 Daftar Reimbursement memakai akun Jhon Doe serta klaim
  `CLAIM/LMS/2026/XII/0004` yang Disetujui dan Dibayar. Langkah Ajukan hanya
  memuat satu capture.
- Setiap langkah pada Daftar Persetujuan, Detail Persetujuan, dan Persetujuan
  Saya dipetakan ke capture baru akun Atasan. Daftar dan detail berisi data;
  dialog revisi hanya dibuka, diisi untuk contoh, lalu ditutup tanpa pengiriman.
- Topik Ringkasan Reimbursement ditambahkan ke menu Keuangan dengan lima langkah
  capture akun approval Finance.

## Verifikasi

- MCP Playwright memastikan jumlah capture: 2 pada langkah 7–9 Tutorial
  Reimbursement; 1 pada langkah simpan Pengaturan; 1 pada setiap langkah di
  tiga topik Persetujuan; 5 langkah Ringkasan Reimbursement.
- Daftar Persetujuan berisi empat pengajuan pada akun Atasan; Persetujuan Saya
  berisi riwayat reimbursement; Ringkasan Reimbursement berisi enam pengajuan.
- Capture Penggajian menampilkan periode Desember 2026 beserta baris siap dicatat
  dan baris yang sudah dicatat.
- `git diff --check` dijalankan. Test suite tidak dijalankan.

## Dampak data

Tidak ada keputusan approval atau pencatatan pembayaran baru yang dikirim dalam
pekerjaan ini. Capture klaim memakai data yang sudah ada dan berstatus Disetujui
serta Dibayar. Dialog revisi pada Detail Persetujuan tidak disubmit.

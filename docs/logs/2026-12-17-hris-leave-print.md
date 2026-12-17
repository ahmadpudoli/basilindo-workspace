# Cetak dokumen pengajuan Cuti & Sakit

Tanggal: 2026-12-17

## Perubahan

- Menambahkan policy `print` untuk leave request yang sudah disetujui; pemilik dapat mencetak pengajuannya, sementara pengguna lain harus memiliki `print_hris_leave` dan scope perusahaan. Super admin diizinkan.
- Menambahkan endpoint pratinjau/cetak `/workspace/hris/leave-requests/{leaveRequest}/print`, merekam audit event, dan menyusun lembar A4 dengan data pengajuan serta riwayat persetujuan.
- Menyamakan toolbar dengan cetak reimbursement: pemilih ukuran A4/Letter/Legal/A3, tombol cetak menunggu kesiapan preview, serta lampiran PDF dan gambar ditampilkan di halaman lanjutan melalui URL yang mengulang pemeriksaan policy cetak.
- Memperbarui representasi lembar Cuti/Sakit agar mengikuti hierarki visual dokumen reimbursement, dengan panel ringkasan, tabel tanggal cuti/sakit, serta kartu tanda tangan Pemohon, Atasan, dan HR.
- Menambahkan aksi menu cetak pada daftar Pengajuan Saya dan Ringkasan Cuti & Sakit untuk pengajuan disetujui yang diizinkan policy.
- Menambahkan tombol **Cetak dokumen** pada halaman detail pengajuan yang disetujui, dengan pemeriksaan policy yang sama.
- Lampiran PDF/JPEG/PNG ikut ditampilkan dan dicetak jika tersedia; file format lain tidak dimuat inline.

## Verifikasi

- PHP lint untuk controller, policy, dan route: lulus.
- `php artisan view:cache`: lulus.
- `npm.cmd run build`: lulus; Vite memberi peringatan ukuran chunk PDF di atas 500 kB.
- `git diff --check`: lulus.
- Pratinjau halaman dan lampiran memakai renderer PDF.js yang sama dengan cetak reimbursement.
- Pemeriksaan visual browser belum dapat dilakukan karena `http://localhost:8080/workspace/hris/leave-requests` mengembalikan HTTP 503.
- Test suite tidak dijalankan.

## Risiko/batasan

- Belum ada test otomatis khusus cetak Cuti & Sakit. Pemeriksaan visual browser perlu diulang saat aplikasi lokal kembali merespons; pencetakan menggunakan dialog print browser dan bundle PDF.js berukuran lebih dari batas peringatan Vite 500 kB.

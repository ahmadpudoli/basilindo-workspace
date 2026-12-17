# Cetak dokumen pengajuan Lembur HRIS

Tanggal: 2026-12-17

## Perubahan

- Menambahkan policy `print` untuk pengajuan lembur approved. Pemohon/pemilik dapat mencetak miliknya; pengguna lain perlu `print_hris_overtime` dan scope perusahaan; super admin diizinkan.
- Menambahkan route pratinjau `/workspace/hris/overtime/{overtimeRequest}/print`, audit event `hris.overtime.printed`, dan template dokumen mengikuti pola cetak reimbursement.
- Menambahkan menu cetak pada daftar Pengajuan Lembur dan Ringkasan Lembur serta tombol pada halaman detail; aksi hanya tampak untuk pengajuan approved dan lolos policy.
- Dokumen memuat informasi karyawan, tanggal/jam/uraian lembur, jenis hari, durasi, serta kartu persetujuan Pemohon, Atasan, dan HR. Model lembur tidak memiliki lampiran dokumen.
- Menonjolkan total durasi dengan badge indigo dan jenis hari dengan badge hijau (Hari Kerja) atau merah (Hari Libur); warna dipertahankan untuk media cetak.

## Verifikasi

- PHP lint controller, policy, dan route: lulus.
- `php artisan view:cache`: lulus.
- `npm.cmd run build`: lulus; Vite memberi peringatan ukuran chunk PDF di atas 500 kB.
- `git diff --check`: lulus.
- Test suite tidak dijalankan.

## Risiko/batasan

- Belum ada test otomatis khusus cetak lembur. Pemeriksaan visual browser terhambat karena halaman daftar mengalihkan ke login; bundle PDF.js juga berukuran lebih dari batas peringatan Vite 500 kB.

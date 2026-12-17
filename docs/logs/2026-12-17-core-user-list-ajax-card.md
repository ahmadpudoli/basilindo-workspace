# 2026-12-17 — Optimasi daftar Pengguna Core

- Mengubah endpoint daftar agar mengembalikan JSON partial untuk request `partial=1` dan tetap menyediakan GET fallback.
- Menghubungkan pencarian, filter role/status, Reset, limit, sorting, dan pagination ke handler AJAX bersama dengan loading/error state dan query history.
- Mengganti tombol Edit/Arsipkan berjajar menjadi popup menu aksi global dengan authorization dan konfirmasi arsip.
- Menambahkan mode Tabel/Kartu yang tersimpan, kartu responsif dengan label field, serta CSS khusus halaman.
- Memperbarui acceptance criteria, checklist, dan peta dokumentasi.
- Verifikasi: `git diff --check` berhasil. Test dan pemeriksaan browser tidak dijalankan.
- Risiko tersisa: perilaku browser belum diverifikasi pada sesi ini.
- Tata letak Tabel diberi lebar kolom terarah dan wrapping untuk email serta daftar perusahaan agar konten panjang tidak menabrak kolom berikutnya.
- Akun terlindungi dan akun ber-role `super_admin` ditolak oleh User policy untuk edit/arsip; form mengecualikan role tersebut dan endpoint create/update menolak assignment langsung.
- Perbaikan kartu: field Karyawan dan Status dibuat selebar kartu agar garis bawahnya tidak berhenti di tengah; Nama/Email tetap berdampingan.

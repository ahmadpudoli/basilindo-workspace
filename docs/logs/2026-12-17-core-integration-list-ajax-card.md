# 2026-12-17 — Optimasi halaman Integrasi Core

- Menggunakan handler AJAX bersama untuk filter, Reset, limit, sorting, dan pagination; filter, kartu tabel, dan error node berada dalam root yang sama.
- Menjaga loading/error state, query string/history, validasi server-side, dan fallback GET.
- Menggabungkan Uji koneksi, Sinkronkan sekarang, dan Initial sync ke popup aksi global dengan permission masing-masing dan konfirmasi Initial sync.
- Menambahkan tampilan Tabel/Kartu tersimpan dengan label metrik pada kartu riwayat.
- Memperbarui requirement dan checklist.
- Verifikasi: `git diff --check` berhasil. Test dan pemeriksaan browser tidak dijalankan.
- Risiko tersisa: perilaku browser belum diverifikasi pada sesi ini.
- Perbaikan lanjutan: selector mode Kartu kini menargetkan class tabel Integrasi yang benar (`integration-history-table`).

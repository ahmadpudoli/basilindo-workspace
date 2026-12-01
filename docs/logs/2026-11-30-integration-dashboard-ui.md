# 2026-11-30 — Perapihan halaman Integrasi Odoo

## Perubahan

- Mengganti presentasi halaman Integrasi dengan header, kartu ringkasan berikon, spacing compact, dan layout responsif.
- Menggunakan filter floating label standar dan tabel/pagination global Workspace.
- Memindahkan isi tabel ke partial agar filter, sorting, reset, dan pagination dapat dimuat melalui endpoint JSON `partial=1`.
- Menambahkan validasi server-side untuk pencarian, status, jenis sinkronisasi, sorting, arah, halaman, dan opsi jumlah baris.
- Menyesuaikan reset pada handler tabel bersama supaya daftar integrasi tidak menerima state default payroll.
- Mempertahankan permission dan endpoint uji koneksi, incremental sync, serta initial sync.

## Verifikasi

- Review statis pada view, controller, komponen CSS global, dan handler AJAX.
- Uji browser/runtime dan test otomatis belum dijalankan.

## Risiko tersisa

- Perlu pemeriksaan visual di browser desktop/mobile setelah asset CSS/JS dibangun dan aplikasi dijalankan.

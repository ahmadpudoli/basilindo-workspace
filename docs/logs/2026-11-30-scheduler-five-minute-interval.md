# 2026-11-30 — Interval scheduler sinkronisasi Odoo

## Perubahan

- Jadwal `integration:sync-odoo` di `workspace/routes/console.php` berubah dari setiap menit menjadi setiap lima menit.
- Heartbeat scheduler Kesehatan Sistem tetap setiap menit agar pemantauan tetap segar.
- Perintah scheduler tetap hanya dispatch job; pekerjaan sinkronisasi dijalankan oleh queue worker.

## Verifikasi

- Review statis pada definisi schedule dan dokumentasi terkait.
- Test otomatis dan runtime scheduler belum dijalankan.

# Halaman Kesehatan Sistem Core — 2026-11-30

## Perubahan

- Menambahkan halaman Pengaturan untuk diagnostik database, Redis, MinIO, worker group, dan scheduler.
- Uji Redis dan MinIO membuat key/objek kecil sementara, memeriksa isi, lalu menghapusnya; hasil tidak menyertakan key atau detail exception.
- Worker dan scheduler melaporkan heartbeat melalui cache dengan batas kesegaran tiga menit.
- Command service worker Compose dialihkan ke `workspace:queue-work {group}` agar queue dan heartbeat mengikuti inventaris `config/workers.php`; konfigurasi queue Compose sebelumnya tidak cocok dengan registry. Jeda polling tetap satu detik dan batas daur ulang worker tetap satu jam atau 100 job.
- Menambahkan permission `view_system_health` dan `test_system_connections`, route yang dibatasi akses, dan rate limit pada aksi pemeriksaan.
- Mendokumentasikan acceptance criteria dan keterbatasan heartbeat.

## Verifikasi

- Implementasi ditinjau terhadap `workspace/config/workers.php`, route console scheduler, konfigurasi S3 dan pola permission Core.
- Belum menjalankan aplikasi atau pengujian runtime pada environment ini.

## Risiko tersisa

- Status worker/scheduler baru tersedia setelah masing-masing proses berjalan dan menulis heartbeat.
- Bila penghapusan probe MinIO gagal, objek sementara mungkin tertinggal; halaman menandai kondisi cleanup tersebut.

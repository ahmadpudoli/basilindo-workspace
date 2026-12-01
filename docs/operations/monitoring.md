# Monitoring dan observability

## Health checks

- HTTP `/up` untuk proses Laravel.
- HTTP `/health/ready` untuk readiness database, queue/cache, dan object storage.
- `/health/ready` mengembalikan `503` jika komponen kritis gagal; response tidak
  memuat detail exception, credential, connection string, atau data bisnis.
- PostgreSQL dan Redis memakai health check Docker Compose.
- MinIO memakai `mc ready local` pada Compose.
- Pantau queue worker dan `failed_jobs`.
- Halaman Core → Pengaturan → Kesehatan Sistem menguji koneksi Redis dan database, menjalankan siklus tulis/baca/hapus objek probe privat MinIO, serta menampilkan heartbeat segar worker group dan scheduler.

## Sinyal minimum

- HTTP 5xx dan latency `/up`, login SSO, upload, download, dan bundle.
- Queue depth, oldest job, failed jobs, retry count.
- PostgreSQL connection, transaction error, disk usage, dan backup age.
- MinIO error rate, object storage usage, lifecycle cleanup, dan checksum failure.
- Audit event untuk login, permission, upload/download, verification, bundle, dan purge.

Log tidak boleh berisi token, secret, isi dokumen, OCR sensitif, atau nama file
yang bersifat rahasia. Gunakan request ID dan entity ID bila diperlukan.

## Rotasi log container

- Laravel memakai channel `daily` (`LOG_STACK=daily`) pada aplikasi, queue worker,
  dan scheduler. Setiap proses memakai volume `storage` masing-masing, sehingga
  file hariannya tersimpan di `storage/logs/laravel-YYYY-MM-DD.log` pada volume itu.
- Output command sinkronisasi Odoo dari scheduler ditulis ke
  `storage/logs/integration-sync-odoo-scheduler-YYYY-MM-DD.log`.
- Retensi file Laravel diatur dengan `LOG_DAILY_DAYS` (default 30 hari). Log
  output Odoo perlu dibersihkan oleh kebijakan retensi host karena diarahkan
  langsung dari scheduler dan tidak memakai handler Monolog.
- Folder `storage/logs` pada bind mount harus tersedia dan dapat ditulis oleh
  UID `www-data` (33). Setelah mengubah environment, rebuild tidak diperlukan;
  restart service agar konfigurasi environment termuat kembali.
- `docker compose logs` tetap mengikuti rotasi driver Docker dan bukan file log
  harian aplikasi.

Output harian rekonsiliasi Odoo yang lebih lama dari `LOG_DAILY_DAYS` dihapus
otomatis setiap hari pukul 02:30. Pembersih hanya menyentuh file dengan pola
`integration-sync-odoo-scheduler-YYYY-MM-DD.log`.

# Pencatatan output scheduler sinkronisasi Odoo

## Perubahan

- Mengarahkan output command terjadwal `integration:sync-odoo` ke `workspace/storage/logs/integration-sync-odoo-scheduler.log` dengan append, sehingga output tidak dibuang ke `NUL`.
- Memperjelas requirement bahwa log scheduler merekam pemicu/dispatch command, sementara hasil pemrosesan sync berada pada queue job dan riwayat sinkronisasi.

## Verifikasi

- Ditinjau definisi command: command menampilkan pesan setelah job berhasil di-dispatch ke queue `odoo-sync`.
- Peninjauan sintaks dan daftar scheduler belum dijalankan.

## Risiko tersisa

- Log ini tidak merekam hasil kerja queue job; kegagalan atau ringkasan sync harus diperiksa melalui log worker dan riwayat sync.
- File log perlu dapat ditulis oleh user proses PHP/scheduler.

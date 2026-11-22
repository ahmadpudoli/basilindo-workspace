# Perbaikan migration field lembur legacy

## Perubahan

- Migration `2026_11_22_000001_remove_overtime_request_single_entry_fields` sebelumnya mengasumsikan index `overtime_requests_employee_id_work_date_index` selalu tersedia.
- Database HRIS yang digunakan tidak memiliki index dengan nama tersebut, sehingga migration berhenti sebelum menghapus kolom.
- Migration kini membaca daftar index aktual dan menghapus index yang benar-benar memakai `work_date`. Rollback juga hanya membuat index gabungan bila belum ada.
- Ketiga kolom legacy tetap dihapus setelah backfill entry lembur yang belum memiliki rincian.

## Verifikasi

- `php artisan migrate:status --path=../core/database/migrations/file-organizer/2026_11_22_000001_remove_overtime_request_single_entry_fields.php` — status awal `Pending`.
- `php artisan migrate --path=../core/database/migrations/file-organizer/2026_11_22_000001_remove_overtime_request_single_entry_fields.php` — berhasil (`DONE`).

## Risiko tersisa

- Tidak ada pada migration yang dijalankan. Test suite tidak dijalankan.

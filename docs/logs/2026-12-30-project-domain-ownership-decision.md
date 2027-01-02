# Log keputusan ownership domain Project

## Perubahan

- Menetapkan Project, project parties, dan project members sebagai domain milik Project Management dengan target tabel `pm_projects`, `pm_project_parties`, dan `pm_project_members`.
- Menetapkan Core sebagai pemilik adapter integrasi Odoo; adapter akan menulis melalui application service Project Management.
- Membuat requirement dan rencana migrasi bertahap: schema additive, backfill dengan ID asli, pindah consumer, cutover/reconciliation, masa kompatibilitas, dan penghentian tabel lama dalam migration terpisah.
- Memperbarui arsitektur dan domain model agar keputusan target tidak tertukar dengan implementasi legacy yang masih memakai `core_`.

## Verifikasi dan batas

- Melakukan pencarian statis referensi model/tabel. Ditemukan consumer di PM, CRM, Document Management, HRIS, Core Odoo integration, model User/Company, test, dan query `exists:core_projects`.
- Tidak ada migration schema atau perubahan runtime pada tahap keputusan ini.
- Test tidak dijalankan karena belum ada perubahan runtime.

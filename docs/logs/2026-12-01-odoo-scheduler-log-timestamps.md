# 2026-12-01 — Timestamp output scheduler Odoo

## Perubahan

- Output command `integration:sync-odoo` diawali timestamp `[YYYY-MM-DD HH:MM:SS]`.
- Requirement integrasi Odoo diperbarui untuk format log harian dan prefix timestamp.
- Checklist fitur dan log pekerjaan diperbarui.

## Verifikasi

- Pemeriksaan sintaks PHP dan review statis output command.
- Runtime scheduler dan queue tidak dijalankan.

## Risiko tersisa

- Timestamp mengikuti timezone aplikasi yang dikonfigurasi pada `APP_TIMEZONE`.

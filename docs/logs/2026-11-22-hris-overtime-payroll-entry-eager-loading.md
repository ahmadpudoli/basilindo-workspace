# Perbaikan eager loading daftar pengajuan lembur payroll

## Perubahan

- Closure eager loading relasi `entries` di `OvertimePayrollService::eligibleRequests()` menerima objek `HasMany` pada Laravel 12, bukan `Eloquent\Builder`.
- Tipe parameter closure disesuaikan ke `Illuminate\Database\Eloquent\Relations\HasMany`; filter entry yang belum tercatat dan urutan daftar tetap sama.

## Verifikasi

- Meninjau stack trace yang menunjukkan `HasMany` dipassing ke closure.
- Pemeriksaan sintaks PHP dijalankan pada service terkait.

## Risiko tersisa

- Belum menjalankan request browser atau test suite.

# Pencatatan lembur ke penggajian HRIS — 2026-11-20

## Perubahan

- Menambahkan halaman Penggajian di grup Keuangan HRIS, sejajar dengan Manajemen Kehadiran.
- Menambahkan permission `view_hris_payroll` dan `manage_hris_payroll`; role `finance_admin` memperoleh keduanya dan scope tetap mengikuti perusahaan operasional yang dapat diakses.
- Menambahkan pengelolaan periode payroll per perusahaan, validasi rentang tidak tumpang tindih, dan kebijakan lembur terlambat per periode (`carry_forward` atau `reopen`).
- Halaman menarik rincian tanggal kerja dari pengajuan berstatus approved. Finance dapat memilih maksimal 100 rincian per aksi dan mengonfirmasi pencatatan; constraint unik mencegah satu rincian masuk ke lebih dari satu periode.
- Snapshot tanggal/durasi, pencatat, waktu, pembuatan periode, penutupan, dan pembukaan kembali disimpan pada tabel payroll dan event HRIS.
- Menambahkan filter, sorting, pagination, validasi client/server, requirement, keputusan, dan pembaruan model domain.

## Verifikasi

- Migration incremental `2026_11_20_000001_create_hris_payroll_overtime_tables` berhasil diterapkan ke database development.
- PHP lint berhasil untuk migration, model, controller, service, request, route, dan seeder baru/terubah.
- `php artisan view:cache` berhasil; `php artisan route:list --name=workspace.hris.payroll` menampilkan lima route payroll.
- Vite memproses 119 modul tetapi tidak menyelesaikan penulisan output karena Windows mengembalikan `EPERM` saat membuka/menghapus file di `workspace/public/build` yang sedang dipakai.
- Test suite dan pemeriksaan browser tidak dijalankan.

## Batas lingkup

- Fitur mencatat periode dan durasi lembur; belum menghitung nominal gaji, memproses pembayaran, atau mengekspor ke sistem payroll eksternal.
- Test authorization, policy terlambat, overlap, dan deduplikasi masih menjadi checklist lanjutan.

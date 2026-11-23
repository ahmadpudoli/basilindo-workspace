# Dialog audit event periode payroll

## Perubahan

- Menambahkan tombol Riwayat perubahan pada detail periode payroll yang membuka modal dan memuat timeline dari endpoint khusus.
- Menampilkan jenis event, waktu, pelaku, ringkasan perubahan, alasan pembukaan kembali, serta empty/loading/error state.
- Menambahkan permission granular `view_hris_payroll_audit_trail`, ditampilkan pada pengaturan permission dan diberikan default kepada `super_admin` serta `finance_admin` melalui migration/seeder.
- Memeriksa izin audit dan scope periode perusahaan sebelum query ke tabel `payroll_events`; tombol hanya ditampilkan untuk pemegang permission.
- Memperbarui requirement fitur payroll.

## Verifikasi

- Meninjau alur otorisasi: akses payroll, permission audit terpisah, dan scope periode diterapkan sebelum query audit.
- Test authorized/unauthorized dan pemeriksaan runtime/browser belum dilakukan.

## Risiko tersisa

- Migration permission harus diterapkan agar permission tersedia pada database yang sudah berjalan.
- Perlu test route untuk user tanpa permission, user berizin dalam scope, dan user berizin di luar scope.

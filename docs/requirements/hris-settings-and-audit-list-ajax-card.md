# Daftar Pengaturan HRIS dan Audit: AJAX serta Tabel/Kartu

## Cakupan

- Parameter HRIS pada `/workspace/settings/hris`.
- Tabel **Konfigurasi Workflow aktif** pada `/workspace/settings/hris/workflow`; formulir konfigurasi workflow tetap berfungsi seperti semula.
- Kategori biaya pada `/workspace/settings/hris/expense-categories`.
- Audit trail pada `/workspace/core/audit-log`.

## Acceptance criteria

- Filter, Reset, sorting, pilihan 10/25/50/100 baris, dan pagination memuat ulang daftar melalui AJAX dengan indikator loading dan pesan error; URL dan browser history mempertahankan state.
- GET biasa tetap merender halaman lengkap sebagai fallback.
- Menu aksi per baris memakai popup menu global dan tetap mematuhi permission yang sudah berlaku.
- Setiap daftar menyediakan mode Tabel/Kartu yang tersimpan per halaman dan tetap aktif setelah permintaan AJAX.
- Mode kartu memberi label field yang jelas dan mempertahankan informasi serta tindakan penting.
- Pada kartu Parameter HRIS, Nilai, Berlaku mulai, dan Status memakai tata letak dua kolom; layar ponsel kembali ke satu kolom.
- Audit detail tetap dapat dibuka dari menu aksi dan data audit hanya ditampilkan sesuai izin `view_audit_trail`/`super_admin`.
- Di Audit Trail, kolom Modul/Aksi mendapat ruang yang cukup dan teks panjang membungkus di dalam kolom.
- Filter tanggal Audit Trail memakai date range picker bersama dengan default Bulan Ini serta markup floating label global.
- Filter, scope perusahaan, status arsip, dan perilaku CRUD yang ada tetap dipertahankan.

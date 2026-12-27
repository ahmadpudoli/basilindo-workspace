# Requirement keselamatan aksi Arsipkan

## Tujuan

Aksi antarmuka yang bermakna mengarsipkan atau menonaktifkan data tidak boleh menghapus record bisnis secara permanen. Implementasi boleh mengubah status domain atau menggunakan soft delete. Penghapusan permanen memerlukan aksi dan kebijakan retensi tersendiri.

## Acceptance criteria

- Setiap aksi berlabel Arsipkan mempertahankan record database melalui status arsip/nonaktif atau soft delete.
- Akun pengguna dan tipe dokumen yang diarsipkan tetap dapat dipulihkan atau diaktifkan kembali melalui alur yang tersedia.
- Relasi historis dan audit event tetap bisa dirujuk setelah pengarsipan.
- Opsi arsip diverifikasi terhadap controller, model, dan schema; label UI saja tidak dianggap bukti retensi.
- Feature test memastikan record tetap ada setelah pengarsipan pada jalur yang memakai soft delete atau status.

## Hasil audit implementasi

| Fitur | Mekanisme arsip | Retensi |
| --- | --- | --- |
| Pengguna | Soft delete; filter Diarsipkan dan aksi Pulihkan | Record dan relasi tetap ada |
| Perusahaan, vendor, unit organisasi, dokumen, dokumen karyawan, karyawan, hari libur, approver workflow | Soft delete; beberapa entity memilih status Nonaktif bila masih direferensikan | Record tetap ada |
| Pengumuman | `status = archived` | Record tetap ada |
| Parameter HRIS dan kategori biaya | `archived_at` serta status nonaktif | Record tetap ada |
| Master wilayah dan kode pos | Status `is_active = false` | Record dan referensi tetap ada |
| Tipe dokumen | Status `is_active = false` | Record dan dokumen yang merujuk tetap ada |

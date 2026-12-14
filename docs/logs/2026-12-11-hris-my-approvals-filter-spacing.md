# Spasi filter Pengajuan Saya HRIS

## Perubahan

- Kolom tanggal di filter Pengajuan Saya disesuaikan dengan lebar date range input; kolom Tampilan dan tombol aksi menggunakan ruang yang tersisa.
- Ruang kosong lebar di antara date picker dan kontrol berikutnya dihapus.
- Requirement dan checklist diperbarui.

## Verifikasi

- Snapshot MCP di halaman Pengajuan Saya memastikan input rentang, pilihan Tampilan, dan tombol Reset/Terapkan kini tersusun berurutan tanpa celah lebar di tengah.
- `git diff --check` berhasil.
- Test suite tidak dijalankan.

# 2026-12-04 - Perbaiki sasaran dan tombol form Pengumuman

## Perubahan

- Memperbaiki pencocokan atribut sasaran agar pilihan perusahaan, role, dan modul membuka dropdown lanjutannya.
- Pilihan target tetap required dan dikirim sebagai `audience_value` hanya saat jenis sasaran memerlukannya.
- Tombol Kembali, Batal, dan Simpan memakai ukuran `sm`; tombol Simpan memiliki ikon, sudut membulat, dan bayangan ringan.
- Requirement dan checklist diperbarui.

## Verifikasi

- `git diff --check` berhasil.
- Perilaku dropdown dan tampilan browser belum diverifikasi.

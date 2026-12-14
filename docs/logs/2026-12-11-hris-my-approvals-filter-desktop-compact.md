# Filter desktop Persetujuan Saya compact

## Perubahan

- Baris filter desktop memakai grid khusus: pencarian fleksibel, rentang tanggal tetap 320px, Tampilan dan aksi berada berdekatan.
- Pada mobile dan tablet, susunan responsif sebelumnya tetap dipakai.
- Requirement dan checklist terkait filter diperbarui.

## Verifikasi

- MCP viewport 1440x900 menunjukkan input tanggal tepat 320px; pencarian, tanggal, Tampilan, dan aksi tersusun dari x=323 sampai x=1374 pada row yang berakhir di x=1390.
- `git diff --check` dan `npm run build` berhasil. Build memberi peringatan ukuran chunk PDF yang sudah ada.
- Test suite tidak dijalankan.

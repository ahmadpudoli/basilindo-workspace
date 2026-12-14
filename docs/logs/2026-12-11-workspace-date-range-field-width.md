# Lebar field DateRangePicker

## Perubahan

- Field rentang tanggal bersama mempunyai minimum 320px dan lebar maksimum 360px bila ruang desktop mencukupi.
- Pada viewport mobile, field mengisi 100% lebar kolom agar ukurannya konsisten dengan input filter lain.
- Requirement dan checklist diperbarui.

## Verifikasi

- MCP viewport mobile 393px menunjukkan input mengisi lebar kolom filter (323px).
- Pada desktop lebar, kolom filter Persetujuan Saya diperlebar untuk menyediakan area input minimal 320px; field memakai lebar maksimum 360px.
- `node --check resources/js/app.js`, `git diff --check`, dan `npm run build` berhasil. Build memberi peringatan ukuran chunk PDF yang sudah ada.
- Test suite tidak dijalankan.

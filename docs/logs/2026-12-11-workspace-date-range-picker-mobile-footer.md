# Footer DateRangePicker mobile

## Perubahan

- Semua pemakaian DateRangePicker bersama memusatkan popover pada viewport mobile, memberi jarak aman dari navbar dan tepi layar, serta membatasi tinggi sesuai ruang yang tersedia.
- Preset dan kalender memakai scroll internal; footer Batal/Terapkan tetap berada di dalam popup dan terlihat.
- Requirement dan checklist diperbarui.

## Verifikasi

- MCP pada halaman Persetujuan Saya, viewport 393×852: popup berada di x=12 sampai x=381 dan y=390 sampai y=840, tepat di bawah input; kalender ter-render; tombol Batal/Terapkan berada di y=796 sampai y=826, seluruhnya di dalam viewport. State tertutup juga diverifikasi agar popup tidak terlihat sebelum input dibuka.
- `node --check resources/js/app.js`, `git diff --check`, dan `npm run build` berhasil. Build memberi peringatan ukuran chunk PDF yang sudah ada.
- Test suite tidak dijalankan.

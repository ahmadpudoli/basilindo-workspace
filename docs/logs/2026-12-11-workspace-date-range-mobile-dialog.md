# Dialog DateRangePicker mobile

## Perubahan

- Pada mobile, DateRangePicker tampil sebagai dialog tetap dengan backdrop dan scroll halaman terkunci.
- Label tombol konfirmasi menjadi `OK`; konfirmasi hanya menyimpan rentang ke filter tertunda dan tidak mengirim pencarian. Tombol `Terapkan` di panel filter tetap menjalankan pencarian.
- Batal, Escape, dan klik backdrop membatalkan pilihan sementara. Perilaku desktop tetap menggunakan Terapkan untuk menjalankan filter.
- Requirement dan checklist diperbarui.

## Verifikasi

- MCP pada viewport 393x852: dialog terpusat pada x=12, y=194, lebar 369px, tombol `OK` tampil, dan kalender ter-render.
- Memilih preset `Bulan Lalu` mempertahankan kotak dialog pada posisi yang sama (x=12, y=194); picker tidak kembali menempel ke input.
- Uji scroll halaman saat dialog terbuka: scroll tetap 0 dan posisi dialog tetap; memilih preset `Bulan Lalu` lalu `OK` mengisi 2026-11-01 sampai 2026-11-30 tanpa mengubah URL atau mengirim pencarian.
- `node --check resources/js/app.js`, `git diff --check`, dan `npm run build` berhasil. Build memberi peringatan ukuran chunk PDF yang sudah ada.
- Test suite tidak dijalankan.

# Pilihan tampilan inbox Persetujuan HRIS — 2026-12-11

## Perubahan

- Menambahkan toggle `Tabel`/`Kartu` pada inbox Approval Pengajuan di desktop dan mobile.
- Default tabel; pada layar sempit tabel memanjang dengan scroll horizontal. Opsi kartu menampilkan label per kolom.
- Kartu diringkas menjadi grid responsif: beberapa kartu per baris pada layar lebar, isi dua kolom, dan satu kolom untuk viewport sangat sempit.
- Kolom Perusahaan pada kartu Pengajuan Saya membentang penuh agar garis pemisahnya tidak berhenti di tengah kartu.
- Label `Aksi` pada kartu inbox tetap satu baris di layar mobile; tombol dapat membungkus di area sisanya.
- Preferensi disimpan di local storage dengan fallback ke tabel dan dipertahankan saat AJAX mengganti konten tabel.
- Aksi persetujuan, modal, sorting, dan pagination tetap berada di markup tabel yang sama.

## Verifikasi

- `npm.cmd --cache "$env:TEMP\basilindo-npm-cache" run build`, `node --check resources/js/app.js`, dan `git diff --check` berhasil setelah penyesuaian kartu ringkas ini. Build menampilkan peringatan ukuran chunk JavaScript yang sudah ada.
- Test aplikasi tidak dijalankan.

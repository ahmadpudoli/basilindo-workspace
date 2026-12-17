# 2026-12-17 — Optimasi daftar admin Pengumuman

- Memastikan container tabel berada di dalam root handler AJAX agar sorting dan pagination ditangani tanpa reload penuh.
- Endpoint partial tetap mengembalikan `{ "html": "..." }`; filter, Reset, limit, sorting, dan pagination mempertahankan query/history dan state sortir.
- Menambahkan loading/error state dari handler bersama, popup aksi global Ubah/Arsipkan sesuai permission, dan mode Tabel/Kartu tersimpan.
- Kartu berlabel menjaga status, jadwal, sasaran, dan aksi tetap terlihat pada layar responsif.
- Memperbarui requirement dan checklist fitur.
- Verifikasi: `git diff --check` berhasil. Test dan pemeriksaan browser tidak dijalankan.
- Risiko tersisa: perilaku browser belum diverifikasi pada sesi ini.

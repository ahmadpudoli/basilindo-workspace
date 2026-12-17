# 2026-12-17 — Optimasi daftar Role Core

- Mengintegrasikan filter, reset, jumlah baris, sorting, dan pagination dengan handler AJAX tabel bersama; wrapper daftar mencakup form dan kartu tabel agar event sorting/pagination terdelegasi dengan benar.
- Loading/error state tetap memakai komponen handler tabel bersama.
- Menambahkan mode Tabel/Kartu tersimpan per halaman dan CSS kartu responsif berlabel.
- Mempertahankan popup aksi Edit/Copy/Hapus, authorization, serta dialog konfirmasi yang sudah ada.
- Memperbarui acceptance criteria dan checklist fitur.
- Verifikasi: `git diff --check` berhasil. Test dan pemeriksaan browser tidak dijalankan.
- Risiko tersisa: perilaku browser belum diverifikasi pada sesi ini.
- Tampilan Kartu dipadatkan dengan lebar minimum 270px per kartu, jarak dan padding lebih kecil, serta tipografi sedikit dirapatkan.

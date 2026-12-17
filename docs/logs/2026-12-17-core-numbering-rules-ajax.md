# 2026-12-17 — Optimasi daftar Master Penomoran

- Menambahkan partial JSON untuk permintaan tabel `partial=1` dengan fallback render halaman GET.
- Menghubungkan filter, reset, sorting, pagination, dan jumlah baris ke handler AJAX bersama; daftar menampilkan loading/error state dan mempertahankan URL/history.
- Menambahkan dropdown aksi per baris dan pilihan tampilan Tabel/Kartu dengan penyimpanan localStorage.
- Memperbarui requirement dan checklist fitur.
- Verifikasi: `git diff --check` berhasil. Test dan pemeriksaan browser tidak dijalankan.
- Risiko tersisa: perilaku browser belum diverifikasi pada sesi ini.
- Perbaikan lanjutan: state visual tombol Tabel/Kartu kini mengikuti `aria-pressed` dan layout tersimpan, sehingga kelas aktif tidak tertinggal pada Tabel.
- Klik pada isi kartu tidak lagi dianggap sebagai pemilihan mode Tabel; atribut pemilih layout hanya berada pada tombol Tabel/Kartu.
- Tautan Edit dari fragment AJAX menghapus parameter `partial` dan `table`, sehingga membuka halaman edit penuh dan tidak menampilkan JSON mentah.

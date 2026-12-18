# Requirement Pengumuman Workspace

## Tujuan

Admin dapat mengatur penerima pengumuman secara independen berdasarkan sasaran pengguna, lokasi tampilan, dan perusahaan. Pengumuman aktif ditampilkan di dashboard atau modul yang dipilih setelah seluruh filter penerima terpenuhi.

## Acceptance criteria

- Pengumuman aktif sasaran global tampil pada dashboard; halaman riwayat hanya menampilkan arsip personal dan tidak menampilkan kartu aktif global dari layout. Data dashboard diberikan langsung oleh controller kepada view konten.
- Kartu pengumuman aktif memiliki hirarki yang jelas namun compact untuk kategori/status, waktu tayang, judul, isi rich text, dan tindakan; panjang baris isi dibatasi agar tetap mudah dibaca pada layar lebar, dan tindakan tetap nyaman digunakan di layar kecil.
- Status baca selalu tampil sebagai "Sudah dibaca" atau "Belum dibaca"; aksi Sembunyikan berada ringkas pada baris metadata tepat setelah status tersebut.
- Form sasaran terdiri dari tiga input independen: Sasaran pengguna (Semua pengguna atau Role), Sasaran lokasi (Umum/Dashboard atau Modul), dan Sasaran perusahaan (Semua perusahaan atau Perusahaan).
- Jika Role dipilih, admin wajib memilih satu atau beberapa role. Jika Modul dipilih, admin wajib memilih satu atau beberapa modul. Jika Perusahaan dipilih, admin wajib memilih satu atau beberapa perusahaan. Pilihan Semua/Umum tidak menampilkan atau mensyaratkan multiselect terkait.
- Penerima harus cocok dengan semua dimensi yang dibatasi (logika AND antar dimensi); beberapa role, modul, atau perusahaan dalam satu multiselect memakai logika OR.
- Pengelolaan berada pada Pengaturan → Pengumuman dan memakai permission granular `view_announcements`, `create_announcements`, `update_announcements`, dan `delete_announcements`.
- Keempat permission Pengumuman dikelompokkan pada submodul `Pengumuman` di grup `Core & Pengaturan` pada assignment permission role dan pengguna; permission tersebut tidak boleh jatuh ke kelompok `Lainnya`.
- Pengumuman memiliki judul, isi rich text, prioritas normal/penting, sasaran, status draft/terbit/arsip, waktu mulai, waktu selesai opsional, serta tautan tindakan opsional.
- Target lokasi Umum menampilkan pengumuman di dashboard; target Modul hanya menampilkan pengumuman di modul yang dipilih.
- Ketiga sasaran dapat digabung dalam satu pengumuman, misalnya Role tertentu + Modul tertentu + Perusahaan tertentu.
- HTML Summernote dibatasi pada format teks, daftar, tautan, warna teks, dan highlight; server menormalisasi markup warna Summernote (`font`/`span`) ke `span` dan hanya mempertahankan nilai warna CSS yang aman.
- Waktu mulai dan selesai dibaca, disimpan, dibandingkan, serta ditampilkan sebagai waktu lokal `APP_TIMEZONE` (saat ini `Asia/Jakarta`) pada kolom PostgreSQL `timestamp without time zone`, mengikuti konvensi pengajuan lembur HRIS. Kolom audit pengumuman dan state baca/sembunyi juga menggunakan `timestamp`.
- Pengumuman yang telah dibaca atau disembunyikan dicatat per user. Pengguna hanya dapat mengubah state miliknya sendiri.
- Pengguna dapat membuka riwayat pengumuman yang pernah ditayangkan kepadanya; pengumuman aktif yang disembunyikan dapat ditampilkan kembali dari riwayat.
- Halaman riwayat menampilkan header, ringkasan jumlah, kontrol jumlah baris, kartu pengumuman compact dengan aksen visual dan metadata yang teratur, serta pagination yang responsif; isi rich text dibatasi agar tidak merusak tata letak.
- Aksi Tampilkan kembali untuk pengumuman yang disembunyikan berada ringkas pada baris metadata kartu riwayat.
- Pilihan jumlah item dan tombol Terapkan di kontrol riwayat tetap berada dalam satu baris dengan kolom ringkas pada semua ukuran layar.
- Aksi Tampilkan kembali, penggantian jumlah item, dan pagination riwayat memperbarui data melalui AJAX tanpa reload penuh; GET dan POST biasa tetap menjadi fallback.
- Aksi AJAX riwayat menampilkan indikator loading yang menjelaskan apakah daftar sedang dimuat atau aksi pengumuman sedang diproses; kegagalan request menampilkan pesan dan mengaktifkan kembali kontrol.
- Konten rich text selalu disanitasi dengan allowlist saat disimpan dan ditampilkan; tautan tindakan hanya URL HTTP/HTTPS tervalidasi.
- Controller/service memeriksa permission dan sasaran sebelum membaca atau mengubah status pengumuman. Admin dapat mengelola pengumuman, pengguna biasa hanya melihat pengumuman yang cocok dengan audience.
- List admin memakai pagination server-side pilihan 10/25/50/100, filter/status/search, sorting query string, AJAX partial, loading/error state, dan GET fallback sesuai standar tabel Workspace.
- Daftar admin mengirim pencarian/filter hanya saat Terapkan/Enter; Reset, limit, sorting, dan pagination memakai AJAX tanpa reload, mempertahankan URL/history, serta menyinkronkan field sortir setelah fragment diperbarui.
- Daftar admin memakai popup aksi global untuk Ubah/Arsipkan dan pilihan tampilan Tabel/Kartu tersimpan per halaman. Kartu berlabel mempertahankan status, sasaran, permission, dan aksi.
- Halaman daftar pengumuman memakai tombol aksi ukuran `sm`, panel filter dengan `.workspace-list-filter-form` dan padding global, serta tombol Reset/Terapkan ukuran `sm` di dalam `.workspace-filter-actions` dengan style global.
- Header daftar tidak menampilkan tombol Kembali; aksi Buat Pengumuman tampil sebagai tombol `sm` dengan ikon tambah, sudut membulat, dan bayangan ringan.
- Tombol aksi pada header daftar menggunakan label `Buat Baru`, ikon tambah, style global `.workspace-primary-action workspace-primary-action--compact`, dan ditempatkan di sisi kanan blok judul/deskripsi secara responsif.
- Form buat dan ubah pengumuman dibagi menjadi dua kolom pada layar lebar: konten di kolom kiri dan sasaran/jadwal di kolom kanan; pada layar kecil kedua kolom ditumpuk menjadi satu.
- Form memakai Summernote dengan toolbar terbatas termasuk palet warna teks/highlight dan tiga dropdown multiselect searchable untuk sasaran perusahaan, role, dan modul.
- Tombol Kembali, Batal, dan Simpan di form buat/ubah menggunakan ukuran `sm`; tombol Simpan tetap memiliki aksen visual.
- Permission diberikan kepada `super_admin` dan `admin`; migration incremental tidak menghapus data saat rollback.
- Migration backfill memindahkan target tunggal lama ke `announcement_targets`, mempertahankan kolom legacy, dan tidak menghapus target/pengumuman saat rollback.
- Test mencakup jadwal tampil/tidak tampil, sasaran, state read/dismiss, dan unauthorized/authorized access.

# Requirement CRUD Project Management mengikuti standar global

## Tujuan

Menyelaraskan halaman CRUD Project Management dengan komponen dan perilaku global Workspace. CRUD HRIS dan Company menjadi referensi implementasi, sementara aturan global pada `AGENTS.md` menjadi kontrak utama.

## Cakupan

Daftar, tambah, ubah, dan hapus untuk Project, Tugas, Catatan, Komentar Tugas, Status Tugas, dan Prioritas Tugas. Menu Status & prioritas tugas harus menyediakan akses ke dua resource master tersebut. Halaman detail Project mengikuti pola form dan aksi yang sama saat mengelola anggota. Board, timeline, ringkasan, kontribusi pengguna, dan seluruh Epic yang sudah ditangguhkan berada di luar cakupan CRUD ini. Menu notifikasi Project Management tetap tidak ditampilkan.

## Acceptance criteria

- Pada form Komentar Tugas, pilihan Tugas saat create hanya menampilkan tugas yang ditugaskan kepada pengguna aktif dan berada dalam scope perusahaan/project yang dapat diaksesnya; validasi server menegakkan batas yang sama. Saat edit, Tugas tersimpan tetap tersedia agar komentar existing dapat diedit.
- Pemilih Tugas pada form Komentar memakai searchable dropdown global dengan dialog mobile, serta tabel yang menampilkan Nama tugas, Status, Prioritas, Project, Perusahaan operasional, dan Client.
- Saat Catatan dibuat, sistem mengisi `created_by` dari pengguna yang terautentikasi; nilai actor tidak boleh bergantung pada input form.
- Tampilan status Tugas selalu menggunakan nama dan warna dari master Status Tugas (`ticket_statuses`); badge teks memakai warna master yang valid pada picker Komentar, daftar Tugas, dashboard, detail Project, dan Timeline.

1. Setiap daftar CRUD memiliki header halaman dan aksi utama, panel filter global, kartu tabel global, pagination global, serta mode Tabel/Kartu yang tersimpan per halaman.
2. Filter relevan dikirim hanya lewat Terapkan atau Enter; Reset segera meminta data default dan mereset seluruh kontrol visual.
3. Filter, sorting, pagination, dan pilihan jumlah baris memakai AJAX bersama, mempertahankan query string/history, mendukung back/forward, membatalkan request lama, dan menyediakan loading/error state. GET biasa tetap merender halaman penuh.
4. Jumlah baris dibatasi ke 10/25/50/100 (default 10), sorting server-side memakai daftar kolom yang diizinkan, dan arah sorting tampak pada header.
5. Aksi baris memakai menu global yang ringkas dan hanya menampilkan aksi yang boleh dilakukan pengguna. Mode kartu menampilkan informasi dan aksi yang setara dengan tabel.
6. Semua form CRUD memakai `.workspace-floating-field` dan kontrol Bootstrap global, validasi client-side yang menampilkan error pada field terkait, serta validasi server-side Laravel.
7. Label UI memakai Bahasa Indonesia dan istilah Tugas. Status dan Prioritas dapat dikelola sebagai dua resource berbeda dari menu induk yang sama.
8. Perubahan mempertahankan model, data, relasi, audit, integrasi, dan authorization yang ada. Route/menu Epic tetap nonaktif dan data/schema Epic tidak diubah.
9. Header seluruh halaman Project Management memakai judul dan deskripsi teks tanpa gambar atau ikon. Panel, kartu KPI, tombol, warna, radius, bayangan, dan jarak pada halaman CRUD serta dashboard mengikuti komposisi visual HRIS.
10. Dashboard Project Management memakai header/hero, KPI yang mudah dibaca, dan panel daftar tugas yang responsif; KPI menyertakan label, angka, dan konteks singkat tanpa ikon pada header.
11. Setelah ikon header dinonaktifkan, teks judul/kicker/deskripsi mulai pada garis kiri container tanpa padding atau ruang ikon tersisa; tombol aksi header tetap berada di kanan bila tersedia.
12. Pada daftar Project, tombol Reset dan Terapkan memakai modifier reusable global `.workspace-filter-actions--outline-reset`: Reset putih dengan border abu-abu, Terapkan biru, menyatu tanpa jarak, tanpa ikon. Tombol Tambah Project memakai CTA primary global satu tingkat di atas `sm` dengan ikon tambah. Toggle Tabel/Kartu menggunakan ikon dari handler global.
13. Project yang terhubung ke Odoo dapat dikenali tanpa membuka form: daftar menampilkan sumber, ID Odoo, dan waktu sinkronisasi yang tersedia, menyediakan filter sumber Odoo/Lokal, serta tetap menampilkan nilai lokal sebagai Lokal. Informasi integrasi tetap terbaca dalam mode Tabel maupun Kartu.
14. Perusahaan pemilik Project dipilih saat pembuatan dan tidak dapat diubah setelah Project dibuat, baik project lokal maupun terintegrasi. Form edit tetap menampilkan perusahaan pemilik dan server mengabaikan perubahan `company_id` yang dikirim dari request.
15. Halaman daftar Project memakai header dua kolom, panel KPI ringkas, kartu filter, tombol filter, dan CTA header yang mengikuti pola halaman HRIS Cuti & Sakit. Struktur ini memakai class reusable global untuk halaman daftar agar fitur berikutnya dapat memakai pola yang sama.
16. Urutan dan posisi filter Project mengikuti HRIS Cuti & Sakit: kontrol Baris berada sebelum tombol Reset/Terapkan, lalu pasangan tombol menyatu tampil di sebelah kontrol Baris pada baris yang sama.
17. Route detail Project hanya menerima ID numerik dan tidak boleh menangkap segmen `create`; GET `/workspace/project-management/projects/create` harus menuju form pembuatan Project.
18. Form create/edit Project Management memakai struktur panel, section heading, ruang field, dan footer aksi yang konsisten dengan form HRIS, menggunakan class global reusable, responsif, tanpa ikon dekoratif di header.
19. Form Project tetap compact tetapi memakai panel dan tombol aksi fancy; tombol Batal/Simpan memiliki ikon kontekstual. Setiap Project memiliki `project_number` unik yang dibuat otomatis saat model disimpan, tidak dapat diinput pengguna, tersimpan di database, dan terlihat pada daftar, detail, serta form edit.
20. Field Warna Project menggunakan pemilih warna custom yang membuka palet tepat di bawah field; pengguna dapat memilih swatch atau mengetik kode HEX yang divalidasi client dan server. Pemilih warna bawaan browser/OS tidak digunakan.
21. Pada viewport mobile, palet warna tampil sebagai dialog terpusat dengan backdrop, fokus keyboard terjaga, dan dapat ditutup melalui Escape atau klik di luar dialog. Pada desktop palet tetap terbuka tepat di bawah field.
22. Semua date picker pada Project Management (form Project, Tugas, Catatan, dan filter daftar yang menyediakan tanggal) memakai komponen tanggal bersama. Pada viewport mobile, pemilih membuka dialog kalender terpusat dengan backdrop dan tombol Batal/OK; pilihan bersifat tertunda sampai OK. Desktop tetap memakai popover.
23. Form pembuatan Project hanya menawarkan perusahaan operasional yang aktif. Form pembuatan Tugas/Catatan/Komentar hanya menawarkan Project/Tugas dari perusahaan aktif; server menegakkan scope yang sama dan impor CSV Tugas menolak Project dari perusahaan nonaktif. Form edit tetap menyertakan relasi yang sudah tersimpan, sedangkan dropdown filter menampilkan perusahaan/Project/Tugas yang memang memiliki data tersimpan dan terlihat oleh pengguna, termasuk data dari perusahaan yang kini nonaktif.
24. Pilihan sumber Project pada form tambah memakai dua pilihan ringkas dengan warna aksen dan ikon SVG kontekstual. Judul dan deskripsi tetap jelas, state terpilih/disabled/keyboard focus terlihat, serta tata letak tetap responsif pada layar sempit.
25. Header halaman form tambah/ubah rata kiri dan sejajar dengan kartu form; semua field memakai komponen floating global. Pilihan Penanggung jawab Tugas memakai multiselect searchable global, menampilkan nama dan email pengguna serta nilai terpilih dengan benar, dan tetap mengirim `assignees[]` untuk validasi dan penyimpanan Laravel.
26. Pemilih Project pada form Tugas/Catatan memakai searchable dropdown global saat create. Pada desktop tampil sebagai popover dekat field dan pada mobile sebagai dialog terpusat dengan backdrop; nilai awal/validasi gagal dipertahankan dan pilihan tetap dibatasi server. Saat edit, Project tampil read-only dan `project_id` tidak dapat diubah baik dari UI maupun request langsung.
27. Daftar opsi Project ditampilkan dalam tabel searchable dengan kolom Project, Perusahaan operasional, dan Client utama. Pencarian mencocokkan isi seluruh kolom, pilihan tetap satu Project, serta tampilan tabel dapat digunakan pada desktop dan mobile.
28. Validasi setiap ID Penanggung jawab Tugas memeriksa tabel user melalui koneksi `core` (`core.users`), bukan koneksi database default, agar prefix tabel dan scope database yang benar digunakan.

## Verifikasi

Inspeksi perubahan Blade, controller, request validation, route dan diff; jalankan pemeriksaan sintaks PHP/JS yang relevan. Test otomatis tidak dijalankan kecuali diminta.

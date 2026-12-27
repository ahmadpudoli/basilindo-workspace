# Log capture Panduan Pengguna Workspace

Tanggal: 23 Desember 2026

## Perubahan

- Mengambil ulang tangkapan layar halaman panduan utama dan halaman fitur Company/HRIS
  melalui MCP Playwright pada tab desktop yang sudah aktif.
- Menyimpan aset dalam WebP di `workspace/public/images/user-guide/`. Semua aset yang
  ditambahkan berukuran di bawah 200 KB.
- Menambahkan preview gambar, teks alternatif, dan caption pada topik panduan.
- Mengganti nama pada capture daftar dan ringkasan Company secara visual menjadi
  `Perusahaan Contoh 01` dan seterusnya; data aplikasi tidak diubah.
- Topik Dokumen Karyawan memakai capture daftar karyawan sebagai pintu masuk karena
  halaman khusus mengembalikan 403 untuk akun capture; capture error tidak digunakan.

## Verifikasi

- Halaman `/workspace/user-guide` dan `/workspace/user-guide/hris` dibuka lewat MCP.
- Capture `/workspace/user-guide` baru tidak menampilkan panel pengumuman lama.
- Mengambil capture baru untuk ringkasan cuti, ringkasan lembur, approval, rekening
  pembayaran karyawan, serta halaman panduan utama.
- Mengganti capture Penggajian lembur dengan capture MCP baru dalam tampilan web
  mode Tabel; capture diambil dari halaman aplikasi yang tidak menampilkan panel
  pengumuman. Nama perusahaan pada tabel disamarkan lewat perubahan DOM sementara.
- Menambahkan crop WebP MCP berukuran elemen untuk Ajukan, tambah perusahaan/vendor/
  karyawan, Buat Baru, Terapkan, Reset, Tabel/Kartu, Simpan, Simpan draft, Kirim
  pengajuan, Tambah rincian, Setujui, Tolak, dan Minta revisi.
- Menampilkan crop kontrol yang sesuai secara otomatis di samping langkah panduan
  pada seluruh topik, sambil mempertahankan urutan dan uraian teks langkah.
- Menata ulang crop agar inline langsung setelah teks pada poin terkait dan
  mengecilkan ukuran maksimal gambar menjadi 60 × 19px.
- Menambah ukuran crop inline sedikit menjadi maksimal 68 × 21px agar label tombol
  lebih mudah dibaca tanpa mengubah posisinya.
- Sedikit memperbesar ulang crop menjadi maksimal 76 × 23px dan menambahkan tooltip
  Bootstrap berisi nama kontrol, tersedia saat hover maupun fokus keyboard.
- Menyamakan bingkai semua crop menjadi 84 × 36px; isi gambar tetap memakai
  object-fit contain agar tiap tombol tidak terpotong atau berubah proporsi.
- Menambahkan pemetaan crop eksplisit berdasarkan halaman dan nomor langkah untuk
  seluruh topik Company/HRIS, agar tiap poin memperoleh capture relevan dan pola
  kata yang sama tidak mencocokkan kontrol dari halaman yang keliru.
- Mengambil crop WebP baru melalui MCP untuk filter/tabel Ringkasan Lembur, daftar
  reimbursement (filter, tabel, tombol Ajukan), daftar Hari Libur (filter, tombol
  Tambah, tabel aksi), serta parameter, filter/tabel pengaturan HRIS dan tombol Simpan.
- Mengambil crop dashboard Company untuk ringkasan dan akses cepat melalui MCP;
  nama perusahaan pada crop ringkasan disamarkan sementara pada DOM sebelum capture.
- Verifikasi pada `claims-create`: keenam langkah menampilkan crop relevan, gambar
  yang sudah dimuat berbingkai 84 × 36px, dan tidak ada aksi bisnis yang dikirim.
- Catatan: route Penggajian pada sesi capture tertahan di status “Memproses…”,
  sehingga capture error tidak digunakan; langkah terkait tetap memakai crop
  navigasi Penggajian yang valid.
- Mengubah setiap crop menjadi tombol aksesibel yang membuka lightbox gambar global
  dan reusable; menambahkan zoom in/out, reset, close, penutupan Escape/backdrop,
  Ctrl+roda mouse, serta pemulihan fokus ke crop pemicu.
- Verifikasi MCP pada `claims-create`: klik crop membuka dialog dengan gambar dan
  kontrol zoom; tombol zoom menaikkan tampilan dari 100% ke 125%, Atur ulang kembali
  ke 100%, dan Tutup memulihkan fokus ke tombol crop.
- `npm.cmd run build` berhasil. Vite menampilkan peringatan ukuran chunk JavaScript
  utama di atas 500 KB; build tetap selesai dengan status sukses.
- Menambahkan tombol “Lihat gambar” pada preview capture tiap topik serta capture
  pemilihan jenis revisi; tombol memakai lightbox global yang sama dengan crop.
- Memperbaiki panel capture tertutup agar isi selain summary (termasuk tombol Lihat
  gambar) benar-benar tersembunyi sampai disclosure dibuka. Verifikasi posisi DOM
  memastikan tombol berada di dalam batas panel yang terbuka.
- Memindahkan tombol “Lihat gambar” ke luar disclosure dan tepat di bawah panel;
  preview gambarnya tetap di dalam disclosure.
- Beralih sementara ke akun uji Jhon Doe dan memperluas accordion informasi karyawan/
  alur persetujuan pada form reimbursement, cuti, dan lembur sebelum crop MCP ulang.
  Capture baru menunjukkan atasan Alan Smith, approver HR George Spelvin, Finance
  Walter Plinge, dan approver final Richard Roe sesuai alur yang ditampilkan.
- Login dikembalikan ke akun capture semula (approver HR) dan browser ditinggalkan
  pada topik `claims-create`; Vite build berhasil dan view cache dibersihkan.
- Mengambil ulang crop menu navigasi Company dan HRIS lewat MCP dari parent/grup
  menu pada halaman terkait. Item menu aktif tampak tersorot; crop pemilih modul
  menampilkan panel terbuka dengan Company atau HRIS aktif sesuai halaman panduan.
  Total 15 crop menu yang sudah ada diperbarui, ditambah satu crop pemilih modul
  khusus Company agar status aktif sesuai konteks ringkasan Company.
- Aset WebP diperiksa ukuran filenya; seluruhnya di bawah 200 KB.

## Batasan

- Dokumen HRIS DOCX yang sebelumnya dibuat masih membutuhkan capture baru untuk seluruh
  tahapan workflow sebelum dapat dinyatakan sebagai versi baru yang sepenuhnya segar.
- Tidak mengubah data pengajuan atau status bisnis selama pekerjaan ini.

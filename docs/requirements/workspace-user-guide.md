# Requirement Panduan Pengguna Workspace

Status: implementasi awal.

## Tujuan

Menyediakan panduan statis di Core dengan navigasi sidebar mengikuti pola halaman
Ringkasan Pengaturan. Cakupan mencakup panduan awal Workspace serta modul Company dan HRIS.

## Acceptance criteria

- Panduan hanya dapat diakses pengguna yang sudah login.
- Sidebar panduan memiliki tiga tingkat: modul, kelompok fitur, dan topik panduan.
  Company dikelompokkan menjadi Ringkasan dan Data Master; HRIS menjadi Ringkasan,
  Data Karyawan, Manajemen Kehadiran, Persetujuan, Keuangan, dan Pengaturan.
- Menu modul dan kelompok fitur bersifat collapsible; klik nama modul/kelompok hanya
  membuka atau menutup submenu, sedangkan klik topik membuka halaman panduannya.
- Badge setiap modul selalu menampilkan jumlah topik panduan di dalam modul tersebut.
- Pada layar mobile, sidebar tampil sebagai offcanvas yang dapat dibuka dari tombol
  ikon menu di navbar yang berada di samping kiri logo dan ditutup melalui tombol tutup
  atau backdrop; pada layar desktop
  sidebar tetap tampil di samping konten.
- Pada layar desktop/laptop, sidebar harus terlihat langsung dan tidak tertinggal
  dalam state offcanvas tersembunyi.
- Tampilan panduan menggunakan aksen warna yang jelas dan konsisten pada header,
  state aktif menu, badge jumlah topik, dan panel catatan tanpa mengurangi kontras teks.
- Menu sidebar menjaga hierarki dan keterbacaan dengan indentasi ringan, tanpa blok
  warna bertumpuk atau pengulangan nama kelompok dan topik.
- Konten menjelaskan tujuan dan langkah penggunaan berdasarkan alur aktual aplikasi,
  termasuk catatan permission/scope jika relevan.
- Topik Biodata mempertahankan langkah pertama menuju HRIS → Biodata, lalu menjelaskan
  panel Biodata saya, pembaruan Data pribadi dan domisili beserta tombol Simpan data
  pribadi, dan penelusuran cabang pada Posisi dalam organisasi. Setiap langkah setelah
  navigasi memakai capture aktual dengan kotak merah pada panel yang dimaksud; data
  identitas dan wilayah pada capture menggunakan nilai contoh.
- Pada topik Data Pembayaran Karyawan, langkah 4 tidak menampilkan capture tombol Simpan.
  Langkah 5 menjelaskan pembukaan nomor rekening dan menampilkan capture dialog Lihat
  nomor rekening dengan kotak merah pada field Password akun; capture tidak berisi
  password dan tidak menjalankan verifikasi.
- Langkah 2 topik Cuti & Sakit memakai capture panel filter aktual dengan kotak merah
  pada field Kata kunci yang menerima nama karyawan, NIP, atau nomor pengajuan.
- Capture langkah 8 Tutorial Cuti & Sakit menampilkan tepat satu kotak merah yang
  mengelilingi seluruh panel Tindakan approval.
- Setiap topik Company dan HRIS menampilkan tangkapan layar baru yang sesuai dengan
  halaman fitur terkait; gambar disimpan sebagai WebP di `workspace/public/images/user-guide/`.
- Tangkapan layar yang tidak dapat diakses oleh akun capture karena permission tidak
  boleh diganti dengan gambar error; gunakan aset halaman induk yang relevan dan beri
  keterangan yang jujur atau catat batasan aksesnya.
- Preview gambar responsif, memakai alt text, lazy loading, dan ukuran aset yang ringkas.
- Setiap langkah pada topik pemasangan PWA menampilkan visual yang terkait langsung
  dengan langkah tersebut. Visual alur Chrome Android, Safari iPhone/iPad, Chrome
  Windows, dan Safari macOS harus diberi label sebagai ilustrasi contoh, sedangkan
  langkah membuka dan login memakai capture halaman login Workspace. Semua visual
  berada di disclosure per langkah dan dapat diperbesar. Pada viewport mobile,
  disclosure mengikuti lebar area langkah (kolom kedua pada grid bernomor), tidak
  menyusut ke lebar nomor langkah atau meluber dari kartu panduan. Bilah alamat di
  ilustrasi perangkat harus menampilkan alamat produksi `https://hub.basilindo.co.id`.
- Topik pemasangan menjelaskan jalur cepat ketika pengguna sedang login: menu akun
  di kanan atas → Pasang aplikasi. Jika browser menyediakan prompt PWA, tindakan
  tersebut meminta konfirmasi native; jika tidak, aplikasi membuka dialog panduan
  pemasangan manual. Langkah ini memiliki visual menu akun dengan alamat email contoh.
- Topik fitur menjelaskan tujuan halaman dan isi/kemampuan utamanya, selain urutan
  langkah penggunaan. Deskripsi harus sesuai dengan kontrol yang benar-benar tampil
  pada halaman tujuan dan menerangkan batas akses berbasis permission bila relevan.
- Setiap preview tangkapan layar tersedia dalam disclosure yang dapat dibuka/tutup dan
  tertutup secara default agar konten penjelasan menjadi fokus awal.
- Cuti/sakit, lembur, dan reimbursement memisahkan topik panduan daftar pemantauan dari
  topik pengajuan/form; setiap topik mengarah ke route aplikasi yang sesuai dan
  menjelaskan fungsi serta field yang relevan.
- Kelompok Persetujuan memisahkan Daftar Persetujuan, Detail Persetujuan (setujui,
  tolak, minta revisi), dan Persetujuan Saya sebagai riwayat keterlibatan pengguna.
- Panduan Detail Persetujuan menerangkan jenis revisi substansi dan administrasi,
  contoh perubahan yang sesuai, serta dampak pengembalian ke tahap approval berikutnya.
- Item navigasi membuka bagian panduan yang dipilih melalui URL yang dapat dibagikan.
- Topik Dokumen Karyawan untuk sementara tidak ditampilkan dalam navigasi panduan dan
  URL topik langsung harus ditolak sampai konten panduannya siap ditayangkan kembali.
- Panduan tidak menyediakan CMS; konten disimpan sebagai konfigurasi statis dalam
  source code dan diperbarui melalui perubahan kode.
- Halaman memakai layout Workspace responsif, memiliki heading dan state aktif yang
  jelas, serta tautan menuju halaman aplikasi terkait bila tersedia.
- Menu masuk Panduan Pengguna tersedia dari menu akun setelah Pengaturan Akun dan
  menggunakan ikon buku yang kontekstual.
- Topik Memulai dan login menampilkan tautan halaman utama dan halaman login dengan
  domain yang bersumber dari konfigurasi `APP_URL`, lalu menjelaskan memasukkan
  kredensial dan melanjutkan ke dashboard.
- Topik Memulai dan login menyediakan tautan langsung ke halaman utama dan halaman login.
- Modul Basilindo Workspace memiliki topik pemasangan PWA yang menjelaskan langkah Android dengan Chrome, iPhone/iPad dengan Safari, komputer Windows dengan Chrome, serta MacBook dengan Safari dan macOS Sonoma 14 atau lebih baru.
- Panduan pemasangan menjelaskan penggunaan HTTPS/alamat Workspace yang dapat dijangkau perangkat, bahwa login dan authorization tetap berlaku, dan bahwa PWA Workspace memerlukan koneksi jaringan.
- Topik pemasangan menyediakan tombol untuk membuka dialog petunjuk pemasangan global; dialog memuat instruksi Android/Chrome, iPhone/iPad/Safari, Windows/Chrome, dan MacBook/Safari.
- Topik Memulai dan login menampilkan capture halaman utama lebih dahulu, kemudian
  capture halaman login; judul tiap panel menyebut halaman yang ditampilkan.
- Crop langkah bersifat selektif sesuai kebutuhan: langkah pertama tidak memerlukan
  crop, sedangkan langkah yang menjelaskan tautan atau formulir login dapat menampilkan
  crop kontrol aktual.
- Crop Core diambil lewat MCP dari aplikasi aktif, diberi alt/tooltip, dan dapat diklik
  untuk dibuka pada lightbox panduan yang sudah tersedia; capture login hanya memakai
  nilai contoh netral dan tidak mengirim formulir.

## Cakupan versi awal

- Company: ringkasan, perusahaan, dan vendor.
- Core: memulai aplikasi Workspace dan login.
- HRIS: ringkasan, biodata/struktur, karyawan, rekening pembayaran karyawan,
  dokumen karyawan, cuti/sakit,
  lembur, approval, penggajian lembur, reimbursement/cash advance, hari libur,
  dan pengaturan HRIS.
- Konten menjelaskan alur umum, bukan mereplikasi seluruh referensi teknis atau
  dokumentasi permission.

## Di luar cakupan

- Editor CMS, unggah media, workflow review, dan versioning konten.
- Panduan modul lain selain Company dan HRIS.
- Konten yang berubah berdasarkan role; permission aktual tetap ditegakkan halaman
  fitur tujuan.

## Acceptance criteria tambahan — capture jenis revisi

## Acceptance criteria tambahan — privasi capture panduan

- Semua aset gambar yang dipakai pada panduan diaudit sebelum ditayangkan.
- Nama perusahaan/organisasi nyata dan kode identifikasi perusahaan pada capture
  harus disamarkan dengan label contoh yang konsisten; data aplikasi tidak diubah.
- Pemeriksaan mencakup capture halaman penuh, crop langkah, daftar, detail,
  dropdown, dan panel form, termasuk teks yang muncul di seluruh baris tabel.
- Setelah penggantian aset, gambar diperiksa kembali secara visual agar teks asli
  tidak tersisa dan label/tata letak di area yang disamarkan tetap terbaca.
- Untuk setiap capture langkah yang menampilkan halaman penuh atau panel konteks
  yang memuat target, kotak merah mengelilingi elemen yang disebut pada langkah.
  Capture navigasi menandai modul yang dipilih, grup perantara bila ada, dan menu
  tujuan; langkah filter menandai seluruh panel filter; langkah aksi menandai
  baris, pemicu aksi, dan menu yang terbuka.
- Capture yang hanya menampilkan crop kontrol tetap menandai kontrol sasaran bila
  kotak merah masih muat tanpa menutup label atau isi kontrol.

## Acceptance criteria tambahan — langkah Pengajuan Lembur 3–4

- Langkah 3 memakai satu capture detail pengajuan yang menandai ringkasan durasi/status,
  riwayat workflow, dan rincian realisasi pekerjaan dengan kotak merah.
- Langkah 4 memakai satu capture halaman daftar saat menu aksi pada salah satu baris
  tabel sedang terbuka; kotak merah menandai baris dan dropdown menu aksi.
- Baris contoh pada langkah 4 berstatus Disetujui HR dan sudah dicatat ke penggajian.
- Pemetaan langkah 3–4 menggantikan capture generik sebelumnya agar capture filter atau
  tabel ringkasan lama tidak ikut tampil pada langkah tersebut.
- Capture diambil melalui MCP pada akun uji yang memiliki daftar pengajuan, identitas
  karyawan dan nomor pengajuan disamarkan, serta tidak memilih aksi atau mengubah data.

## Acceptance criteria tambahan — capture tutorial pengajuan lembur

- Langkah 5 menggunakan capture form yang diambil dengan akun Jhon Doe; rincian tanggal,
  jam, dan jenis hari serta panel informasi karyawan/Atasan/HR ditandai dengan kotak merah.
- Langkah 5 hanya menyebut kontrol yang benar-benar tersedia: form tidak memiliki
  konfirmasi bertugas hari libur atau angka durasi langsung sebelum pengajuan dikirim.
- Langkah 8 memakai capture detail approval aktual saat pengajuan menunggu Atasan;
  capture menandai ringkasan dan rincian pengajuan serta panel keputusan dengan kotak merah.
- Langkah 9 memakai akun HR untuk membuka detail pengajuan yang berstatus menunggu HR;
  capture menandai isi pengajuan dan panel keputusan dengan kotak merah.
- Langkah 10 tidak menampilkan capture.
- Capture menggunakan label identitas contoh, diambil melalui MCP, dan tidak mengirim
  keputusan approval atau mengubah data pengajuan.

## Acceptance criteria tambahan — capture jenis revisi

- Pada topik Detail Persetujuan, bagian “Jenis revisi dan dampaknya” memuat
  capture dialog pemilihan jenis revisi yang diambil dari aplikasi aktif melalui MCP.
- Capture memperlihatkan pilihan jenis revisi dan catatan wajib tanpa mengirim
  keputusan atau mengubah pengajuan.
- Capture ditempatkan dalam disclosure yang tertutup secara default dan memiliki
  teks alternatif serta keterangan yang menjelaskan konteksnya.
- Capture topik Penggajian lembur berasal dari tampilan web mode Tabel dan tidak
  menampilkan panel pengumuman.
- Langkah yang menyebut tombol atau opsi tampilan penting menampilkan crop kontrol
  terkait di samping uraian langkah, tanpa menggantikan penjelasan teks.
- Crop kontrol diambil dari halaman aplikasi melalui MCP, dibuat kecil, diberi
  keterangan dan teks alternatif, serta tidak mengeksekusi aksi transaksional.
- Capture langkah bersifat selektif: tampilkan ketika gambar membantu mengenali
  kontrol, field, atau status yang sedang dijelaskan. Langkah navigasi/narasi yang
  tidak memerlukan gambar boleh tampil tanpa crop. Pemetaan ditentukan menurut halaman
  dan urutan langkah agar frasa mirip tidak memasang kontrol dari fitur lain.
- Crop untuk tombol harus berasal dari tombol yang dimaksud; crop untuk langkah
  pemeriksaan/isi form harus menunjukkan bagian terkait. Semua crop inline memakai
  bingkai 84 × 36px, teks alternatif, dan tooltip.
- Crop langkah dapat diklik atau diaktifkan dengan keyboard untuk membuka satu
  lightbox global yang menampilkan capture lebih besar. Lightbox menyediakan zoom
  in, zoom out, reset, tombol tutup, penutupan dengan Escape/backdrop, dan mengembalikan
  fokus ke crop pemicu.
- Setiap preview tangkapan layar pada disclosure (termasuk gambar pemilihan revisi)
  memiliki tombol “Lihat gambar” yang membuka aset terkait melalui lightbox global.
- Tombol “Lihat gambar” berada di luar disclosure, tepat di bawah panel; preview
  tetap berada di dalam panel dan tertutup bersama disclosure.
- Capture ringkasan informasi karyawan/alur approval pada form cuti/sakit, lembur,
  dan reimbursement harus diambil setelah accordion dibuka, termasuk informasi
  atasan dan approver yang ditampilkan oleh akun uji.
- Crop navigasi menu harus diambil dari grup/parent menu bila tersedia, bukan hanya
  teks item terisolasi. Halaman yang dicontohkan harus aktif agar item target tampak
  tersorot; picker modul juga menampilkan modul aktif.
- Topik Ajukan cuti menjelaskan alur pemohon → Atasan → HR hingga status Disetujui,
  termasuk dampak Simpan draft, Tolak, Minta revisi, dan pengiriman ulang.
- Topik Ajukan lembur menjelaskan alur pemohon → Atasan → HR, pemeriksaan durasi yang
  diakui, keputusan akhir, revisi/penolakan, serta pemisahan pencatatan payroll.
- Topik Ajukan reimbursement menjelaskan alur pemohon → Atasan → Finance → Approver
  final bila ambang perusahaan terpenuhi, serta membedakan approval selesai dari
  pembayaran.
- Setiap tahap tutorial pengajuan memiliki capture yang cocok untuk form, antrean,
  keputusan, atau status riwayat. Capture diambil melalui MCP; tidak perlu mengirim
  pengajuan atau membuat perubahan keputusan hanya untuk mengambil gambar.
- Langkah pertama Tutorial Cuti & Sakit menampilkan dua crop berbeda: submenu
  Manajemen Kehadiran dengan Cuti & Sakit aktif dan tombol Ajukan pada daftar.
- Langkah membuka antrean approval Atasan menampilkan navigasi Approval Pengajuan
  lebih dahulu, lalu capture antrean dengan baris pengajuan yang tersedia; jangan
  gunakan crop empty state.
- Capture antrean approval Atasan harus menampilkan seluruh kolom Aksi beserta
  tombol Detail, Setujui, Tolak, dan Minta revisi tanpa terpotong pada tepi gambar.
  Gambar populasi yang dipakai tutorial diperiksa utuh sebelum dipetakan ke langkah.
- Langkah keputusan Atasan pada Tutorial Cuti & Sakit menampilkan satu capture
  Detail pengajuan yang memuat ketiga tombol Setujui, Tolak, dan Minta revisi
  sekaligus; jangan tampilkan tiga crop tombol terpisah pada langkah tersebut.
- Langkah keputusan HR pada Tutorial Cuti & Sakit hanya menampilkan satu capture
  Detail pengajuan pada tahap HR dengan tombol Setujui, Tolak, dan Minta revisi;
  jangan sertakan capture navigasi atau crop tombol lain pada langkah itu.
- Langkah 10 yang menjelaskan pemantauan hasil akhir dan pengiriman ulang tidak
  menampilkan capture crop; uraian teksnya sudah cukup.
- Langkah kedua topik Daftar Cuti & Sakit hanya menampilkan satu capture daftar
  dengan pencarian nomor pengajuan terisi dan baris hasil yang sesuai; jangan
  tampilkan capture filter lembur atau crop filter terpisah.
- Langkah ketiga topik tersebut juga hanya menampilkan capture daftar hasil
  pencarian yang menyertakan baris permohonan dan tombol aksi untuk membuka detail;
  tombol aksi harus sudah diklik sehingga dropdown menu terlihat pada gambar yang
  sama; jangan tampilkan crop tombol aksi secara terpisah tanpa konteks baris.
- Semua capture panduan yang memperlihatkan popup menu aksi harus menyertakan
  baris data yang memicu menu, tombol aksi dalam keadaan aktif, dan dropdown menu
  terbuka pada satu gambar. Crop menu terisolasi tidak digunakan sebagai capture
  langkah untuk Company, Karyawan, Ringkasan Cuti, atau Persetujuan Saya.
- Langkah pertama topik Ringkasan Cuti Karyawan menampilkan satu capture layar
  penuh dengan dropdown pemilih modul terbuka. Kotak merah menandai pilihan HRIS,
  grup Manajemen Kehadiran, dan menu Ringkasan Cuti Karyawan.
- Semua langkah panduan yang menjelaskan navigasi ke halaman modul menampilkan
  satu capture halaman utuh dengan dropdown modul terbuka. Kotak merah menandai
  modul, grup navigasi perantara bila ada, dan menu tujuan yang dipilih. Untuk
  langkah yang sekaligus meminta memilih aksi utama pada halaman, capture turut
  menandai aksi tersebut. Pola ini berlaku untuk Company, HRIS, dan Pengaturan,
  termasuk Biodata, Karyawan, Cuti & Sakit, Ringkasan Cuti, Lembur, Persetujuan,
  Reimbursement, Penggajian, dan Hari Libur.
- Langkah pertama topik Ringkasan HRIS menampilkan capture satu halaman penuh
  dengan dropdown modul terbuka; kotak merah menandai HRIS dan Ringkasan.
- Semua langkah yang menjelaskan aksi Terapkan dan/atau Reset pada filter memakai
  satu crop gabungan Reset–Terapkan, bukan crop terpisah untuk masing-masing tombol.
- Langkah 3 pada topik Mulai dan login hanya menampilkan satu capture yang dicrop
  utuh pada panel formulir login, mencakup judul, field email dan kata sandi,
  opsi ingat perangkat, serta tombol Masuk ke Workspace. Tidak ada crop tombol
  login terpisah pada langkah ini.
- Langkah pertama topik Ringkasan Company memakai satu capture halaman penuh
  dengan dropdown modul terbuka; kotak merah menandai pilihan Company dan menu
  Ringkasan pada navigasi sisi.

## Acceptance criteria tambahan — form Tambah Hari Libur

- Capture langkah 3 menampilkan form Tambah Hari Libur aktual dengan satu kotak merah
  mengelilingi seluruh form.
- Capture diambil menggunakan akun HR, identitas pada header disamarkan, dan form
  tidak disimpan.

## Acceptance criteria tambahan — Pengajuan Reimbursement dan Cash Advance

- Langkah 2–6 menampilkan capture form aktual saat memakai akun Jhon Doe, dengan
  kotak merah pada cakupan/keterangan, rincian biaya, bukti, total/alur persetujuan,
  dan tombol kirim sesuai langkah.
- Langkah 7 menampilkan detail reimbursement aktif tahap Atasan dengan tombol
  Setujui, Tolak, dan Minta revisi dalam satu panel yang diberi kotak merah.
- Langkah 8 menampilkan detail reimbursement aktif tahap Finance dengan tiga
  tombol keputusan yang sama dalam satu panel berkotak merah.
- Langkah 9 menampilkan detail reimbursement aktif tahap Approver final dengan
  tiga tombol keputusan; capture tidak mengirim keputusan final.
- Langkah 10 tidak menampilkan capture.
- Identitas pada capture disamarkan. Dummy reimbursement hanya dipakai untuk
  menghasilkan detail ketiga tahap dan dibiarkan menunggu approval final.

## Acceptance criteria tambahan — Capture halaman Finance dan Persetujuan

- Langkah 7–9 Tutorial Reimbursement masing-masing menampilkan dua capture;
  capture pertama memperlihatkan navigasi HRIS → Approval Pengajuan dan capture
  kedua detail keputusan pada tahap Atasan, Finance, atau Approver final.
- Capture terakhir pada langkah penyimpanan Pengaturan HRIS hanya tampil satu kali.
- Langkah 2–5 Penggajian lembur memakai capture akun approval Finance dengan
  periode serta baris pengajuan terisi.
- Langkah 3–4 Daftar Reimbursement memakai akun Jhon Doe dan klaim yang berstatus
  Disetujui serta Dibayar; langkah terakhir Ajukan hanya menampilkan satu capture.
- Semua langkah Daftar Persetujuan, Detail Persetujuan, dan Persetujuan Saya
  memakai data antrean/riwayat yang terisi saat capture akun Atasan; tidak ada
  capture tabel kosong. Dialog revisi hanya dibuka untuk capture dan tidak dikirim.
- Menu Keuangan memuat panduan Ringkasan Reimbursement dengan capture akun
  approval Finance yang menunjukkan metrik, filter, baris data, dan detail.
- Langkah 5 memiliki dua capture: daftar dengan menu aksi terbuka untuk pengajuan
  Disetujui dan Menunggu pembayaran, lalu detail pengajuan yang sama.
- Capture detail langkah 5 dapat dibuka oleh akun approval Finance dan tidak
  menampilkan halaman 403.

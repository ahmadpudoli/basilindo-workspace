# Requirement Reimbursement HRIS

Status: implementasi fase awal

## Tujuan

Menyediakan pengajuan reimbursement berbasis rincian biaya dengan approval
berjenjang sesuai scope perusahaan dan proses pembayaran terpisah oleh Finance.

## Acceptance criteria daftar klaim

- Daftar kerja klaim pribadi menjalankan pencarian, filter, Reset, sorting, perubahan jumlah baris, dan pagination melalui AJAX tanpa reload halaman; request `partial=1` menjaga scope pemohon dan hanya mengembalikan isi tabel beserta pagination untuk tab aktif.
- Pada tab Reimbursement, KPI dihitung ulang dari filter server-side yang sama dan diperbarui bersama respons tabel AJAX tanpa reload halaman.
- Pencarian/filter baru dijalankan setelah `Terapkan` atau Enter. Reset segera memuat data melalui AJAX serta mengembalikan field ke default, termasuk tab aktif, periode bulan berjalan, jumlah baris 10, sorting, dan label multiselect.
- Filter Jenis pengajuan hanya tampil pada tab Semua; tab Reimbursement dan Cash Advance sudah membatasi jenisnya sehingga filter tersebut disembunyikan, sementara nilai tab dipertahankan saat Terapkan, Reset, dan pagination.
- Menu dropdown pencarian kategori/status pada panel filter harus tampil utuh di atas kartu tabel, tanpa terpotong oleh overflow panel.
- Pada tab Reimbursement pada desktop lebar, Nama / nomor mendapat kolom lebih lebar; Periode dari dan Periode sampai berada di baris kedua dengan lebar yang sama dan ringkas, bersama pilihan jumlah baris yang lebarnya proporsional.
- Loading dan error ditampilkan di area tabel selama request; query string dan riwayat browser tetap mengikuti filter dan halaman aktif, dengan GET penuh sebagai fallback.
- Daftar kerja `/workspace/hris/claims` dan tab Semua/Reimbursement/Cash Advance hanya menampilkan klaim milik pengguna login (requester atau karyawan yang terhubung ke akun); draft yang dibuat pengguna sendiri juga tetap terlihat. Hak akses scope perusahaan tidak memperluas daftar pribadi ini.
- Menu aksi daftar klaim memakai dropdown tabel global yang sama pada render awal dan setiap respons AJAX. Klaim reimbursement berstatus `approved` dengan persetujuan Finance menampilkan aksi Cetak dokumen hanya jika policy `print` mengizinkan pengguna.
- Daftar kerja tidak boleh menyisipkan ulang tombol/menu aksi melalui JavaScript setelah Blade merendernya; setiap baris memiliki tepat satu tombol pemicu aksi.
- Tabel daftar pribadi membagi lebar kolom untuk delapan kolomnya, memberi ruang minimum terpisah pada Status pengajuan dan Status pembayaran, serta membungkus badge status panjang agar tidak memasuki kolom tetangga; layar sempit memakai scroll horizontal.
- Tabel ringkasan perusahaan memberi lebar minimum yang cukup pada Status pengajuan dan Status pembayaran agar label panjang tidak terpotong per suku kata; lebar kolom lain tetap dijaga dan tabel dapat digeser horizontal pada layar sempit.
- Baris berstatus Draft pada daftar pribadi menampilkan aksi Edit draft dan Hapus draft di dalam menu aksi baris; backend tetap membatasi kedua aksi pada draft yang boleh diubah pemohon.
- Saat aksi Hapus draft dipilih, menu dropdown ditutup sebelum dialog konfirmasi global ditampilkan agar tidak tertinggal di belakang popup.
- Setelah draft klaim berhasil dihapus dari daftar, aksi AJAX mengarahkan kembali ke daftar dan menampilkan satu notifikasi sukses global di bawah header; jika gagal, pesan error ditampilkan.
- Tab Reimbursement menampilkan panel KPI compact satu panel seperti daftar lembur: total pengajuan, disetujui beserta nominalnya, dalam proses, ditolak, dan draft. Agregasi mengikuti filter daftar aktif serta scope data pemohon; cash advance tidak masuk hitungan.
- `status` hanya menyimpan status pengajuan/approval. `payment_status` terpisah dan bernilai `null` sebelum approval selesai; setelah status pengajuan menjadi `approved`, status pembayaran otomatis menjadi `pending_payment`, lalu berubah menjadi `paid` setelah Finance mencatat pembayaran. Pengajuan tetap `approved` setelah dibayar; tidak ada transisi reimbursement ke `completed`.
- Daftar dan ringkasan menyediakan kolom Status pengajuan dan Status pembayaran, serta filter mandiri untuk keduanya. Status pembayaran hanya berlaku untuk Reimbursement; opsi `Belum ada` menyaring nilai `null`.
- Untuk klaim berstatus `rejected`, daftar pribadi dan ringkasan menampilkan tanggal penolakan dari event approval `reject` di bawah badge status; event penolakan dimuat bersama daftar untuk menghindari query per baris.
- Panel KPI reimbursement mobile memakai komponen global `workspace-mobile-kpi-panel`, dapat diciutkan/dibuka dan tertutup secara default; desktop menampilkan panel tanpa kontrol tambahan.
- Panel KPI tab Reimbursement memakai bingkai collapsible, header, dan padding mobile yang sama dengan KPI ringkasan reimbursement.
- Panel KPI memakai tinggi compact dan filter daftar pada desktop lebar menjaga label floating serta seluruh kontrol tetap terlihat di dalam panel.
- Semua panel filter HRIS memakai class global `workspace-list-filter-form`; padding 17px vertikal dan 16px horizontal diterapkan pada baris konten secara konsisten agar label floating tidak terpotong dan gutter Bootstrap tidak menggandakan jarak.
- Daftar claim pribadi Semua dan Reimbursement menyediakan pencarian server-side berdasarkan nama karyawan dan nomor pengajuan; keyword bekerja bersama filter lain dan dipertahankan melalui pagination.
- Pemohon dapat membuka detail klaim miliknya sendiri meskipun perusahaan klaim tidak termasuk scope perusahaan yang diberikan lewat role; akses data pengguna lain tetap mengikuti policy dan scope yang berlaku.
- Halaman ringkasan reimbursement/cash advance tetap menjadi laporan berbasis scope perusahaan dan terpisah dari daftar kerja pribadi.
- Ringkasan reimbursement/cash advance tidak menampilkan panel ikhtisar terpisah; gradasi visual diterapkan pada panel KPI agar tata letak lebih compact.
- Panel KPI ringkasan reimbursement/cash advance menggunakan class global bersama dengan halaman cuti dan lembur, termasuk varian empat metrik responsif.
- Nomor pengajuan pada tabel ringkasan menggunakan gaya monospace seperti tabel Ringkasan Cuti Karyawan; isi tabel membungkus teks di dalam kolom agar tidak menimpa kolom tetangga.
- Route detail dari menu Reimbursement & Cash Advance hanya dapat dibuka pemilik/pemohon klaim; akses `view_any_claim` tidak memperluas akses detail pribadi.
- Route detail dari Ringkasan Reimbursement/Cash Advance terpisah dan hanya dapat dibuka pengguna dengan izin ringkasan yang sesuai atau `view_any_claim`, dengan pemeriksaan scope perusahaan dan tanpa akses draft.
- Detail yang dibuka dari Ringkasan Reimbursement memakai route terpisah dengan tampilan Blade yang sama, mempertahankan menu ringkasan aktif dan mengembalikan pengguna ke ringkasan beserta filter sebelumnya; otorisasi tetap memeriksa pemilik atau permission ringkasan dan scope perusahaan.
- Tombol `Buat Pengajuan` menyediakan pilihan terpisah untuk Reimbursement dan Cash Advance. Reimbursement membuka form yang tersedia; Cash Advance membuka halaman terpisah yang menjelaskan form belum tersedia sampai workflow-nya diimplementasikan.
- Dropdown `Buat Pengajuan` menampilkan kedua tipe sebagai pilihan yang mudah dibedakan, dengan ikon berwarna, deskripsi singkat, hover/focus state, dan tata letak yang tetap nyaman pada layar kecil.
- Pemilihan tipe tidak mengubah permission saat ini; permission dan workflow Cash Advance dapat dipisahkan saat fitur pengajuan Cash Advance dibangun.
- Pada viewport desktop lebar (minimal 1200 px), filter utama tersusun rapi di baris pertama; periode, jumlah baris, dan aksi Reset/Terapkan berada pada baris kedua.
- Filter daftar klaim pribadi pada desktop lebar menata pencarian, jenis, status pengajuan, status pembayaran, dan kategori dalam satu baris; periode, jumlah baris, dan aksi berada rapi pada baris kedua tanpa kontrol yang tersisa sendirian.
- Lebar kolom mengikuti isi: pilihan kategori/status dan rentang tanggal tetap mudah digunakan, sementara jumlah baris dan aksi tidak mengambil ruang berlebih.
- Pada viewport yang lebih kecil, filter tetap membungkus secara responsif dan ringkasan klaim tidak terpengaruh.
- Kolom Kategori pada tabel daftar dibatasi sekitar 19% lebar tabel (maksimum 290 px) dan badge kategori membungkus; tabel tetap dapat digeser horizontal pada viewport sempit.
- Kolom Status dibatasi sekitar 17% (maksimum 275 px) dan ruang tersisa dialokasikan ke kolom Aksi agar beberapa tombol tidak bertumpuk.
- Tombol dalam kolom Aksi selalu satu baris; kolom memakai seperempat lebar tabel dan lebar minimum 360 px agar tombol rata kanan memiliki ruang yang cukup.
- Semua tombol per baris, termasuk Edit/Hapus draft yang dirender dinamis, berada dalam satu flex container sehingga aturan sebaris dan jarak vertikal konsisten.

## Acceptance criteria persetujuan klaim

- Kolom Tanggal pengajuan pada antrean approval reimbursement menampilkan jumlah rincian serta rentang tanggal nota (`receipt_date`) dari rincian biaya aktif, bukan teks generik; rincian dimuat eager load dan tanggal yang sama diringkas satu kali.
- Panel detail klaim menonjolkan keperluan, jenis pengajuan, cakupan, referensi project/nomor PO bila relevan, kategori, total, serta daftar rincian biaya.
- Informasi konteks klaim disajikan compact tanpa kartu terpisah per field; keperluan tetap mudah ditemukan.
- Bukti nota per rincian dibuka dalam modal berjudul “Preview Bukti Dokumen”, dengan informasi rincian di panel kiri dan viewer file di panel kanan.
- Pada detail persetujuan, setiap rincian biaya dengan bukti hanya menampilkan satu tombol Preview; dialog menampilkan tab Lampiran 1–3 sesuai jumlah bukti dan setiap pergantian tab memperlihatkan indikator pemuatan pada panel viewer sampai file selesai dimuat.
- Popup preview bukti pada detail approval memakai susunan, judul, tab berikon, panel rincian, viewer, dan kontrol zoom yang sama dengan popup detail reimbursement.
- Pada form reimbursement, tombol pilih file pada panel Lampiran-N dapat mengganti file di panel tersebut; pergantian mempertahankan batas maksimum tiga bukti per rincian dan tidak menghitung file lama sebagai slot tambahan.
- Pemilih file reimbursement berfungsi konsisten pada Firefox dan Chrome dengan API pemilih native dan fallback kompatibel.
- Thumbnail bukti gambar maupun PDF selalu berada di sisi kiri baris preview, sebelum nama file dan tombol aksi, termasuk ketika render thumbnail PDF selesai secara asynchronous.
- Preview tetap memakai endpoint streaming privat yang memeriksa keterkaitan rincian dengan klaim dan kewenangan pemohon/approver; modal menyesuaikan layar kecil.
- Preview foto menyediakan kontrol zoom in, zoom out, dan sesuaikan pada form pengajuan/edit serta halaman detail; kontrol hanya tampil untuk gambar, bukan PDF.
- Halaman detail approval reimbursement menampilkan accordion riwayat/timeline tepat di bawah Rincian biaya dengan kondisi awal tertutup. Timeline tampil bagi setiap pengguna yang lolos otorisasi halaman detail persetujuan; tidak ada permission audit tambahan untuk menampilkannya.
- Header timeline memakai ikon dan tata letak compact dengan latar gradasi yang halus.
- Preview bukti gambar pada detail persetujuan (termasuk tahap Finance) menyediakan zoom in, zoom out, dan sesuaikan; kontrol tidak muncul untuk PDF.
- Timestamp approval event disimpan konsisten dalam UTC dan dikonversi ke zona waktu aplikasi saat dibaca, agar urutan kronologis timeline akurat.
- Halaman detail approval reimbursement tidak menampilkan bagian Dokumen pendukung umum; bukti hanya ditampilkan per rincian biaya.
- Atasan pada tahap `pending_manager`, approver Finance pada tahap `pending_finance`, dan Approver final pada tahap `pending_final` dapat meminta revisi dengan catatan wajib dan tipe `substantive` atau `administrative`.
- Revisi substansi dari tahap mana pun kembali ke approval Atasan, lalu Finance dan Approver final sesuai ambang; revisi administrasi kembali ke tahap yang meminta revisi (Atasan, Finance, atau Approver final).
- Accordion pilihan revisi di tahap Approver final menjelaskan bahwa revisi substansi memulai ulang pemeriksaan Atasan/Finance, sementara revisi administrasi kembali langsung ke Approver final dengan approval Atasan/Finance tetap tercatat.
- Pemohon dapat mengubah header, rincian biaya, dan bukti lalu mengirim kembali claim yang sama dengan nomor pengajuan yang sama.
- Setelah pengiriman ulang revisi administrasi Approver final, status kembali ke `pending_final` dan Approver final menerima notifikasi; pengiriman ulang revisi substansi kembali ke `pending_manager`.
- Setiap pengiriman ulang menyimpan snapshot claim/rincian sebelumnya, mempertahankan approval event, dan tidak menghapus file bukti lama; rincian yang dikeluarkan dari pengajuan ditandai tidak aktif.
- Detail pengajuan menampilkan riwayat permintaan revisi, keputusan approval, pengiriman ulang, serta snapshot sebelum revisi.

Keputusan teknis lampiran: [Unggah bukti reimbursement](hris-reimbursement-attachment-upload-decision.md).

## Aturan bisnis

- Satu pengajuan memiliki satu perusahaan, satu karyawan, dan satu nomor pengajuan.
- Pada form self-service, karyawan selalu diambil dari employee yang terhubung ke
  akun login; user tidak memilih karyawan dari dropdown.
- Form menampilkan atasan langsung dan approver Finance perusahaan sebagai informasi
  jalur approval.
- Halaman pengajuan ini khusus untuk reimbursement; jenis pengajuan ditampilkan
  sebagai informasi tetap dan tidak dapat dipilih pengguna. Cash advance memiliki
  form dan alur pertanggungjawaban tersendiri pada fase berikutnya.
- Pengajuan reimbursement dapat memuat beberapa rincian biaya.
- Setiap rincian biaya wajib mencantumkan tanggal nota.
- Setiap rincian biaya wajib menyertakan minimal satu file bukti nota saat disimpan sebagai draft maupun dikirim; setiap panel lampiran yang ditampilkan harus terisi satu file atau dihapus. Pengguna dapat memilih file dari perangkat atau mengambil foto melalui kamera pada perangkat yang mendukung.
- Token unggahan sementara lampiran berisi ULID dan ekstensi file yang diizinkan; validasi klaim memeriksa ULID dan ekstensi token tersebut sebelum mengecek object sementara di storage.
- Form edit draft menampilkan bukti yang sudah tersimpan pada rincian yang sesuai, termasuk bukti legacy dari kolom `attachment_object_key`; input lama dari sesi tidak boleh menghilangkan metadata lampiran tersimpan kecuali pengguna memang menghapusnya. Preview dan penghapusan tetap tersedia.
- Semua gambar bukti dari kamera maupun galeri dioptimalkan di browser sebelum upload dengan batas dimensi bertahap hingga 1.600 px dan target ukuran sekitar 1,5 MB, menggunakan kompresi JPEG yang menjaga keterbacaan; PDF tidak diubah. Jika browser tidak mendukung pemrosesan atau hasilnya lebih besar, file asli tetap digunakan.
- Zoom 100% pada preview berarti Sesuaikan ke area viewer; kontrol zoom memperbesar gambar relatif terhadap ukuran pas layar dan area preview tetap dapat digeser.
- Bukti diunggah satu per satu setelah validasi client-side berhasil ke prefix private MinIO; setiap file maksimal 5 MB dan total seluruh bukti maksimal 50 MB per pengajuan.
- Object bukti permanen baru menggunakan prefix `hris/claim-reimbursement/{company_id}/{claim_id}/receipts/`; upload sementara dan thumbnail sementaranya menggunakan `temp/claim-reimbursement/{user_id}/`. Cleanup berkala menghapus file kedaluwarsa dari prefix sementara baru dan selama transisi juga dari prefix lama; object permanen lama tetap dapat dibaca dari object key tersimpan tanpa pemindahan massal.
- Preview bukti nota pada form edit draft menampilkan rincian biaya pada panel kiri dan gambar/PDF pada panel kanan dalam dialog yang sama; pada layar kecil panel ditumpuk agar tetap dapat digunakan.
- Halaman detail reimbursement menampilkan satu tombol Preview per rincian biaya. Dialog menampilkan tab Lampiran 1–3 di dalam panel viewer sesuai bukti yang tersedia; setiap tab memakai ikon gambar atau PDF sesuai MIME tanpa judul duplikat di atas viewer. Informasi rincian tetap di kiri dan file dimuat di viewer kanan.
- Saat tab lampiran diganti, panel viewer menampilkan indikator memuat sampai gambar/PDF selesai dimuat; indikator dapat dibaca oleh teknologi bantu dan dibersihkan ketika modal ditutup.
- Referensi opportunity menggunakan UUID CRM dengan panjang maksimum 36 karakter; validasi request dan kolom `claims.opportunity_id` harus kompatibel dengan UUID tersebut.
- Konteks pada detail reimbursement menampilkan client dari account opportunity atau client project, serta kontak opportunity jika tersedia.
- Route detail reimbursement tetap menandai menu sidebar “Reimbursement & Cash Advance” aktif dan membuka grup “Manajemen Claim”.
- Form edit dan pengajuan menampilkan pengingat yang menonjol di bawah accordion informasi karyawan/alur persetujuan agar bukti fisik disimpan dan diserahkan ke Finance pada akhir bulan pengajuan.
- Label status klaim `pending_manager` ditampilkan sebagai “Menunggu persetujuan atasan” dan `pending_finance` sebagai “Menunggu persetujuan Finance”; nilai status internal tetap.
- Daftar klaim menyediakan tombol Detail untuk setiap pengajuan yang dapat diakses pengguna, berdampingan dengan aksi status seperti pembayaran atau edit draft.
- Daftar pribadi Reimbursement & Cash Advance menampilkan kolom Nomor dengan elemen `<code>` seperti tabel Pengajuan Lembur; nomor kosong pada draft ditampilkan sebagai `—`, dan filter, sorting, aksi, serta pagination tetap berfungsi dengan kolom tambahan.
- Reimbursement menyediakan tombol Cetak pada daftar pribadi, ringkasan perusahaan, dan halaman detail hanya jika pengguna memiliki hak cetak (otomatis untuk pemilik/pemohon) dan pengajuan sudah melewati seluruh tahap approval. Jika approval final diwajibkan, status `pending_final` belum boleh dicetak; endpoint cetak dan endpoint pratinjau lampiran juga menolak akses pada status tersebut. Dokumen cetak memakai nama perusahaan sebagai kop, nomor pengajuan, status terkini, ringkasan, rincian biaya, total, dan waktu persetujuan Finance.
- Kop cetak reimbursement menampilkan logo perusahaan tersimpan di samping nama melalui endpoint logo privat yang memeriksa Company policy; jika logo belum tersedia, nama perusahaan tetap ditampilkan.
- Grup permission `Approval & ringkasan` menyediakan hak `print_hris_reimbursement`, `print_hris_cash_advance`, `print_hris_overtime`, dan `print_hris_leave`, yang ditampilkan sebagai identifier teknis konsisten dengan permission lain seperti `view_hris_approvals`. Hak print mengatur visibilitas tombol dan akses endpoint bagi non-pemilik dalam scope perusahaan; pemilik/pemohon tetap otomatis boleh mencetak tanpa permission print. Permission Cash Advance, Lembur, dan Cuti disediakan untuk alur cetak masing-masing.
- Permission cetak tidak diberikan otomatis ke role `admin` atau `hris_admin`; akses non-pemilik, termasuk `super_admin`, hanya tersedia bila permission jenis pengajuan diberikan eksplisit dan pengguna berada dalam scope perusahaan. Pemilik/pemohon tetap otomatis dapat mencetak pengajuan miliknya. Draft tidak dapat dicetak.
- Dokumen cetak menampilkan tanggal pengajuan pertama (tetap setelah revisi), tanda centang hijau dan keterangan dokumen diajukan pada blok tanda tangan Pemohon, serta nama approver Atasan dan Finance beserta waktu persetujuan dan tanda centang hijau pada blok persetujuan yang sudah diberikan.
- Blok tanda tangan cetak menggunakan baris layout tetap untuk judul, status, ruang tanda tangan, nama, dan waktu; posisi garis, nama, dan waktu Pemohon serta approver sejajar tepat.
- Baris centang/status pada seluruh blok tanda tangan rata kiri terhadap area ruang tanda tangan dan berada di tengah secara vertikal; garis, nama, dan waktu tetap sejajar.
- Nama dan waktu approver hanya ditampilkan pada blok persetujuan footer agar tidak berulang pada ringkasan; footer juga menyediakan ruang tanda tangan pemohon beserta nama dan waktu pengajuan.
- Nama perusahaan hanya tampil pada kop dokumen dan tidak diulang dalam ringkasan.
- Tabel `hris_claims` menyimpan `submitted_at`; migration mengisi pengajuan lama non-draft dari `created_at` dan tidak mengubah waktu tersebut saat revisi.
- Route cetak memakai policy `view` klaim yang sama dan hanya menyajikan reimbursement yang telah melewati seluruh approval (`status=approved`); status `pending_final` ditolak sampai approver final memutuskan. Status pembayaran tidak mengubah kelayakan cetak. Halaman menyediakan dialog cetak browser dan format ramah kertas.
- Pratinjau dan hasil cetak klaim memakai ukuran A4; lampiran gambar mengalir secara proporsional dengan batas tinggi 90 mm dan dapat berbagi halaman agar hemat kertas.
- PDF reimbursement dirender sebagai halaman individual melalui PDF.js lokal: setiap halaman dokumen menjadi satu lembar A4 baru, tanpa menyematkan PDF viewer. Sumber file tetap endpoint privat terotorisasi dan tombol cetak menunggu seluruh halaman selesai dirender.
- Tinggi setiap lembar PDF cetak harus sama dengan area konten A4 setelah margin halaman, agar page break tidak menghasilkan halaman kosong tambahan.
- Lembar PDF menjadi elemen halaman mandiri dan tidak bersarang di dalam wadah halaman lampiran lain, sehingga pemisah halaman tidak menggandakan halaman kosong.
- Lampiran gambar mengalir berurutan dan berbagi ruang pada halaman A4 yang sama bila masih cukup; tiap gambar tidak dipaksa memulai halaman baru.
- Lampiran gambar berurutan ditampilkan di dalam satu lembar preview bersama yang sama seperti hasil cetak; rangkaian PDF tetap menjadi lembar terpisah.
- Token unggahan sementara terikat pada pengguna dan hanya dapat dipakai untuk pengajuan miliknya; setelah disimpan, object disalin ke prefix permanen klaim dan file temporary dihapus.
- Temporary proof uploads memakai TTL 30 menit dan dibersihkan oleh scheduler setiap 10 menit.
- Total pengajuan dihitung dari rincian biaya di server, bukan dari input total manual.
- Nominal pada tiap rincian menerima angka maksimal dua desimal dan ditampilkan dalam format lokal Indonesia, misalnya `1.234,56`; server menormalkan nilai sebelum validasi.
- Referensi nota bersifat opsional, menampilkan label Opsional, dan memberi contoh nomor nota pada placeholder.
- Aksi Simpan draft menyimpan status `draft`, sedangkan hanya aksi Kirim pengajuan yang berpindah ke `pending_manager`; pilihan aksi harus tetap terkirim saat unggah bukti dilakukan lebih dahulu.
- Setelah Simpan draft pada form baru, pemohon diarahkan ke halaman edit draft yang baru dibuat; menyimpan ulang draft pada halaman edit tetap di halaman tersebut dan menampilkan pesan keberhasilan pada form.
- Pesan status pada form reimbursement hanya tampil sekali di dalam form, tanpa duplikasi pada banner global halaman.
- Tabel daftar klaim menggunakan ruang kolom aksi yang ringkas agar badge status panjang tetap tampil satu baris.
- Rincian biaya menggunakan panel accordion yang dapat dibuka dan ditutup secara mandiri: rincian pertama terbuka saat form dimuat, panel lain menampilkan ringkasan tanggal nota, kategori, nominal, dan status bukti ketika ditutup, serta validasi otomatis membuka rincian yang perlu diperbaiki tanpa menutup panel lain.
- Header rincian dan kontrol bukti memakai jarak yang cukup, tombol bergaya lembut dengan ikon tindakan, serta indikator fokus yang tetap terlihat.
- Draft dapat dibuka pada halaman detail, diedit kembali, atau dihapus oleh pemohon.
- Simpan draft dan Kirim pengajuan menampilkan indikator loading selama unggah bukti dan pengiriman form berlangsung.
- Alur dasar reimbursement adalah Atasan -> Finance -> (Approver final bila threshold berlaku) -> status pengajuan `approved`; setelah approval lengkap status pembayaran otomatis menjadi `pending_payment`, lalu Finance mencatat `paid`. Status pengajuan tetap `approved` setelah pembayaran.
- Approval tambahan dapat diarahkan ke approver final berdasarkan threshold nominal yang aktif pada perusahaan pengajuan.
- Form konfigurasi workflow claim menyediakan accordion informasi ringkas yang menjelaskan perbedaan tugas Finance dan Approver final serta hubungan tahap final dengan ambang nominal perusahaan.
- Jika threshold tambahan tidak dikonfigurasi, pengajuan tidak memiliki tahap approval tambahan.
- Jika threshold terpenuhi tetapi approver final tidak dikonfigurasi, pengajuan ditolak pada boundary dan tidak boleh melewati approval.
- Metode pembayaran hanya dapat dicatat oleh Finance setelah seluruh approval selesai.
- Semua query, approval, dan pembayaran wajib menggunakan company scope pengajuan.
- Pengajuan cash advance tetap dapat masuk tahap pertanggungjawaban setelah pencairan.

## Field fase pertama

Header: nomor pengajuan, jenis reimbursement (informasi tetap), karyawan, perusahaan,
project, client, PO number (khusus keperluan project/client), tujuan/keterangan.

Rincian: tanggal nota wajib, tanggal kegiatan opsional, kategori pilihan dari master,
deskripsi, mata uang, nominal, referensi nota opsional, dan 1–3 file bukti.

Pembayaran: metode pembayaran, penerima, bank, nomor rekening, tanggal pembayaran,
nominal dibayar, referensi pembayaran, dan bukti pembayaran.

- Metode transfer memakai rekening reimbursement aktif pada data karyawan dan mengambil snapshot pemilik, bank, serta nomor rekening saat pembayaran dicatat; transfer ditolak bila rekening aktif belum tersedia.
- Status rekening aktif pada popup pembayaran dibaca dari metadata tombol pembayaran yang tetap tersedia setelah dropdown aksi dipindahkan ke `body`; tombol tersebut hanya tersedia untuk pemegang permission proses pembayaran dan menampilkan nomor lengkap untuk keperluan transfer. Nomor rekening tidak ditanam pada baris tabel umum.
- Metode tunai menetapkan penerima otomatis ke nama pemohon/karyawan.
- Metode kas kecil menetapkan penerima otomatis ke nama pemohon/karyawan dan mewajibkan sumber kas kecil berupa teks bebas (maksimum 150 karakter). Nilai sumber disimpan sebagai informasi transaksi; sistem belum mencatat saldo atau mutasi petty cash.
- Detail reimbursement dari halaman ringkasan menampilkan informasi pembayaran yang telah dicatat hanya kepada `process_hris_payment` atau `super_admin`; metode, penerima, snapshot bank/rekening transfer, sumber kas kecil, nominal, tanggal, referensi, dan status bukti mengikuti metode yang digunakan.
- Panel informasi pembayaran di detail reimbursement memakai gaya ringkasan compact dengan aksen warna lembut dan separator tipis; setiap field tidak dibungkus kotak individual.

## Acceptance criteria

- User dapat membuat reimbursement dengan minimal satu rincian biaya.
- Submit reimbursement/Cash Advance dan penyimpanan draft lewat AJAX memakai kontrak `redirect_url` yang sama pada controller serta handler form; pesan sukses dibawa satu kali ke halaman tujuan dan dirender di browser, sedangkan validasi/gagal jaringan menampilkan pesan error pada form.
- Tanggal nota wajib diisi pada setiap rincian dan divalidasi di browser serta server.
- Picker tanggal nota dan kegiatan harus bisa dibuka pada setiap rincian, termasuk rincian yang ditambahkan secara dinamis dan diklon dari form yang sudah di-enhance, pada browser desktop dan mobile; setiap clone diinisialisasi ulang dengan picker kalender kustom dan handler-nya.
- Setiap rincian meminta minimal satu dan maksimal tiga bukti nota; mobile menyediakan aksi pilih file dan ambil foto.
- Area bukti tiap rincian menampilkan panel Lampiran-1 dan tombol “Tambah lampiran” untuk menambah panel hingga Lampiran-3; tombol pilih file dan kamera pada setiap panel harus mengarah ke panel tersebut dan menampilkan file yang dipilih di panel yang sama, dengan batas total tiga file per rincian.
- Handler pemilihan lampiran harus tetap aktif pada rincian biaya yang ditambahkan secara dinamis setelah form dimuat; unggahan pada panel tambahan di rincian kedua dan seterusnya harus tersimpan dengan indeks rincian yang tepat dan menampilkan thumbnail/nama file pada panel tujuan.
- Panel lampiran yang baru ditambahkan mulai dalam keadaan collapsed dan menyediakan tombol expand/collapse yang bisa diakses dengan keyboard.
- File bukti disimpan sebagai baris one-to-many pada `claim_expense_attachments` yang menunjuk `claim_expense_items`; metadata object berada di database HRIS dan binary tetap di MinIO private. Hindari tiga kolom file tetap dan tabel generic-polymorphic untuk fase ini.
- Pemohon dapat menambah, menghapus, dan mempratinjau tiap bukti secara mandiri pada create/edit draft; bukti tersimpan hanya dapat dibaca melalui endpoint privat terotorisasi. Perubahan pada claim yang sudah masuk workflow mempertahankan metadata bukti lama dalam snapshot revisi.
- Setiap bukti tampil pada panel `Lampiran-N` tersendiri dengan struktur, kontrol pilih file/kamera, expandable, thumbnail gambar atau halaman pertama PDF, preview, dan hapus yang konsisten dengan form create; bukti tersimpan memiliki aksi preview. Thumbnail PDF dibuat satu kali saat upload dan disimpan di storage privat bersama metadata lampiran agar form edit tidak mengunduh dan merender ulang PDF. PDF lama tanpa thumbnail dibuat dan disimpan satu kali saat pertama kali ditampilkan. Jumlah panel mengikuti file tersimpan dan maksimal tiga per rincian. Prefix nama file yang dihasilkan adalah `lampiran`, bukan `bukti-nota`.
- Migration membuat tabel bukti secara incremental dan membackfill object key lama menjadi satu record bukti per rincian tanpa menghapus kolom kompatibilitas atau binary lama.
- Snapshot revisi klaim memuat daftar bukti dan metadata per rincian; bukti yang tidak lagi aktif tetap dipertahankan untuk riwayat.
- Berkas bukti hanya tersimpan di MinIO private dan dapat diunduh oleh pemohon, reviewer yang berwenang, atau pengguna dengan permission klaim dalam scope perusahaan.
- Setiap unggahan file di seluruh Workspace dibatasi maksimal 5 MB per file secara default, pada validasi browser dan middleware server; validasi fitur boleh menetapkan batas yang lebih rendah. Kegagalan unggah tidak mengirim file lain dalam batch yang sama, dan file temporary tertinggal dibersihkan setelah TTL.
- User tidak perlu memilih karyawan dan sistem menggunakan employee dari sesi login.
- Form menampilkan nama atasan dan Finance approver yang aktif dalam scope perusahaan.
- Form hanya menampilkan informasi tetap “Reimbursement” tanpa pilihan jenis pengajuan;
  informasi ini berada di panel kiri.
- Pilihan keperluan internal atau project/client tampil sebagai kartu pilihan yang jelas,
  responsif, dan menunjukkan pilihan aktif.
- Nomor PO hanya tampil dan dapat diisi ketika keperluan project atau client dipilih.
- Keterangan umum berada di panel kanan, tepat setelah pilihan keperluan.
- Keterangan umum bersifat opsional dan tetap kosong jika pemohon tidak mengisinya; sistem tidak menyalin deskripsi rincian pertama ke field ini.
- Kolom `purpose` pada tabel klaim mengizinkan `NULL` agar penyimpanan klaim sesuai sifat opsional Keterangan umum; migration incremental mempertahankan seluruh data lama.
- Field lokasi kegiatan tidak ditampilkan pada form.
- Server menolak nominal rincian nol/negatif dan menghitung total secara konsisten.
- User tidak dapat memilih karyawan di luar company scope.
- Khusus form pengajuan/revisi reimbursement, dropdown Project dan Opportunity
  mengabaikan company scope dan membership sehingga referensi lintas perusahaan
  tersedia. Permission lihat modul (`view_project` atau `view_crm_opportunity`)
  tetap diwajibkan.
- Validasi client-side memastikan tipe dan ID referensi dipilih dengan format yang
  benar. Server memverifikasi keberadaan record dan permission lihat tanpa menolak
  referensi karena company scope; pengecualian ini tidak mengubah scope modul lain.
- Pengajuan baru masuk `pending_manager`, bukan `submitted`.
- Approval atasan mengubah status menjadi `pending_finance`; bila meminta revisi, pemohon dapat memperbaiki pengajuan dan mengirim ulang sesuai tipe revisi.
- Approval Finance mengubah status menjadi `approved` jika tidak ada threshold final.
- Approval Finance mengubah status menjadi `pending_final` jika threshold aktif terpenuhi.
- Admin dapat memahami bahwa Finance memeriksa claim setelah Atasan, sedangkan Approver final memberi persetujuan tambahan setelah Finance untuk nominal yang memenuhi ambang.
- Pengajuan dengan threshold terpenuhi tanpa approver final aktif tidak dapat disetujui.
- Approver final yang bukan konfigurasi perusahaan tidak dapat memproses pengajuan.
- Sebelum approval lengkap, `payment_status` harus tetap `null`; setelah approval final, sistem mengubahnya menjadi `pending_payment`.
- Finance dapat mencatat pembayaran hanya ketika status pengajuan `approved` dan status pembayaran `pending_payment`.
- Setelah pembayaran valid dicatat, hanya `payment_status` yang berubah menjadi `paid`; `status` pengajuan tetap `approved` dan tidak ada aksi Tandai selesai.
- Aksi approval dan pembayaran mencatat approval/audit event tanpa menyimpan isi dokumen sensitif di log.
- Form memiliki validasi, empty state, dan pesan error yang dapat dibaca.
- Pada halaman edit draft, setiap bukti tersimpan untuk rincian biaya harus tampil pada panel `Lampiran-N` tersendiri yang konsisten dengan form create, lengkap dengan thumbnail gambar atau halaman pertama PDF yang dibaca dari object thumbnail privat tersimpan, aksi pilih file/kamera yang berfungsi pada setiap panel, preview, dan hapus; PDF tersimpan tidak dirender ulang bila thumbnail sudah ada; nama file tidak menggunakan prefix `bukti-nota`; style global tidak boleh menyembunyikan bukti yang dirender server.
- Tombol pilih file memicu file picker secara konsisten pada Chrome dan Firefox; input file tetap aktif secara native meski tersembunyi secara visual, dan handler memakai `showPicker()` bila tersedia dengan fallback ke `click()`.
- Aksi Simpan draft dan Kirim pengajuan menjalankan validasi client-side sebelum form dikirim; server tetap memvalidasi ulang semua input pada kedua aksi.
- Simpan draft dengan lampiran tetap berstatus `draft`; hanya tombol Kirim pengajuan yang memulai approval `pending_manager`.
- Daftar klaim menyediakan detail, edit draft, dan hapus draft; halaman detail draft hanya dapat diakses pemohon atau super admin.
- Ikon pada menu aksi daftar klaim membedakan makna tindakan: Detail memakai ikon lihat, Edit draft memakai ikon edit, dan Hapus draft memakai ikon hapus dengan aksen merah.
- Aksi detail, edit, dan hapus draft hanya ditampilkan pada baris draft di daftar; tidak ada panel ringkasan draft terpisah di atas daftar.
- Saat mengirim draft, validasi client-side harus lolos sebelum dialog konfirmasi tampil; pengiriman baru dilakukan setelah pengguna menyetujui dialog.
- Simpan draft dan Kirim pengajuan menampilkan popup loading selama proses penyimpanan berlangsung.
- Simpan draft dan Kirim pengajuan mengirim request AJAX ke atribut `action` form meski tombol submit memakai field bernama `action`. Jika validasi client/server gagal, form tetap berada di halaman dan menampilkan panel pesan umum serta pesan pada rincian/lampiran terkait; setelah draft berhasil, halaman tujuan menampilkan panel sukses melalui session flash.
- Edit draft memperbarui klaim dan rincian yang sama tanpa mengganti ID klaim; endpoint upload lampiran tetap mengarah ke klaim yang sedang diedit, dan rincian yang dihapus dinonaktifkan.
- Setiap panel `Lampiran-N` yang tampil harus berisi tepat satu file sebelum aksi Simpan draft maupun Kirim pengajuan; validasi browser dan server mencocokkan jumlah panel dengan file tersimpan/terunggah. Setiap rincian biaya tetap wajib memiliki minimal satu bukti dan maksimal tiga.
- Textarea Keterangan umum dan Deskripsi pada rincian memiliki tinggi awal minimum dua baris dan dapat diperbesar pengguna.
- Validasi rincian mencakup minimal satu item, kategori master, nominal positif maksimal dua desimal, deskripsi wajib, mata uang IDR saja, serta pilihan project/opportunity yang diwajibkan sesuai referensi.
- Kategori biaya dipilih dari master Pengaturan HRIS; kategori tidak diketik bebas.
- Nominal rincian menerima angka dengan maksimal dua desimal, ditampilkan dalam format lokal Indonesia (contoh `1.234,56`), dan dinormalisasi sebelum validasi/penyimpanan.
- Referensi nota bersifat opsional, berlabel Opsional, dan menyediakan contoh nomor nota sebagai placeholder.

## Acceptance criteria daftar klaim

- Periode daftar klaim memakai tanggal pengajuan efektif: `revision_submitted_at` untuk pengiriman ulang terbaru, `submitted_at` untuk pengajuan awal, dan `created_at` untuk draft yang belum dikirim. Tanggal efektif yang sama ditampilkan di bawah nomor pengajuan dengan label Dikirim ulang, Diajukan, atau Dibuat, dan menjadi urutan default daftar.
- Daftar kerja pribadi menggunakan partial tabel yang sama untuk render penuh dan respons AJAX. Daftar kerja pribadi dan ringkasan perusahaan menggunakan partial bersama untuk nomor dan tanggal pengajuan agar label/tanggal konsisten; kolom dan aksi tabel tetap dapat berbeda sesuai scope.
- Pada status pengajuan Disetujui/Selesai, daftar menampilkan tanggal persetujuan final yang tersedia di bawah badge status; jika pembayaran sudah berstatus Dibayar, daftar menampilkan tanggal `paid_at` di bawah badge pembayaran.
- Daftar klaim menyediakan filter dropdown multi-select untuk status, jenis pengajuan, dan kategori, serta rentang tanggal pengajuan default dari awal bulan berjalan sampai hari ini.
- Status `needs_revision` tersedia pada filter dan daftar; revisi hanya dapat diminta Atasan atau Finance dan pemohon dapat mengirim ulang setelah memperbaiki data.
- Form revisi claim menyediakan aksi Simpan perubahan yang mempertahankan status `needs_revision`, catatan revisi, dan tahap approver agar pemohon dapat melanjutkan nanti.
- Aksi Kirim revisi memperbarui pengajuan dan memulai kembali approval hanya setelah pengguna menyetujui dialog konfirmasi.
- Detail claim menampilkan riwayat workflow kronologis dari pengajuan pertama, termasuk semua permintaan revisi, kirim ulang, dan keputusan tahap approval; identitas pelaku, komentar, dan snapshot revisi mengikuti permission audit trail claim.
- Pada detail claim layar lebar, panel riwayat menggunakan kolom yang lebih ramping daripada area konteks dan rincian; pada layar kecil panel kembali memenuhi lebar yang tersedia.
- Pemegang `process_hris_payment` atau `super_admin` yang membuka detail reimbursement dari ringkasan dapat melihat bukti pembayaran di popup dan mengunduh file bukti yang sama melalui endpoint privat; kedua aksi memeriksa permission, status pembayaran, scope perusahaan, dan keberadaan object.
- Popup bukti pembayaran menampilkan dokumen pada satu kolom dengan dimensi yang proporsional terhadap viewport, tanpa kolom rincian nota yang tidak relevan.
- Panel konteks pengajuan memakai aksen warna pastel yang lembut, hirarki judul dan label yang jelas, serta tetap compact tanpa kartu terpisah per field.
- Kolom kategori pada daftar klaim menampilkan kategori rincian yang unik per pengajuan; kategori sama pada beberapa rincian ditampilkan satu kali.


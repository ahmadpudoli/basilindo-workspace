# Requirement: Notifikasi perangkat dan badge Workspace

## Tujuan

Pengguna menerima notifikasi penting melalui notification center sistem ketika
telah mengaktifkan Web Push, sementara badge notifikasi Workspace dan badge ikon
PWA mengikuti jumlah belum dibaca tanpa memuat ulang halaman.

## Acceptance criteria

- Setiap record notifikasi aplikasi yang dibuat untuk pengguna dapat memicu satu
  pengiriman Web Push ke subscription pengguna yang aktif; tidak ada pengiriman
  ganda khusus HRIS.
- Service worker menampilkan Web Push melalui notifikasi sistem, termasuk ketika
  PWA/browser berada di background, dan klik membuka tujuan same-origin yang
  sudah ditentukan notifikasi.
- Icon notifikasi dan fallback nama aplikasi mengikuti logo/nama pada Identitas aplikasi; icon notifikasi harus berasal dari origin yang sama. Nama app yang ditampilkan oleh sistem operasi mengikuti `short_name` pada manifest PWA dan dapat diperbarui sesuai perilaku browser/platform untuk aplikasi yang sudah terpasang.
- Saat satu halaman Workspace terlihat dan fokus menerima pesan dari service
  worker, tampilkan toast sementara dengan judul, pesan, dan tautan same-origin.
  Jangan tampilkan toast di halaman yang berada di background; notifikasi sistem
  tetap digunakan untuk background delivery.
- Pengguna mengaktifkan notifikasi melalui tindakan eksplisit. Browser meminta
  izin hanya setelah interaksi pengguna; tidak ada popup/toast mengambang di
  halaman untuk notifikasi baru.
- Tombol notifikasi perangkat menjelaskan bahwa izin diaktifkan per perangkat;
  subscription yang sudah ada disinkronkan ke server setelah pengguna login.
- Kontrol aktivasi berada sebagai switch di samping judul dropdown Notifikasi.
  Switch mengaktifkan atau menghapus subscription Web Push untuk browser/perangkat
  aktif; status aktif, nonaktif, dan kegagalan ditampilkan di dalam dropdown.
- Switch perangkat yang sama tersedia pada Pengaturan Akun > Preferensi Notifikasi.
  Kedua switch selalu menampilkan state subscription browser/perangkat aktif yang
  sama, dan status izin/perangkat dijelaskan terpisah dari preferensi email.
- Menonaktifkan switch mencabut subscription aplikasi pada perangkat tersebut.
  Izin sistem/browser tidak dicabut oleh aplikasi dan tetap dapat dikelola pada
  pengaturan notifikasi perangkat.
- Setiap subscription ditautkan ke ID sesi login perangkat yang terakhir
  menyinkronkannya. Pengiriman hanya memilih subscription dengan sesi database
  milik user tersebut yang masih ada dan aktivitasnya belum melewati lifetime
  sesi; logout dan pencabutan sesi menghapus subscription terkait.
- Subscription lama tanpa kaitan sesi tidak dikirimi push dan dibersihkan saat
  pengiriman berikutnya. Jika session driver bukan database, Web Push dilewati
  karena status sesi aktif tidak dapat diverifikasi.
- Log diagnostik mencatat jumlah sesi aktif, jumlah subscription, jumlah yang
  memenuhi syarat, dan jumlah yang kedaluwarsa/dibersihkan; log logout mencatat
  jumlah subscription yang terhapus. Log tidak mencatat endpoint atau kunci.
- Saat halaman Workspace terbuka, badge header dan jumlah belum dibaca pada menu
  diperbarui berkala tanpa reload. Perubahan jumlah juga memperbarui Badging API
  bila browser/perangkat mendukungnya.
- Endpoint unread state hanya mengembalikan jumlah notifikasi milik pengguna
  yang sedang login dan tidak mengungkap isi notifikasi pengguna lain.
- Hasil pengiriman Web Push mencatat status accepted/rejected/skipped, user ID,
  subscription ID, dan HTTP status bila tersedia; log tidak memuat push endpoint,
  subscription key, VAPID key, atau isi payload. Event ini ditulis ke channel
  log harian dan failure tanpa respons hanya mencatat kode transport terklasifikasi.
- Kegagalan/ketiadaan VAPID, permission, subscription, HTTPS, atau dukungan API
  tidak merusak halaman Workspace; badge header tetap berfungsi selama halaman
  terbuka.
- Web Push pada iOS/iPadOS didukung untuk web app yang ditambahkan ke Home Screen
  pada versi yang mendukung Web Push; browser meminta subscription dari tombol
  yang ditekan pengguna.
- Dropdown notifikasi pada perangkat mobile membatasi tinggi daftar dan
  menyediakan scroll internal; tautan Lihat semua notifikasi selalu berada di
  atas daftar agar dapat dijangkau tanpa menggulir seluruh panel.
- Halaman daftar notifikasi memuat 20 item awal dan menambahkan batch berikutnya
  saat pengguna menggulir mendekati bawah; filter tetap diterapkan, hasil tetap
  dibatasi ke pengguna login, dan tombol manual tersedia sebagai fallback.

## Batasan operasional

- Web Push membutuhkan origin HTTPS (localhost untuk pengembangan lokal) dan
  pasangan VAPID yang dikonfigurasi pada environment Workspace.
- Worker development Windows menyiapkan `OPENSSL_CONF` dari instalasi PHP
  sebelum proses queue dimulai, agar PHP OpenSSL dapat membuat kunci enkripsi
  sementara untuk payload Web Push.
- Sender Web Push memakai CA bundle terkonfigurasi (`WEBPUSH_CA_BUNDLE`), CA pada PHP ini, atau CA bundle Laragon yang terdeteksi pada Windows melalui opsi verifikasi TLS Guzzle. Worker development juga mengatur `curl.cainfo` dan `openssl.cafile`; verifikasi TLS selalu aktif.
- Setiap perangkat/browser perlu mengaktifkan izin dan menyimpan subscription
  masing-masing. iOS/iPadOS memerlukan Workspace dipasang ke Home Screen.
- Polling badge bekerja saat halaman terbuka; notifikasi perangkat saat aplikasi
  tertutup bergantung pada Web Push, worker queue, subscription, dan izin OS.

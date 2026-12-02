# 2026-12-02 - Web Push dan badge notifikasi Workspace

## Perubahan

- Seluruh record notifikasi baru memicu job Web Push setelah transaksi commit jika VAPID dikonfigurasi; dispatch khusus di workflow HRIS dihapus agar tidak terjadi notifikasi ganda.
- Endpoint unread state menghitung notifikasi hanya untuk pengguna login dan mengirim header no-store.
- Badge header/menu melakukan polling saat halaman aktif, dan Badging API dipakai bila didukung. Service worker memperbarui app badge setelah push serta tetap menampilkan notifikasi sistem.
- Requirement, keputusan arsitektur, checklist, dan peta dokumentasi diperbarui.
- Pasangan VAPID lokal dibuat dan disimpan di `workspace/.env` tanpa menampilkan nilai key; Laravel config cache dibersihkan dan pasangan lulus validasi format package.
- Kontrol aktivasi push dipindahkan ke switch di samping judul dropdown Notifikasi; switch membuat atau menghapus subscription perangkat dan menampilkan status/error secara inline.
- Error PHP OpenSSL Windows saat membuat local encryption key ditangani wrapper `composer run queue-all`, yang memasok `OPENSSL_CONF` sebelum proses worker dimulai.
- Job Web Push mencatat hasil accepted/rejected/skipped dengan user/subscription ID dan status HTTP saja, tanpa endpoint, key, atau payload.
- Service worker meneruskan push ke satu client aktif; halaman yang terlihat dan fokus menampilkan toast sementara dan memperbarui badge tanpa reload.
- Event hasil delivery dipatok ke channel `daily`; failure tanpa respons hanya mencatat kode error transport yang terklasifikasi agar tetap aman serta mudah ditemukan.
- `curl_60` pada PHP Windows ditangani dengan mengatur Laragon CA bundle ke `curl.cainfo` dan `openssl.cafile` pada worker.
- SVG pemohon pada detail cuti/sakit diberi ukuran intrinsik agar tidak membesar jika stylesheet stale; asset Vite lokal dibangun ulang.
- Pengaturan Akun > Preferensi Notifikasi menyediakan switch dan status Web Push perangkat; switch halaman dan dropdown disinkronkan ke subscription browser yang sama, terpisah dari preferensi email.

## Verifikasi

- Review statis akses endpoint (route berada dalam middleware auth), scope user, urutan after-commit, serta fallback saat VAPID/API tidak tersedia.
- `php -l scripts/queue-all.php` berhasil; `composer validate --no-check-publish` valid dengan peringatan existing tentang constraint versi exact `minishlink/web-push`.
- Smoke check OpenSSL dan enkripsi Web Push berhasil setelah mengatur `OPENSSL_CONF`; subproses PHP juga mewarisi konfigurasi tersebut.
- `node --check` untuk `sw.js` dan `app.js`, `php -l` untuk job push, serta `git diff --check` pada perubahan toast berhasil.
- Uji kirim ke layanan push dan verifikasi perangkat belum dijalankan; worker queue perlu direstart setelah VAPID dan wrapper diperbarui.

## Risiko tersisa

- Deployment production tetap perlu pasangan VAPID di environment server, HTTPS, worker `notifications` aktif, dan izin/subscription terpisah untuk tiap browser/perangkat.
- Wrapper ditujukan untuk perintah development `composer run queue-all`; worker Windows yang dijalankan langsung melalui Artisan perlu mengatur `OPENSSL_CONF` sebelum PHP start.
- iOS/iPadOS Web Push hanya berlaku setelah Workspace ditambahkan ke Home Screen pada versi yang mendukungnya.

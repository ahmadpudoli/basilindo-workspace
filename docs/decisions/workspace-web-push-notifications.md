# Keputusan notifikasi perangkat Workspace

- **Status:** Accepted — 2026-12-02
- **Keputusan:** Gunakan Web Push + service worker untuk notification center sistem. Saat halaman terbuka, perbarui badge header dan Badging API melalui polling state unread setiap 20 detik. Jangan tampilkan toast mengambang untuk event notifikasi.
- **Alasan:** Pola ini bekerja saat browser/PWA berada di background, mengikuti kontrol izin sistem, serta membuat jumlah badge tetap mutakhir saat halaman aktif tanpa menambahkan gangguan visual.
- **Konsekuensi:** Pengguna harus mengaktifkan notifikasi per perangkat/browser; server memerlukan HTTPS dan pasangan VAPID. iOS/iPadOS memerlukan app dipasang ke Home Screen. Polling badge hanya aktif saat halaman dibuka; notifikasi background bergantung pada Web Push dan worker.
- **Kontrol pengguna:** Switch di header dropdown dan Pengaturan Akun > Preferensi Notifikasi mengelola subscription Web Push browser/perangkat aktif yang sama. Switch tidak mencoba mengubah izin OS/browser, karena izin tersebut hanya dapat diubah pengguna melalui pengaturan browser/perangkat.

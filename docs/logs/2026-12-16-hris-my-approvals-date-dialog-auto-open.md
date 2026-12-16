# Perbaikan dialog date range terbuka otomatis pada mobile

## Perubahan

- Pengaturan posisi date range picker kini memeriksa status `isShowing` sebelum memasang kelas dialog mobile dan backdrop.
- Saat picker belum terbuka, atribut dialog, kelas tampilan dialog, dan pengunci scroll dibersihkan. Dialog hanya tampil melalui alur buka picker dari interaksi pengguna.
- Requirement dan checklist Persetujuan Saya diperbarui untuk mencegah regresi saat halaman/filter dimuat atau viewport berubah.

## Verifikasi

- Meninjau alur inisialisasi, event `show.daterangepicker`, dan event resize pada picker bersama.
- `git diff --check` dan pemeriksaan sintaks JavaScript dijalankan.
- Build Vite dicoba tetapi gagal karena Windows menolak penulisan file sementara konfigurasi di `workspace/node_modules/.vite-temp` (`EPERM`).

## Risiko tersisa

- Belum diuji langsung pada perangkat Android atau Safari iOS setelah perubahan; build asset produksi tertahan oleh izin tulis Vite pada `node_modules`.

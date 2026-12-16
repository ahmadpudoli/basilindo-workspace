# Uji Workspace pada Android melalui kabel USB

## Perubahan

- Menambahkan `connect-mobile-usb.bat` untuk meneruskan port Laravel 8080 dan Vite 5173 melalui ADB reverse.
- Menambahkan petunjuk USB debugging dan URL lokal Android pada README Workspace.
- Skrip BAT menjalankan `adb` langsung dari PATH tanpa path SDK absolut.
- ADB reverse meneruskan port ke service localhost tanpa mengubah host/origin Vite.
- Menghapus override Vite `server.origin` yang membuat CORS memblokir `app.js` saat origin halaman adalah `localhost:8080`; respons `@vite/client` kini 200 dengan `Access-Control-Allow-Origin: http://localhost:8080`.

## Verifikasi

- ADB tersedia dan menemukan satu perangkat Android berstatus `device`.
- Port Laravel 8080 dan Vite 5173 sedang listen pada localhost.
- `git diff --check` dan pemeriksaan sintaks konfigurasi Vite dijalankan.

# Aset launch screen PWA iOS dari logo Workspace

## Perubahan

- Generator branding menyiapkan launch image iOS untuk ponsel dan tablet pada orientasi portrait serta landscape saat logo kustom diunggah.
- Aset memakai background PWA `#f5f7fa`, logo di tengah, dan disajikan privat melalui endpoint branding yang sudah ada.
- Layout authenticated menghubungkan varian tersebut dengan `apple-touch-startup-image` media query.
- PWA standalone menampilkan overlay transisi animasi satu kali per sesi setelah halaman mulai siap, menggunakan logo/nama brand, visual viewport, timeout, dan dukungan `prefers-reduced-motion`.
- Android tetap memakai splash otomatis dari manifest.
- Requirement branding, ADR PWA, dan checklist diperbarui.

## Verifikasi

- `npm run build`, PHP lint pada generator/controller, dan `git diff --check` berhasil.
- Pemilihan launch image pada iOS fisik belum diverifikasi; media query membagi aset berdasarkan orientasi dan kelas ukuran ponsel/tablet.
- Splash animasi diuji melalui viewport mobile Chrome emulasi; kontainer mengikuti visual viewport 393 × 852 px dan konten berada di tengah setelah animasi masuk selesai.

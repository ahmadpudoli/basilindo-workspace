# Layer panel filter dan navbar mobile Workspace — 2026-12-11

## Perubahan

- Mengubah elevasi panel filter agar dipicu oleh keadaan dropdown/date picker yang benar-benar terbuka.
- Menurunkan stacking panel filter di bawah navbar agar panel tidak menutupi header pada layar mobile.

## Verifikasi

- `npm.cmd --cache "$env:TEMP\basilindo-npm-cache" run build` dan `git diff --check` berhasil.
- Test aplikasi tidak dijalankan.

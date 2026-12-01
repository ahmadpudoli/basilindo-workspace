# Requirement route IP publik ke Workspace melalui Nginx

## Tujuan

Permintaan HTTP ke `103.126.9.124` dilayani Basilindo Workspace melalui Nginx dan PHP-FPM pada network Docker internal.

## Acceptance criteria

- Server block khusus `103.126.9.124` meneruskan request ke service `workspace-app:9000` menggunakan FastCGI.
- Aset publik yang dibangun bersama image Workspace disinkronkan dari image
  `basilindo-workspace-app:latest` ke `data/workspace-app/public-build` dan
  tersedia di Nginx melalui bind mount read-only ke direktori `public/build`.
- Server block `odoo.basilindo.co.id`, upstream Odoo, websocket, dan longpolling tidak berubah.
- Deployment membangun image Workspace, menjalankan `workspace-assets-sync`,
  lalu me-recreate aplikasi dan Nginx. Rebuild image Nginx tidak diperlukan
  untuk perubahan asset setelah bind mount dipasang.
- Route IP ini melayani HTTP. Jangan gunakan untuk login/data sensitif sebelum HTTPS tersedia melalui domain dan sertifikat yang valid.

# Requirement route IP publik ke Workspace melalui Nginx

## Tujuan

Permintaan HTTP ke `103.126.9.124` dilayani Basilindo Workspace melalui Nginx dan PHP-FPM pada network Docker internal.

## Acceptance criteria

- Server block khusus `103.126.9.124` meneruskan request ke service `workspace-app:9000` menggunakan FastCGI.
- Aset publik yang dibangun bersama image Workspace tersedia pada Nginx.
- Server block `odoo.basilindo.co.id`, upstream Odoo, websocket, dan longpolling tidak berubah.
- Image Workspace dibangun sebelum image Nginx karena image Nginx menyalin direktori `public` dari image Workspace.
- Route IP ini melayani HTTP. Jangan gunakan untuk login/data sensitif sebelum HTTPS tersedia melalui domain dan sertifikat yang valid.

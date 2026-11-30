# Route IP publik ke Basilindo Workspace

- Mengubah hanya virtual host HTTP `103.126.9.124` agar request masuk ke PHP-FPM service Workspace melalui FastCGI.
- Menyalin direktori `public` dari image `basilindo-workspace-app:latest` ke image Nginx supaya aset hasil build tersedia.
- Tidak mengubah server block Odoo, upstream Odoo, websocket, atau longpolling.
- Deployment harus membangun image Workspace sebelum membangun image Nginx.
- Verifikasi statis: memastikan `fastcgi_pass` memakai service Workspace dan konfigurasi Odoo tetap ada tanpa perubahan. Uji Nginx/Docker build tidak dapat dijalankan dari sesi ini karena Docker daemon tidak tersedia.
- Batasan: route IP ini menggunakan HTTP; siapkan endpoint HTTPS bersertifikat sebelum memakai untuk login/data sensitif.

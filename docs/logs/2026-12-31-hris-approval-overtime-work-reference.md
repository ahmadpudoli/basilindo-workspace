# Konteks project/client pada detail approval lembur

- Detail approval memuat relasi project, clients, opportunity, account, contact, pipeline stage, dan closing status secara eager-loaded.
- Lembur External/Project kini menampilkan nama referensi, client, dan status project atau opportunity; project terkait pada opportunity ikut ditampilkan.
- Status project diturunkan dari tanggal selesai karena model project tidak menyediakan kolom lifecycle status.
- Verifikasi: sintaks controller dan kompilasi Blade diperiksa; uji tampilan browser belum dilakukan.

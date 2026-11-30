# Secret layanan Redis dan MinIO pada Docker Compose

- Menghapus password literal dari Compose dan `.env.example`; Compose lokal memakai Docker secrets untuk file credential MinIO dan ACL Redis.
- Redis menggunakan ACL dengan SHA-256 password hash; aplikasi tetap menerima password yang sama melalui runtime secret `REDIS_PASSWORD`.
- Bind port Redis dan MinIO ke loopback host, sehingga port layanan tidak diekspos ke interface publik.
- Menambahkan requirement, acceptance criteria, instruksi rotasi, dan checklist; seluruh direktori `infra/` tetap diabaikan Git sesuai permintaan.
- Setelah diminta, membuat credential acak lokal pada `infra/secrets/`: user/password root MinIO, Redis ACL berisi SHA-256 hash, serta file tambahan `redis_password` untuk konfigurasi runtime aplikasi. Nilai rahasia tidak dicatat di log.
- Mengganti credential Redis lokal dengan password yang diminta pengguna, memperbarui hash ACL, file password lokal, dan `workspace/.env`; nilai rahasia tetap tidak dicatat di log.
- Memperbarui credential Redis lagi sesuai nilai terbaru dari pengguna; hash ACL, file lokal, dan `REDIS_PASSWORD` aplikasi sudah dicocokkan tanpa mencatat nilai rahasia.
- Verifikasi: seluruh file secret dan Compose terdeteksi ignored oleh Git; panjang file sesuai; `git diff --check` dan validasi `docker compose config --quiet` dijalankan.
- Operasional: pasok nilai dari `redis_password` ke secret runtime aplikasi sebagai `REDIS_PASSWORD`; buat akun MinIO khusus aplikasi dengan izin bucket minimum sebelum konfigurasi kredensial aplikasi. Credential lama yang pernah digunakan perlu dirotasi.

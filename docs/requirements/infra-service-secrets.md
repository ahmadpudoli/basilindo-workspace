# Requirement secret Redis dan MinIO pada Docker Compose

## Tujuan

Password layanan infrastruktur tidak boleh disimpan sebagai literal di Docker Compose atau `.env.example`. Operator menyediakan credential per environment pada host deployment dan membatasi akses file tersebut.

## Acceptance criteria

- Compose membaca credential MinIO melalui Docker Compose secret file (`MINIO_ROOT_USER_FILE` dan `MINIO_ROOT_PASSWORD_FILE`).
- Redis membaca ACL dari secret file; file ACL menyimpan SHA-256 hash password, bukan password plaintext.
- Password Redis yang sama tersedia pada secret store/runtime environment aplikasi (`REDIS_PASSWORD`).
- `.env.example` tidak berisi nilai credential operasional.
- Seluruh direktori `infra/` termasuk Compose, secret file, data, dan konfigurasi privat tidak ikut Git.
- Port Redis dan MinIO yang dibuka ke host hanya bind ke `127.0.0.1`; akses antarkontainer memakai network internal.
- Aplikasi tidak memakai kredensial root MinIO; gunakan akun service MinIO dengan izin bucket minimum yang diperlukan.
- Password yang pernah tersimpan di Git atau sudah digunakan dengan nilai default dianggap terekspos dan dirotasi pada seluruh environment terkait.

## Provisioning

Jalankan pada host deployment, jangan menaruh hasil secret di repository atau terminal log. Buat `infra/secrets/` dengan mode direktori `0700`, lalu buat file `minio_root_user`, `minio_root_password`, `redis_users.acl`, dan `redis_password` dengan mode `0600`. File MinIO hanya berisi satu nilai tanpa newline. File `redis_password` menyimpan password Redis plaintext untuk dipasok secara aman ke konfigurasi aplikasi.

Contoh provisioning pada Linux (jalankan dari root repository; jangan aktifkan shell tracing seperti `set -x`):

```sh
install -d -m 700 infra/secrets
umask 077
openssl rand -hex 10 | tr -d '\n' > infra/secrets/minio_root_user
openssl rand -hex 32 | tr -d '\n' > infra/secrets/minio_root_password
redis_password="$(openssl rand -hex 32)"
redis_hash="$(printf '%s' "$redis_password" | sha256sum | cut -d' ' -f1)"
printf 'user default on #%s ~* &* +@all\n' "$redis_hash" > infra/secrets/redis_users.acl
```

Ambil password Redis dari file lokal `infra/secrets/redis_password` dan pasok nilainya ke secret store yang memasok `REDIS_PASSWORD` bagi aplikasi tanpa mencetaknya ke terminal, lalu hapus variabel shell (`unset redis_password redis_hash`). Jangan menambahkan baris `REDIS_PASSWORD` ke file yang sudah punya nilainya; perbarui secret runtime aplikasi secara langsung. Untuk `.env` pada host, batasi izin file ke pemiliknya (`chmod 600`).

Untuk Redis, generate password acak berentropi tinggi. Simpan nilainya di secret store aplikasi sebagai `REDIS_PASSWORD`, hitung SHA-256 dari byte password yang sama persis, lalu tulis ACL dengan format berikut (ganti placeholder hash dengan 64 digit hex hasil hash):

```text
user default on #<sha256-hash> ~* &* +@all
```

Jangan commit file secret. Salin file ACL dan credential MinIO ke direktori `infra/secrets/` pada host, lalu jalankan Compose dari direktori konfigurasi infra. Untuk MinIO, setelah root credential tersedia, buat akun service aplikasi terpisah dengan akses bucket minimum dan masukkan access/secret key tersebut ke secret store aplikasi (`AWS_ACCESS_KEY_ID` dan `AWS_SECRET_ACCESS_KEY`).

## Rotasi dan pemulihan

Untuk rotasi Redis tanpa downtime, tambahkan hash password baru ke ACL bersama hash lama, perbarui password aplikasi, verifikasi koneksi, kemudian hapus hash lama. Untuk MinIO, buat credential service baru, perbarui aplikasi, verifikasi akses bucket, lalu cabut credential lama. Rotasi root MinIO dilakukan terpisah dan hanya oleh administrator. Backup secret disimpan terenkripsi dan aksesnya dibatasi.

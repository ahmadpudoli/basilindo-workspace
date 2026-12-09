# Company detail dan brand asset

## Aturan

- Halaman detail perusahaan menampilkan identitas, kode, logo, status, jenis entitas, klasifikasi, peran bisnis, parent, anak perusahaan, tanggal perubahan, dan visibilitas data.
- Logo perusahaan bersifat opsional dan hanya boleh berupa JPG, PNG, atau WEBP maksimal 2 MB.
- Binary logo disimpan pada private MinIO/S3 disk yang dikonfigurasi melalui environment aplikasi.
- Object key logo wajib menggunakan root modul `app-company`, lalu storage key perusahaan dan folder brand: `app-company/companies/{company_storage_key}/brand/{random_id}.{extension}`.
- Logo hanya dapat dibaca melalui route yang melewati Company policy; URL object storage tidak pernah ditampilkan langsung.
- Upload logo baru menggantikan referensi logo lama dan object lama dihapus setelah referensi baru berhasil disimpan.
- Input logo berada di bagian paling atas form, rata kanan, berbentuk panel kompak, dan selalu diberi label opsional.
- Form menampilkan preview logo tersimpan atau inisial kode, lalu menggantinya secara langsung ketika user memilih file baru.
- Daftar perusahaan menampilkan logo di sebelah nama melalui endpoint privat dengan `loading="lazy"`, `decoding="async"`, ukuran tetap, dan prioritas rendah agar gambar tidak menghambat render tabel.

## Kriteria penerimaan

- Detail perusahaan tanpa logo menampilkan empty state atau inisial kode.
- Detail perusahaan dengan logo menampilkan logo dari endpoint privat terotorisasi.
- User yang tidak dapat melihat perusahaan tidak dapat mengakses logo melalui endpoint.
- Form create/update menerima upload multipart dan menampilkan pesan validasi yang jelas.
- Update perusahaan terintegrasi yang hanya menerima field terbatas tetap memakai `entity_type` dan role tersimpan sebagai fallback; field visibilitas yang tidak dikirim tidak menghapus relasi visibilitas.
- Upload logo tetap disertakan pada payload update perusahaan terintegrasi dan disimpan ke disk S3 privat dengan object key `app-company/companies/{company_storage_key}/brand/{random_id}.{extension}`; detail dan form membaca logo melalui endpoint privat.
- Halaman detail perusahaan menampilkan identitas dan logo dalam header kompak, informasi inti yang mudah dipindai, struktur dan visibilitas dengan aksen warna lembut, serta layout responsif tanpa panel logo berulang.
- Pada perusahaan terintegrasi, field visibilitas yang tersedia pada form harus benar-benar tersimpan; pengguna dapat memilih scope perusahaan tertentu atau mengosongkannya untuk kembali ke visibilitas global.
- Peran bisnis perusahaan bertipe Company dapat diubah pada data lokal maupun terintegrasi. Pilihan tanpa role juga tersimpan; role Group ditetapkan otomatis, dan role Vendor tidak dapat dilepas selama masih memiliki relasi vendor.
- Pesan hasil aksi pada halaman detail ditempatkan setelah header identitas dan sebelum panel informasi, dengan tampilan ringkas berikon yang konsisten dengan feedback global Workspace.
- Panel pesan hasil aksi di halaman detail perusahaan memenuhi seluruh lebar area konten.

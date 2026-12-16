# Kode wilayah dan pemilihan induk hierarkis

## Perubahan

- Input kode wilayah menyaring karakter sehingga hanya angka dan titik yang dapat dimasukkan.
- Form tambah memakai pemilih induk bertingkat: provinsi untuk kota/kabupaten; provinsi dan kota/kabupaten untuk kecamatan; provinsi, kota/kabupaten, dan kecamatan untuk desa/kelurahan.
- Kode induk tersembunyi diisi dari pilihan parent langsung. Validasi server yang memastikan level dan prefix induk tetap berlaku.
- Prefix dari kode induk dikunci pada input; admin hanya mengisi bagian kode setelah prefix tersebut.
- Urutan field form menampilkan tingkat dan pilihan parent lebih dahulu, lalu Kode wilayah dan Nama wilayah sebagai dua field terakhir.
- Prefix parent yang terkunci ditandai dengan latar biru lembut dan keterangan pada field.
- Panjang segmen kode ditetapkan 2 angka untuk provinsi/kabupaten/kota/kecamatan dan 4 angka untuk desa/kelurahan; segmen hanya menerima angka.
- Prefix dipisahkan menjadi elemen tampilan tetap dan input segmen tersendiri agar input tidak dapat mengubah prefix atau menambahkan angka melebihi panjang segmen; nilai kode lengkap dikirim melalui field tersembunyi.
- Kotak prefix memiliki lebar minimum dan radius yang menyatu dengan input segmen tanpa membungkus atau menyisakan garis tepi saat prefix belum dipilih.
- Sebelum tingkat/parent tersedia, input segmen disembunyikan dan hanya kotak petunjuk yang ditampilkan; setelah parent dipilih, prefix dan segmen tampil satu baris.
- Aturan `display` eksplisit memastikan atribut hidden input segmen tidak ditimpa style Bootstrap `.form-control`.

## Verifikasi

- Meninjau tampilan pemilih, pemuatan opsi turunan melalui endpoint children, penyaringan input kode, dan validasi parent server-side.
- Build dan test otomatis tidak dijalankan.

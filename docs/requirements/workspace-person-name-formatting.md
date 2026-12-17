# Normalisasi nama dan inisial avatar Workspace

Status: implementasi.

## Acceptance criteria

- Nama yang ditampilkan pada konteks avatar orang dinormalisasi dengan mengganti satu atau lebih whitespace berurutan menjadi satu spasi serta membuang whitespace tepi.
- Inisial orang dibuat oleh helper bersama, mengambil huruf pertama maksimal dua kata nama, menggunakan dukungan Unicode, dan menerima fallback untuk nama kosong.
- Helper dipakai pada avatar akun Workspace, ringkasan akun, pohon organisasi HRIS, avatar approver formulir, dan aktor audit payroll yang menampilkan inisial.
- Nama pengguna (`User.name`) dan nama karyawan (`Employee.full_name`) dinormalisasi oleh model saat insert dan update, sehingga semua alur penyimpanan berbasis model menyimpan satu spasi antar kata dan tanpa whitespace di tepi.
- Helper inisial memakai normalisasi bersama yang sama agar hasil presentasi konsisten dengan data baru yang tersimpan.

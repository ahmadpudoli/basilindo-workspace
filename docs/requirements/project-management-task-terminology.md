# Penamaan Tugas pada Project Management

## Tujuan

Istilah pada antarmuka Project Management harus menjelaskan bahwa item kerja adalah pekerjaan yang ditugaskan dan dipantau, bukan tiket dukungan atau aduan. Istilah yang dipakai untuk pengguna adalah **Tugas**.

## Requirement

- Semua label antarmuka Project Management yang menyebut `Ticket` menggunakan istilah **Tugas**, termasuk halaman daftar, form, papan, timeline, ringkasan, detail project, komentar, status, prioritas, pesan import, dan nama file export.
- Menu navigasi Project Management menampilkan **Tugas**, **Papan Tugas**, **Timeline Tugas**, **Komentar Tugas**, dan **Status & prioritas tugas**.
- Item navigasi **Notifikasi** pada kelompok Project Management dihilangkan karena tidak diperlukan.
- Notifikasi global Workspace tetap tersedia untuk modul lain.
- Identifier internal seperti route `tickets`, permission `view_any_ticket`, class/model Ticket, kolom database, dan audit event tidak diubah. Perubahan istilah ini tidak memerlukan migration.

## Acceptance criteria

- Pengguna melihat istilah Tugas di seluruh tampilan Project Management yang sebelumnya menyebut Ticket.
- Form komentar memilih Tugas dan tidak menampilkan istilah Ticket.
- Menu Notifikasi tidak muncul pada navigasi Project Management.
- Menu dan fungsi notifikasi global Workspace tetap tersedia.
- Route, permission, model, dan struktur database tetap kompatibel dengan data yang sudah ada.

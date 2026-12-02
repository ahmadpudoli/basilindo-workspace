# Identitas Workspace

Workspace menggunakan login lokal Laravel pada `/login`.
User, password, role, permission, company membership, session, dan audit login
disimpan dan dikelola oleh modul Core dalam aplikasi yang sama.

Input ke password hasher Laravel dibentuk sebagai email yang dinormalisasi,
underscore, lalu password (`email_password + "_" + password`). Email bukan salt
kriptografis; bcrypt/Argon Laravel tetap menggunakan salt acak dan faktor biaya.
Perubahan email karena itu harus disertai password baru. Hash lama yang dibuat
dari password saja tidak dapat dikonversi tanpa password mentah dan harus direset.

Tidak ada SSO, OIDC, Google login, atau aplikasi Identity Provider terpisah pada
runtime Workspace. Jika federation eksternal diperlukan di masa depan, hal itu
harus menjadi ADR baru dan adapter yang tidak mengubah ownership authorization
Workspace.

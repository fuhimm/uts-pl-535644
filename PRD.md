# PRD — Pembatasan Kuota Pengajuan Magang Aktif & Pencegahan Duplikasi

**Produk:** SIMagang UGM (`uts-pl-535644`)  
**Pemilik:** Ahmad Fahim (24/535644/SV/24279)

---

## 1. Masalah
Saat ini endpoint `POST /api/internships` dan `PUT /api/internships/{id}` mengizinkan satu mahasiswa mendaftarkan pengajuan magang aktif tanpa batas jumlah, serta mengizinkan entri ganda pada perusahaan dan posisi yang sama. Akibatnya, admin koordinator magang kesulitan memantau kuota bimbingan, banyak lamaran menumpuk pada satu mahasiswa, dan data di tabel `internships` mudah terduplikasi akibat klik ganda atau kesalahan input.

## 2. Pengguna
- **Admin / Koordinator Magang Prodi** (pengguna terautentikasi via Laravel Sanctum di dashboard SIMagang UGM) yang mengelola pencatatan dan pembaruan status pengajuan magang mahasiswa.

## 3. Out of Scope
- Penambahan tabel/entitas `students` atau sistem autentikasi terpisah per mahasiswa.
- Notifikasi email/WhatsApp otomatis saat kuota mahasiswa penuh.
- Pengaturan batas kuota dinamis lewat halaman admin (batas kuota bersifat tetap: **3 pengajuan aktif**).
- Alur persetujuan berjenjang (kaprodi/pembimbing) atau penghapusan lembut (*soft delete*).

## 4. Acceptance Criteria & Aturan Bisnis
Aturan bisnis spesifik yang tidak dapat ditebak hanya dari nama tabel:
- **Definisi "pengajuan aktif"**: entri dengan `status` bernilai `Pending` atau `Diterima`. Entri berstatus `Selesai` **tidak** dihitung ke dalam kuota aktif.
- **Pencocokan identitas mahasiswa**: `student_name` dicocokkan setelah `trim` dan secara *case-insensitive* (contoh: `"Budi Santoso"` dan `"budi santoso"` dihitung sebagai mahasiswa yang sama).

Kriteria penerimaan terukur:
1. **AC-1 (Penolakan kuota penuh pada create — wajib bisa gagal):** Jika mahasiswa sudah memiliki **3** pengajuan aktif (`Pending` atau `Diterima`), permintaan `POST /api/internships` ke-4 dengan status `Pending` atau `Diterima` **ditolak dengan HTTP `422 Unprocessable Entity`** dan pesan error pada kunci `errors.student_name` yang menyebutkan batas maksimal 3 pengajuan magang aktif.
2. **AC-2 (Status `Selesai` tidak memakan kuota):** Jika mahasiswa memiliki 2 pengajuan aktif (`Pending`/`Diterima`) dan 2 pengajuan `Selesai`, permintaan `POST /api/internships` baru berstatus `Pending` **diterima dengan HTTP `201 Created`**.
3. **AC-3 (Larangan bypass lewat `PUT /update`):** Jika mahasiswa sudah memiliki 3 pengajuan aktif dan 1 pengajuan `Selesai`, permintaan `PUT /api/internships/{id}` untuk mengubah entri `Selesai` menjadi `Pending` atau `Diterima` **ditolak dengan HTTP `422`**. Mengubah entri aktif yang sama (mis. `Pending` → `Diterima`) tetap **diizinkan (`200 OK`)**.
4. **AC-4 (Larangan duplikasi tingkat API & database):** Kombinasi `(student_name, company_name, position)` harus unik. Permintaan duplikat via API **ditolak dengan HTTP `422`** (pesan pada `errors.company_name`), dan kendala `UNIQUE (student_name, company_name, position)` **ditegakkan langsung di skema basis data** sehingga penyisipan langsung ke DB juga gagal.
5. **AC-5 (Umpan balik UI Frontend):** Saat backend mengembalikan HTTP `422` karena kuota penuh atau duplikasi, antarmuka Vue (`InternshipDashboard.vue`) menampilkan pesan penolakan spesifik dari server secara jelas tanpa menghapus isi formulir pengguna.

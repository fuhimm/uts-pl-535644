# PENJELASAN_KODE.md — Penjelasan Baris demi Baris Fitur Kuota Magang (Tugas 8)

Dokumen ini disiapkan sebagai panduan penjelasan kode langsung kepada dosen pengampu.

---

## 1. Migrasi Kendala Database
**Berkas:** `backend/database/migrations/2026_11_20_000001_add_unique_constraint_to_internships_table.php`

- **Baris 11–18 (`up()`):** Memodifikasi tabel `internships` yang sudah ada menggunakan `Schema::table(...)`:
  - `$table->unique(['student_name', 'company_name', 'position'], 'internships_student_company_position_unique')`: menambahkan kendala **UNIQUE komposit** di tingkat basis data. Jika ada kode atau kueri langsung yang mencoba menyisipkan kombinasi mahasiswa + perusahaan + posisi yang sama, mesin basis data (PostgreSQL maupun SQLite) langsung menolaknya dengan `QueryException`.
  - `$table->index(['student_name', 'status'], 'internships_student_status_index')`: menambahkan indeks komposit untuk mempercepat kueri penghitungan jumlah pengajuan aktif per mahasiswa.
- **Baris 21–27 (`down()`):** Menghapus kembali unique constraint dan index tersebut saat `migrate:rollback` dijalankan agar migrasi bersifat *reversible*.

---

## 2. Logika Bisnis Backend
**Berkas:** `backend/app/Http/Controllers/Api/InternshipController.php`

- **Baris 14–17 (Konstanta aturan bisnis):**
  - `MAX_ACTIVE_INTERNSHIPS = 3`: batas maksimal pengajuan aktif per mahasiswa.
  - `ACTIVE_STATUSES = ['Pending', 'Diterima']`: definisi status yang dihitung memakan kuota aktif; status `Selesai` sengaja dikecualikan.
- **Baris 29–55 (`store()`):**
  - Baris 31–37: memvalidasi tipe dan format dasar seluruh kolom (`required`, `string`, `date`, `Rule::in`).
  - Baris 39–41: melakukan `trim()` pada `student_name`, `company_name`, dan `position` agar spasi di awal/akhir tidak menciptakan data ganda terselubung.
  - Baris 43–48: memanggil `$this->ensureBusinessRules(...)` **sebelum** `Internship::create($validated)` agar pelanggaran kuota/duplikasi ditolak dengan respons HTTP `422` terstruktur, bukan galat `500` dari DB.
- **Baris 65–99 (`update()`):**
  - Baris 67–73: validasi field opsional (`sometimes|required`) untuk pembaruan parsial maupun penuh.
  - Baris 75–79: merapikan (`trim`) kolom teks jika disertakan pada payload pembaruan.
  - Baris 81–84: menggabungkan nilai baru dari payload dengan nilai lama milik `$internship` (`$validated[...] ?? $internship->...`) agar pengecekan aturan bisnis selalu mengevaluasi kondisi akhir baris setelah di-update.
  - Baris 86–92: memanggil `ensureBusinessRules(..., $internship->id)` dengan parameter `$ignoreId = $internship->id` supaya baris yang sedang diedit tidak bentrok dengan dirinya sendiri (misal mengubah `Pending` → `Diterima` pada 1 dari 3 pengajuan aktif tetap diizinkan, tetapi mengubah entri `Selesai` → `Pending` saat sudah ada 3 aktif akan ditolak `422`).
- **Baris 110–155 (`ensureBusinessRules()`):**
  - Baris 117–119: menormalisasi string ke huruf kecil dan tanpa spasi pinggir (`mb_strtolower(trim(...))`).
  - Baris 121–137: memeriksa apakah sudah ada baris lain (`id != $ignoreId`) dengan kombinasi `LOWER(TRIM(student_name))`, `LOWER(TRIM(company_name))`, dan `LOWER(TRIM(position))` yang sama. Jika ada, melempar `ValidationException::withMessages(['company_name' => [...]])` sehingga Laravel otomatis membalas **HTTP 422**.
  - Baris 139–141: jika status target bukan bagian dari `ACTIVE_STATUSES` (artinya `Selesai`), langsung `return` karena entri `Selesai` tidak memakan kuota aktif.
  - Baris 143–154: menghitung jumlah pengajuan aktif mahasiswa tersebut (`whereIn('status', ['Pending', 'Diterima'])`, mengecualikan `$ignoreId`). Jika jumlahnya `>= 3`, melempar `ValidationException::withMessages(['student_name' => [...]])` dengan status **HTTP 422**.

---

## 3. Pengujian Otomatis (Test-First)
**Berkas:** `backend/tests/Feature/InternshipQuotaTest.php`

- `test_fourth_active_internship_for_same_student_is_rejected_with_422`: membuat 3 entri aktif (`Pending`/`Diterima`) untuk `"Budi Kuota"`, lalu mengirim entri ke-4 dengan variasi spasi/huruf kecil (`"  budi kuota "`) dan memastikan ditolak `422` pada `student_name`.
- `test_completed_internships_do_not_count_toward_active_quota`: membuat 2 entri `Selesai` + 2 entri aktif untuk `"Siti Lulus"`, lalu memastikan entri aktif baru ke-3 tetap diterima `201`.
- `test_updating_completed_internship_to_active_when_quota_full_is_rejected_with_422`: membuat 3 aktif + 1 `Selesai`, lalu memastikan `PUT` untuk mengaktifkan kembali entri `Selesai` ditolak `422`, sedangkan `PUT` pada entri aktif yang sama (`Pending` → `Diterima`) tetap `200 OK`.
- `test_duplicate_student_company_position_is_rejected_with_422`: memastikan kombinasi duplikat via `POST /api/internships` ditolak `422` pada `company_name`.
- `test_database_enforces_unique_constraint_on_student_company_position`: langsung memanggil `Internship::create()` dua kali dengan kombinasi sama (melewati controller) dan memastikan database melempar `QueryException`.

---

## 4. Antarmuka Frontend Vue.js (Error 422)
**Berkas:** `frontend/src/components/InternshipDashboard.vue`

- **Baris 102–112 (`catch` di `handleSubmit`):** Ketika Axios menerima respons HTTP `422`, `validationErrors` diisi dari `err.response.data.errors`, lalu pesan error spesifik pertama (`Object.values(validationErrors.value).flat()[0]`) atau `err.response.data.message` ditampilkan langsung pada `errorMessage` (bukan pesan generik). Form juga **tidak** di-reset pada blok `catch`, sehingga pengguna tetap dapat melihat dan memperbaiki isian yang ditolak.
- **Baris 180–182 (`<div v-if="errorMessage" class="alert alert-error" role="alert">`):** Merender kotak peringatan berwarna merah dengan prefiks **Gagal (422 / Validasi):** diikuti pesan penolakan kuota/duplikasi dari server, sekaligus menampilkan pesan detail di bawah kolom `student_name` atau `company_name`.

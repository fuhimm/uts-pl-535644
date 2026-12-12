# DECISIONS.md — Catatan Keputusan Desain & Usulan AI yang Ditolak/Diubah

## Keputusan 1: Menolak Penegakan Batas Kuota Aktif via Trigger PL/pgSQL & Memastikan Cakupan `PUT /update`

- **Usulan awal AI:**
  1. Menegakkan aturan "maksimal 3 pengajuan aktif (`Pending`/`Diterima`) per mahasiswa" menggunakan *database trigger* khusus PostgreSQL (`CREATE FUNCTION ... RETURNS TRIGGER` dalam PL/pgSQL) di dalam file migrasi.
  2. Menempatkan pengecekan kuota hanya di metode `InternshipController::store()` karena pengajuan baru dibuat melalui `POST /api/internships`.

- **Alasan usulan ditolak / diubah:**
  1. **Ketidakcocokan dengan lingkungan pengujian CI (`ci.yml`) dan PHPUnit (`phpunit.xml`):** Di repositori ini, pipeline GitHub Actions dan `php artisan test` berjalan menggunakan **SQLite** (`DB_CONNECTION=sqlite`), sedangkan kontainer produksi Docker Compose menggunakan **PostgreSQL 16**. Trigger PL/pgSQL akan gagal dimigrasi di SQLite (memecahkan seluruh test suite CI) atau memaksa cabang `if (pgsql)` yang menyebabkan perilaku berbeda antara lingkungan tes dan produksi.
  2. **Celah *bypass* kuota melalui `PUT /api/internships/{id}`:** Jika validasi kuota hanya dipasang pada `store()`, pengguna dapat membuat entri ke-4 dengan status `Selesai` (lolos karena `Selesai` tidak dihitung aktif) lalu memperbaruinya menjadi `Pending` melalui `PUT /api/internships/{id}` sehingga mahasiswa berakhir memiliki 4 pengajuan aktif.

- **Pengganti yang diterapkan:**
  1. **Pemisahan tanggung jawab yang portabel:** Kendala integritas yang didukung standar SQL pada SQLite maupun PostgreSQL — yaitu **`UNIQUE (student_name, company_name, position)`** dan indeks **`(student_name, status)`** — ditegakkan langsung pada lapisan basis data melalui Laravel Schema Blueprint (`2026_11_20_000001_add_unique_constraint_to_internships_table.php`).
  2. **Validasi lintas-baris di satu titik (`ensureBusinessRules`) untuk `store()` dan `update()`:** Pengecekan kuota maksimal 3 pengajuan aktif (dengan normalisasi `LOWER(TRIM(student_name))`) serta pengecekan duplikasi ramah-API (`422`) dipusatkan pada metode `InternshipController::ensureBusinessRules()` yang dipanggil oleh `store()` maupun `update()` (dengan pengecualian `$ignoreId = $internship->id` saat `update()`). Dengan demikian, perilaku di SQLite (CI) dan PostgreSQL (produksi) identik 100% dan celah bypass lewat `update()` tertutup sepenuhnya.

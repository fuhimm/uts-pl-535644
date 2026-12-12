# Plan Implementasi — Batas Kuota Pengajuan Magang Aktif & Pencegahan Duplikasi

Setiap langkah di bawah bersifat atomik (dapat diverifikasi selesai atau gagal secara mandiri tanpa membuka langkah lain) dan dipetakan **1 langkah = 1 commit** pada branch `feat/tugas-8-quota-magang`.

| No | Langkah | Kriteria Selesai (Verifikasi Mandiri) | Commit |
| :-: | :--- | :--- | :--- |
| 1 | Tulis spesifikasi produk (`PRD.md`) & panduan kontributor (`AGENTS.md`) | `PRD.md` <= 1 halaman memuat Masalah, Pengguna, Out of Scope, serta AC-1 s.d. AC-5 yang dapat diuji gagal/lulus. | `cac1074` — `docs(spec): add PRD.md and AGENTS.md for active internship quota feature` |
| 2 | Rancang skema data (`erd.md`) & migrasi kendala database | `erd.md` lengkap dan migrasi menambahkan `UNIQUE (student_name, company_name, position)` + indeks `(student_name, status)` yang sukses pada `php artisan migrate`. | `71ee09d` — `feat(db): add erd.md and unique constraint migration for internships` |
| 3 | Tulis kontrak API (`openapi.yaml`) | `openapi.yaml` valid (OpenAPI 3.0.3) mendefinisikan endpoint `/internships` dan `/internships/{internship}` beserta skema response `200`, `201`, `401`, `404`, dan `422` (kuota & duplikasi). | `16c4322` — `docs(api): add OpenAPI 3.0 contract for internship quota and duplicate validation` |
| 4 | Tulis rencana pengerjaan (`plan.md`) | `plan.md` berisi 6 langkah terverifikasi yang dipetakan satu-ke-satu dengan riwayat commit Git. | `093d882` — `docs(plan): add 6-step implementation plan in plan.md` |
| 5 | Tulis Feature test terlebih dahulu (`InternshipQuotaTest.php`) — **Test-First (MERAH)** | Semua AC (AC-1 s.d. AC-4) tertulis sebagai tes otomatis; eksekusi `php artisan test` terbukti **MERAH** pada pengujian kuota & duplikasi sebelum kode fitur ditulis. | `fd7560a` — `test(quota): add failing feature tests for active quota limit and uniqueness` |
| 6 | Implementasikan validasi kuota & duplikasi di Backend (`InternshipController`) + pesan error `422` di Frontend (`InternshipDashboard.vue`) — **HIJAU** | Tanpa mengubah `InternshipQuotaTest.php`, `php artisan test` seluruhnya **HIJAU** (13 passed, 48 assertions), `npm run build` sukses, dan UI Vue menampilkan pesan `422` jelas saat pengajuan aktif ke-4 dikirim lewat Docker Compose. | `1f6325b` — `feat(quota): enforce max 3 active internships and surface 422 errors in Vue UI` |

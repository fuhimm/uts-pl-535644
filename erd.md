# ERD & Skema Basis Data — SIMagang UGM

## Diagram Relasi Entitas (Mermaid)

```mermaid
erDiagram
    users ||--o{ personal_access_tokens : "memiliki (morph tokenable)"
    users {
        bigint id PK
        varchar name "NOT NULL"
        varchar email "NOT NULL, UNIQUE"
        timestamp email_verified_at "NULL"
        varchar password "NOT NULL"
        varchar remember_token "NULL"
        timestamp created_at
        timestamp updated_at
    }

    personal_access_tokens {
        bigint id PK
        varchar tokenable_type "NOT NULL"
        bigint tokenable_id "NOT NULL"
        varchar name "NOT NULL"
        varchar token "NOT NULL, UNIQUE (64)"
        text abilities "NULL"
        timestamp last_used_at "NULL"
        timestamp expires_at "NULL"
        timestamp created_at
        timestamp updated_at
    }

    internships {
        bigint id PK
        varchar student_name "NOT NULL"
        varchar company_name "NOT NULL"
        varchar position "NOT NULL"
        date start_date "NOT NULL"
        enum status "NOT NULL, IN ('Pending','Diterima','Selesai'), DEFAULT 'Pending'"
        timestamp created_at
        timestamp updated_at
    }
```

## Detail Kendala Database (Constraints & Indexes)

| Tabel | Nama Kendala / Indeks | Definisi | Tujuan Penegakan di Basis Data |
| :--- | :--- | :--- | :--- |
| `users` | `users_email_unique` | `UNIQUE (email)` | Mencegah akun ganda dengan alamat email yang sama. |
| `personal_access_tokens` | `personal_access_tokens_token_unique` | `UNIQUE (token)` | Menjamin setiap hash token Sanctum bersifat unik. |
| `internships` | `internships_student_company_position_unique` | `UNIQUE (student_name, company_name, position)` | **Kendala baru Tugas 8**: menegakkan larangan duplikasi pengajuan mahasiswa pada perusahaan dan posisi yang sama langsung di lapisan basis data (PostgreSQL & SQLite), bukan hanya di validasi kode aplikasi. |
| `internships` | `internships_student_status_index` | `INDEX (student_name, status)` | Mempercepat perhitungan jumlah pengajuan aktif (`Pending`, `Diterima`) per mahasiswa saat validasi kuota maksimal 3. |

## Catatan Desain
- Kendala `NOT NULL` pada `student_name`, `company_name`, `position`, `start_date`, `status` serta domain nilai `status` (`Pending`, `Diterima`, `Selesai`) sudah ditegakkan sejak migrasi awal `2026_10_20_000001_create_internships_table.php`.
- Migrasi baru `2026_11_20_000001_add_unique_constraint_to_internships_table.php` menambahkan kendala `UNIQUE (student_name, company_name, position)` dan indeks `(student_name, status)` agar kompatibel penuh di PostgreSQL 16 (produksi) maupun SQLite (CI/PHPUnit).

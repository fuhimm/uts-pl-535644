# AGENTS.md — Panduan Kontributor & Agen AI (`uts-pl-535644`)

## Ringkasan Arsitektur
- **Backend (`backend/`)**: Laravel 13, Sanctum token auth, FrankenPHP (`dunglas/frankenphp:1.4-php8.3-alpine`, port `8000`). Tes otomatis memakai SQLite in-memory (`phpunit.xml`), produksi Docker memakai PostgreSQL 16 (`db`).
- **Frontend (`frontend/`)**: Vue 3 + Vite + Axios, multi-stage build ke Nginx (`nginx:1.27-alpine`, host port `8080`, reverse proxy `/api/` ke `backend:8000`).

## Perintah Penting
- Tes backend: `cd backend && php artisan test`
- Build frontend: `cd frontend && npm run build`
- Jalankan stack lokal: `docker compose up -d --build`

## Aturan Wajib
1. Jangan pernah meng-commit `.env`, password, token, atau `APP_KEY`.
2. Jangan push langsung ke `main` atau `dev`; gunakan branch fitur dan buka Pull Request ke `dev`.
3. Untuk fitur baru, ikuti urutan **Spec-First & Test-First**: `PRD.md` → `erd.md` + migrasi → `openapi.yaml` → `plan.md` → commit tes (MERAH) → commit kode (HIJAU).
4. Pastikan semua migrasi dan logika database kompatibel dengan **SQLite** (CI/PHPUnit) sekaligus **PostgreSQL 16** (Docker produksi).

# AUDIT.md — Audit Keamanan Repositori SIMagang UGM (`uts-pl-535644`)

**Cakupan:** Kondisi gabungan hasil Tugas 6, 7, dan 8 pada branch `feat/tugas-9-security-audit`.  
**Metode:** Pemeriksaan riwayat Git (`git log --all`), peninjauan `Dockerfile`/`.dockerignore`/`docker-compose.yml`/`nginx.conf`/kode aplikasi, serta pemindaian Trivy (`trivy fs` dan `trivy image` dengan `aquasec/trivy:0.58.1`, severity `CRITICAL,HIGH`).

---

## 1. Temuan Audit

| No | Kategori | Temuan Nyata | Keparahan |
| :-: | :--- | :--- | :--- |
| 1 | Rahasia & Kredensial | `LoginView.vue` mengisi otomatis `password123` dan menampilkannya secara terbuka di footer login; `postman_collection.json` dan `DatabaseSeeder.php` menuliskan `password123` secara *hardcoded*. (Riwayat Git tidak pernah mengandung `.env`, `APP_KEY`, atau token produksi). | Sedang |
| 2 | Container Root & Image | `backend/Dockerfile` dan `frontend/Dockerfile` sebelumnya berjalan sebagai `root` (`USER` tidak diatur) dan belum mengunci *digest* SHA256. | Tinggi |
| 3 | `.dockerignore` | `backend/.dockerignore` dan `frontend/.dockerignore` sebelumnya belum mengecualikan `tests/`, `phpunit.xml`, `*.test.js`, dan `Dockerfile`. | Rendah |
| 4 | Kerentanan Dependensi (`trivy fs`) | Pemindaian awal menemukan **3 CVE `HIGH`**: `laravel/framework` v13.37.0 (`CVE-2026-142610`, `CVE-2026-142612`) dan `follow-redirects` 1.16.1 (`CVE-2026-116689`). | Tinggi |
| 5 | Kerentanan Image (`trivy image`) | Pemindaian awal image frontend (`nginxinc/nginx-unprivileged:1.27-alpine`) menemukan **78 CVE** (`3 CRITICAL`, `75 HIGH`) pada paket OS Alpine (`brotli-libs`, `busybox`, `c-ares`, `curl`, dll.). | Kritis |
| 6 | Eksposur Jaringan | `docker-compose.yml` sebelumnya mempublikasikan port `8000:8000` milik `backend` langsung ke host, memintas reverse proxy Nginx dan membuka akses langsung ke `/metrics`. | Tinggi |

---

## 2. Perbaikan yang Dilakukan
1. **Higiene Kredensial:** Menghapus nilai bawaan `password123` dari `LoginView.vue` (dan footer UI), mengganti kredensial di `postman_collection.json` menjadi variabel `{{admin_email}}`/`{{admin_password}}`, serta memindahkan akun seeder di `DatabaseSeeder.php` ke env `SEED_ADMIN_EMAIL`/`SEED_ADMIN_PASSWORD` (terdokumentasi di `.env.example`). *(Catatan: untuk deployment nyata, langkah pertama bila kredensial sempat terekspos adalah rotasi nilai, bukan sekadar menghapus dari riwayat).*
2. **Non-Root Container & Digest Pinning:**
   - **Backend (`backend/Dockerfile`):** Mengunci digest SHA256 `dunglas/frankenphp:1.4-php8.3-alpine` dan `composer:2.8`, menjalankan `apk upgrade --no-cache`, melepas capability root (`setcap -r /usr/local/bin/frankenphp`), menyiapkan `XDG_CONFIG_HOME=/tmp/caddy-config`, `XDG_DATA_HOME=/tmp/caddy-data`, `COPY --chown=appuser:appgroup`, dan berjalan sebagai **`USER appuser`** (terbukti via `docker exec ... whoami` → `appuser`).
   - **Frontend (`frontend/Dockerfile` & `nginx.conf`):** Mengunci digest `node:20-alpine` dan bermigrasi ke `nginxinc/nginx-unprivileged:1.27-alpine` (`apk upgrade --no-cache`, `listen 8080`, **`USER nginx`**, terbukti `whoami` → `nginx`), plus header keamanan (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`).
3. **`.dockerignore` & Trivy CI:** Memblokir `.git`, `.env*`, `node_modules`, `vendor`, `tests/`, `phpunit.xml`, dan `*.test.js` pada backend & frontend. Menambahkan `.github/workflows/trivy.yml` (berjalan saat `push`, `pull_request`, dan terjadwal mingguan `cron: '0 2 * * 1'`, severity `CRITICAL,HIGH`, `--ignore-unfixed`).
4. **Penambalan CVE:** Memperbarui `laravel/framework` (`v13.37.0` → `v13.46.0`), `follow-redirects`, serta paket OS Alpine di kedua image. Hasil pemindaian ulang Trivy: **`0 CRITICAL, 0 HIGH`** pada `trivy fs`, `utskepl-backend:latest`, dan `utskepl-frontend:latest`.
5. **Pengerasan Port Compose:** Menghapus `ports: 8000:8000` dari `backend`; seluruh trafik publik wajib lewat `frontend` (`:8080`).

---

## 3. Hal yang Sengaja Dibiarkan & Alasannya
- **Port `8080:8080` pada `frontend`:** Dipertahankan sebagai satu-satunya pintu masuk HTTP aplikasi web (reverse proxy `/api/` dan `/health`, memblokir `/metrics` dengan `403`).
- **Port `127.0.0.1:9090` (Prometheus) & `127.0.0.1:3000` (Grafana) di `compose.monitoring.yaml`:** Dipertahankan khusus pada *loopback* lokal agar operator dapat mengakses dashboard/alert tanpa mengeksposnya ke jaringan luar; port `db` (5432), `backend` (8000), `cadvisor` (8080), dan `node-exporter` (9100) tetap 100% internal.
- **`cadvisor` menggunakan `privileged: true` dan mount read-only `/var/run/docker.sock`, `/sys`, `/var/lib/docker`:** Sengaja dipertahankan karena cAdvisor memerlukan akses baca cgroups/runtime Docker untuk metrik CPU & memori; risikonya dibatasi dengan mount `:ro`, tanpa port host, dan hanya aktif saat `compose.monitoring.yaml` dijalankan.
- **Penyimpanan token Sanctum di `localStorage` & HTTP tanpa TLS lokal:** Sengaja dibiarkan pada lingkungan kuliah lokal (`localhost`) demi kompatibilitas SPA + Axios UTS; pada produksi nyata wajib memakai HTTPS (TLS termination di reverse proxy/ingress) serta cookie `HttpOnly`/`Secure`.
- **`--ignore-unfixed` pada `.github/workflows/trivy.yml`:** Dipakai agar pipeline CI tidak terblokir permanen oleh CVE hulu yang belum memiliki patch resmi, sambil tetap melaporkan dan memblokir seluruh CVE `CRITICAL`/`HIGH` yang sudah memiliki perbaikan.

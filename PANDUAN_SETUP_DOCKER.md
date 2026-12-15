# 🐳 Panduan Setup & Deployment Project PetCare (Docker)

Dokumen ini mencakup dua skenario lengkap menjalankan **PetCare Dashboard** dengan Docker:
1. **Mode Development Lokal** (`docker-compose.yml`) — untuk pengerjaan di laptop/PC.
2. **Mode Production VPS** (`docker-compose.prod.yml`) — konfigurasi yang dipakai live di **`https://petcareku.web.id`** (Ubuntu 24.04 + Nginx + PHP-FPM 8.4 + Reverb + MySQL 8 + Cloudflare Origin SSL).

> [!NOTE]
> ### 🐾 STATUS PROJECT: FASE 0–12 TUNTAS (LIVE PRODUCTION + BUKU VAKSIN DIGITAL & SRS/SDD v2.0)
> - **Backend:** Laravel 13 (PHP 8.4), Sanctum 4 (`PUT /auth/password`), Laravel Reverb (`petcare-reverb`), **18 migrasi**, **13 controller** (termasuk `VaccinationRecordController` Buku Vaksin Digital & `PortalController`), **5 service**, **155 file PHP** (`FAILED=0` `php -l`), serta **16 Feature suites (`158` test methods)** + 1 Unit test & Laravel Pint siap uji di Docker.
> - **Frontend (`frontend/`):** React 19, Vite 8, Tailwind CSS v4, custom vector brand `PetCareLogo`, **18 halaman** (Staf Dashboard + **Buku Vaksin Digital** + Customer Portal `/portal/*` + Login/Register + Change Password Modal + 404), **14 suite Vitest (`44` tests)** lulus, `oxlint` **0 warnings/errors** (`86` file), & `vite build` bersih (`2.51s`, `3.089` modul).
> - **Production Live:** `https://petcareku.web.id` berjalan pada 5 container Docker (`nginx`, `app`, `reverb`, `scheduler`, `db`).

---

## Bag. 1 — Mode Development Lokal (`docker-compose.yml`)

### Prasyarat Lokal
1. **Git** ([Download Git](https://git-scm.com/downloads))
2. **Docker Desktop** (pastikan berstatus *Running*)
3. **Node.js 20+** (untuk menjalankan `npm run dev` pada `frontend/`)

### Langkah Setup Lokal
1. **Clone & masuk folder project:**
   ```bash
   git clone https://github.com/mpkhai334-sys/Petcare.git petcare
   cd petcare
   ```
2. **Salin `.env` backend:**
   ```bash
   # Linux / macOS / Git Bash
   cp backend/.env.example backend/.env

   # Windows PowerShell
   copy backend\.env.example backend\.env
   ```
3. **Nyalakan 3 container dev (`db`, `app`, `reverb`):**
   ```bash
   docker compose up -d --build
   ```
   - Backend API: `http://localhost:8000/api/v1`
   - WebSocket Reverb: `ws://localhost:8080`
   - MySQL 8: `127.0.0.1:3307`
4. **Setup awal Laravel (1x saja):**
   ```bash
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate:fresh --seed
   ```
5. **Jalankan Frontend React:**
   ```bash
   cd frontend
   cp .env.example .env   # Windows CMD/PS: copy .env.example .env
   npm install
   npm run dev
   ```
   Buka `http://localhost:5173`. Akun seeder lokal: `admin@petcare.id` / `andi@petcare.id` (password: `password`), atau daftar mandiri sebagai pemilik hewan melalui `http://localhost:5173/register` untuk mengakses **Customer Portal** (`/portal`).

### Verifikasi Lokal
```bash
# Backend (158 Feature tests + 1 Unit test)
docker compose exec app php artisan test --compact
docker compose exec app vendor/bin/pint --test

# Frontend (14 suites / 44 tests + oxlint 86 files + Vite production build)
cd frontend
npm run lint
npm test
npm run build
```

### WebSocket Server Laravel Reverb (Aktif Otomatis di Docker)
Paket `laravel/reverb` dan konfigurasi `backend/config/reverb.php` sudah terpasang penuh. Saat menjalankan `docker compose up -d`, container `petcare-reverb` otomatis berjalan di `ws://localhost:8080` dengan `BROADCAST_CONNECTION=reverb`. Tidak perlu menjalankan `php artisan serve` ataupun `php artisan reverb:start` secara manual saat menggunakan Docker.

---

## Bag. 2 — Mode Production VPS (`docker-compose.prod.yml`)

Arsitektur production memakai **5 container**:
- `petcare-prod-nginx` — Nginx 1.27 Alpine + hasil build React SPA (`dist/`), terminate HTTPS port `443` dengan Cloudflare Origin Certificate, reverse proxy `/api` & `/up` ke PHP-FPM (`app:9000`), dan `/app` ke Reverb WebSocket (`reverb:8080`).
- `petcare-prod-app` — PHP-FPM 8.4 Alpine + OPcache (`backend/Dockerfile.prod`), `composer install --no-dev`, non-root worker `www-data`.
- `petcare-prod-reverb` — Laravel Reverb WebSocket server (hanya internal network port `8080`).
- `petcare-prod-scheduler` — `php artisan schedule:work` untuk pruning token Sanctum harian.
- `petcare-prod-db` — MySQL 8.0 di-tuning hemat RAM (`--innodb-buffer-pool-size=256M --performance-schema=OFF`), tanpa port publik ke internet.

### 1. Persiapan Server VPS (Ubuntu 24.04 LTS — Min. 2 vCPU / 2 GB RAM / 20 GB SSD)
```bash
# Buat Swap 2 GB (wajib untuk VPS RAM 2 GB)
fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab

# Update sistem, install dependency, & aktifkan firewall UFW
apt update && apt upgrade -y
apt install -y curl git ufw
ufw allow OpenSSH && ufw allow 80/tcp && ufw allow 443/tcp && ufw --force enable

# Install Docker Engine & Compose Plugin
curl -fsSL https://get.docker.com | sh
docker --version && docker compose version
```

### 2. Pengaturan Cloudflare
1. **DNS → Records:**
   - `A` record: Name `@`, IPv4 `<IP_VPS>`, **Proxied** (awan oranye).
   - `CNAME` record: Name `www`, Target `<domain-anda>`, **Proxied** (awan oranye).
2. **SSL/TLS → Overview:** Wajib pilih **`Full (strict)`** (jangan `Flexible`).
3. **Network → WebSockets:** Pastikan aktif (**ON**).
4. **SSL/TLS → Origin Server → Create Certificate:** Buat Origin Certificate (RSA 2048, 15 tahun), lalu simpan di VPS:
   - `/opt/petcare/deploy/nginx/certs/origin.pem`
   - `/opt/petcare/deploy/nginx/certs/origin.key` (`chmod 600`)

### 3. Clone Repo & Buat `.env.prod` di VPS
```bash
git clone https://github.com/mpkhai334-sys/Petcare.git /opt/petcare
cd /opt/petcare
cp .env.prod.example .env.prod
chmod 600 .env.prod
```
Isi seluruh secret pada `.env.prod` (jangan pakai karakter `$` di password, dan isi `SEED_DEFAULT_PASSWORD` minimal 10 karakter selain `"password"`). Pastikan `VITE_ENABLE_DEMO_LOGIN=false` agar tombol login demo tersembunyi di production.

### 4. Build, Jalankan, Migrasi & Seed
```bash
docker compose -f docker-compose.prod.yml --env-file .env.prod up -d --build
docker compose -f docker-compose.prod.yml --env-file .env.prod ps
docker compose -f docker-compose.prod.yml --env-file .env.prod exec -u www-data app php artisan migrate --force
docker compose -f docker-compose.prod.yml --env-file .env.prod exec -u www-data app php artisan db:seed --force
```

### 5. Cheat Sheet Operasional Production
```bash
# Update kode terbaru dari GitHub
cd /opt/petcare
git pull origin main
docker compose -f docker-compose.prod.yml --env-file .env.prod up -d --build

# Jalankan migrasi baru (jika ada)
docker compose -f docker-compose.prod.yml --env-file .env.prod exec -u www-data app php artisan migrate --force

# Pantau log container
docker compose -f docker-compose.prod.yml --env-file .env.prod logs -f --tail=50 app reverb nginx

# Backup database MySQL
docker compose -f docker-compose.prod.yml --env-file .env.prod exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -u root "$MYSQL_DATABASE"' > backup_$(date +%Y%m%d).sql
```

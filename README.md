# 🐾 PetCare Dashboard

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel">
  <img src="https://img.shields.io/badge/React-19.x-61DAFB?style=for-the-badge&logo=react&logoColor=black" alt="React">
  <img src="https://img.shields.io/badge/MySQL-8.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/Vite-8.x-646CFF?style=for-the-badge&logo=vite&logoColor=white" alt="Vite">
  <img src="https://img.shields.io/badge/Docker-Production-2496ED?style=for-the-badge&logo=docker&logoColor=white" alt="Docker">
  <img src="https://img.shields.io/badge/Status-Live%20Production-10B981?style=for-the-badge" alt="Status">
</p>

> **Dashboard manajemen klinik hewan & portal pelanggan** berbasis web untuk Admin Klinik, Dokter Hewan, dan Pemilik Hewan (`customer`). Kelola booking anti-bentrok, reservasi ruangan, rekam medis digital (EMR), **Buku Vaksin Digital**, analitik klinik, dan konsultasi chat realtime dalam satu platform terintegrasi.
>
> 🌐 **Live Production:** [https://petcareku.web.id](https://petcareku.web.id)

> [!NOTE]
> ### 🐾 STATUS PENGEMBANGAN: FASE 0–12 TUNTAS (LIVE PRODUCTION + BUKU VAKSIN DIGITAL & SRS/SDD v2.0)
> Seluruh fase pengembangan, audit keamanan/concurrency, fitur Buku Vaksin Digital, dokumen SRS/SDD v2.0 + 9 diagram SVG, pengujian otomatis, hingga deployment produksi telah diselesaikan dan diverifikasi:
> - **Fase 0–2:** Infrastruktur Docker (dev & production), **18 file migrasi database** (11 model domain relasional + tabel sistem, FK `RESTRICT`, composite index, snapshot `bookings.price`, tabel `vaccination_records`), Factory, dan `DatabaseSeeder` bebas Faker dengan guard `SEED_DEFAULT_PASSWORD`.
> - **Fase 3:** Autentikasi Sanctum (`register`, `login`, `logout`, `me`, `PUT /auth/password` ganti kata sandi mandiri), proteksi brute-force & timing side-channel, global `throttle:api`, `EnsureUserIsActive` (`ACCOUNT_DEACTIVATED`), `SecurityHeadersMiddleware`, dan token pruning harian via scheduler.
> - **Fase 4:** CRUD Master Data lengkap (`owners`, `pets`, `services`, `rooms`, `users`, `/doctors`), RBAC 3-role (`admin`, `doctor`, `customer`), locking transaksional `destroy()` dengan guard `409 Conflict`.
> - **Fase 5:** Modul Booking Janji Temu dengan deteksi bentrok dokter & hewan (`lockForUpdate`, retry loop MySQL 8 `REPEATABLE READ`), kode otomatis `BK-YYYYMMDD-NNN`, state machine, & sinkronisasi reservasi ruangan.
> - **Fase 6 & 6B:** Modul Reservasi Ruangan (`/reservations`, `/reservations/availability`), Rekam Medis / EMR (`/medical-records`) khusus dokter dengan penyimpanan lampiran private (`local` disk + endpoint download terautentikasi), serta **Buku Vaksin Digital (`/vaccinations`, `/portal/vaccinations`)**.
> - **Fase 7:** Endpoint Dashboard Analitik (`/dashboard/*`: summary, top-treatments, schedule, visits-trend SQL aggregation, species-distribution) dengan isolasi scoping `admin` vs `doctor`.
> - **Fase 8:** Chat Konsultasi Realtime (`/conversations/*`, `/portal/conversations/*`) berbasis **Laravel Reverb** (`MessageSent`, `ConversationUpdated`), 5 actor-scoped private channels di `routes/channels.php` (anti post-reassignment eavesdropping), & lampiran private terautentikasi.
> - **Fase 9–10 + Customer Portal:** Frontend React 19 + Vite 8 + Tailwind CSS v4 mencakup custom SVG brand `PetCareLogo`, ganti kata sandi (`ChangePasswordModal`), halaman Staf + **Buku Vaksin Digital (`VaccinationsPage`, `PortalVaccinationsPage`)**, Customer Portal (`/portal/*`), Axios Interceptor (`isSameApiOrigin` + Blob JSON decoder + cross-tab sync), Echo singleton, `ErrorBoundary`, & auto-hide tombol demo di production (`VITE_ENABLE_DEMO_LOGIN=false`).
> - **Fase 11 (QA, SRS/SDD, & Audit Hardening):** **16 Feature suites (`158` PHPUnit Feature test methods)** + 1 Unit test (termasuk `ClinicWorkflowTest`, `AuditRegressionTest`, `CustomerPortalTest`, `VaccinationRecordTest` — `155` file PHP lolos `php -l`), **14 suite Vitest (`44` tests)** lulus, `oxlint` **0 error/warning** (`86` file), build Vite bersih (`2.51s`, `3.089` modul), Postman Collection (**13 folder, 96 request**), serta [Dokumen SRS & SDD v2.0 + 9 Diagram SVG](docs/SRS_SDD_PETCARE_TERINTEGRASI.md).
> - **Fase 12 (Production Deployment):** Live di **`https://petcareku.web.id`** pada Cloud VPS Ubuntu 24.04 LTS (2 vCPU, 2 GB RAM + 2 GB Swap, 20 GB SSD) dengan 5 container Docker (`nginx`, `app` PHP-FPM 8.4 + OPcache, `reverb`, `scheduler`, `db` MySQL 8.0) di belakang **Cloudflare Proxy + Origin SSL (`Full (strict)`)**.

---

## 📋 Daftar Isi

- [Fitur Utama](#-fitur-utama)
- [Tech Stack](#-tech-stack)
- [Struktur Folder](#-struktur-folder)
- [Deployment Production (VPS + Docker + Cloudflare)](#-deployment-production-vps--docker--cloudflare)
- [Dokumentasi & Laporan](#-dokumentasi--laporan)
- [Prasyarat](#-prasyarat)
- [Instalasi](#-instalasi)
- [Akun Default (Seeder)](#-akun-default-seeder)
- [API Endpoints](#-api-endpoints)
- [Role & Akses](#-role--akses)
- [Progress Pengerjaan](#-progress-pengerjaan)
- [Lisensi](#-lisensi)

---

## ✨ Fitur Utama

| Modul | Deskripsi |
|---|---|
| **Dashboard Analitik** | Statistik ringkasan, top layanan, jadwal harian staf & ruangan, grafik tren kunjungan & distribusi spesies (Recharts) |
| **Manajemen Pasien & Katalog** | CRUD pemilik hewan (`owners`), hewan peliharaan (`pets`), layanan (`services`), ruangan (`rooms`), dan akun staf (`users`) |
| **Booking Anti-Bentrok** | Penjadwalan janji temu dengan deteksi bentrok dokter & hewan, kode unik `BK-YYYYMMDD-NNN`, dan state machine status |
| **Reservasi Ruangan** | Manajemen slot ruang bedah, dental, dan pemeriksaan beserta cek ketersediaan timeline harian |
| **Rekam Medis (EMR)** | Pencatatan diagnosa, tindakan, resep, kontrol ulang, serta upload lampiran medis private (khusus dokter) |
| **Buku Vaksin Digital** | Pencatatan vaksinasi, nomor batch, jadwal booster berikutnya, & filter pengingat (`/vaccinations` & `/portal/vaccinations`) |
| **Chat Konsultasi Realtime** | Percakapan 2 arah realtime antara staf klinik dan pemilik hewan via Laravel Reverb (`wss://`) lengkap dengan lampiran private |
| **Customer Portal (`/portal/*`)** | Portal mandiri bagi pemilik hewan (`customer`) untuk daftar akun, kelola hewan, booking, cek EMR, Buku Vaksin Digital, & chat klinik |

---

## 🛠 Tech Stack

### Backend & Realtime
- **Laravel 13** (PHP 8.3+ / Production Docker **PHP-FPM 8.4 Alpine + OPcache**)
- **Laravel Sanctum 4** — Token-based authentication dengan expiration & pruning terjadwal
- **Laravel Reverb** — Realtime WebSocket server (`php artisan reverb:start`), event `MessageSent` & `ConversationUpdated`, serta private channel authorization (`routes/channels.php`)
- **MySQL 8.0** (Production & Docker) / SQLite `:memory:` (PHPUnit 12)

### Frontend
- **React 19** + **Vite 8** + **React Router 7**
- **Tailwind CSS v4** (`@tailwindcss/vite`) — Tema teal + indigo/slate dengan vector logo `PetCareLogo`
- **TanStack React Query 5** + **Axios** — Caching server state, interceptor token & error decoding
- **React Hook Form** + **Zod 4** — Validasi skema form
- **Laravel Echo** + **Pusher JS** — Klien WebSocket realtime terhubung ke Laravel Reverb via `wss://`
- **Recharts** & **Lucide React** — Visualisasi data & ikon UI

### Infrastruktur Production
- **Docker Compose Production (`docker-compose.prod.yml`)** — 5 container terisolasi (`nginx`, `app`, `reverb`, `scheduler`, `db`)
- **Nginx 1.27 Alpine** — Static SPA serving, FastCGI ke PHP-FPM, reverse proxy WebSocket `/app` (port 443), & restorasi IP asli Cloudflare (`CF-Connecting-IP`)
- **Cloudflare DNS & Proxy** — SSL/TLS **`Full (strict)`** dengan **Cloudflare Origin Certificate**, WebSockets `wss://`, & proteksi DDoS

---

## 📁 Struktur Folder

```text
petcare/
├── backend/                          # Laravel 13 API & Reverb
│   ├── app/
│   │   ├── Events/                   # MessageSent, ConversationUpdated (ShouldBroadcastNow)
│   │   ├── Http/
│   │   │   ├── Controllers/Api/      # 13 API Controllers (termasuk PortalController & VaccinationRecordController)
│   │   │   ├── Middleware/           # RoleMiddleware, EnsureUserIsActive, SecurityHeadersMiddleware
│   │   │   ├── Requests/             # FormRequest validation classes (termasuk ChangePassword & Vaccination)
│   │   │   └── Resources/            # 12 API Resources (termasuk VaccinationRecordResource & PublicStaffResource)
│   │   ├── Models/                   # 11 Eloquent Models (termasuk VaccinationRecord)
│   │   └── Services/                 # BookingService, ReservationService, MedicalRecordService, DashboardService, ChatService
│   ├── config/                       # app.php, broadcasting.php, cors.php, filesystems.php, reverb.php, sanctum.php
│   ├── database/
│   │   ├── migrations/               # 18 file migrasi (skema inti + hardening + role customer + vaccination_records)
│   │   ├── seeders/                  # DatabaseSeeder (bebas Faker, data klinik Indonesia, guard SEED_DEFAULT_PASSWORD)
│   │   └── factories/                # 11 Model factories untuk pengujian
│   ├── docker/                       # php-prod.ini, zz-petcare.conf (PHP-FPM pool), entrypoint.prod.sh
│   ├── routes/                       # api.php, channels.php, console.php, web.php
│   ├── tests/Feature/                # 16 suite PHPUnit Feature (158 test methods) + 1 Unit test
│   ├── Dockerfile                    # Image development
│   └── Dockerfile.prod               # Image production (PHP-FPM 8.4 Alpine + OPcache + composer --no-dev)
├── frontend/                         # React 19 + Vite 8 + Tailwind CSS v4
│   ├── .env.example
│   ├── public/favicon.svg            # Ikon brand stethoscope-cat SVG
│   └── src/
│       ├── api/                      # client.js + 9 modul API domain (termasuk vaccinations.js & portal.js)
│       ├── components/               # AppLayout, PortalLayout, Sidebar, Topbar, ChangePasswordModal, PetCareLogo, & UI primitives
│       ├── config/                   # Konfigurasi navigasi berbasis role
│       ├── context/                  # AuthContext (sync lintas tab) & ToastContext
│       ├── hooks/                    # useAuth, useToast
│       ├── lib/                      # echo.js, queryClient.js, format.js, navigation.js, status.js, storage.js
│       ├── pages/                    # 9 halaman staf (termasuk VaccinationsPage) + Login, Register, 404 + portal/ (6 halaman)
│       ├── routes/                   # AppRoutes, ProtectedRoute, GuestRoute, RoleRoute
│       └── test/                     # Setup Vitest & AuditRegression.test.jsx (total 14 suites / 44 tests)
├── deploy/
│   └── nginx/
│       ├── Dockerfile                # Multi-stage Node 22 build frontend -> Nginx 1.27 Alpine
│       ├── default.conf.template     # Reverse proxy SPA + /api (FastCGI) + /app (Reverb WSS) + Origin SSL
│       └── certs/                    # Folder mount Cloudflare Origin Cert di VPS (origin.pem & origin.key di-ignore Git)
├── docs/                             # SRS & SDD v2.0, 9 diagram SVG (docs/diagrams/), CRUD API, QA Fase 11, Postman (13 folder)
│   └── diagrams/                     # 01_bpmn .. 09_erd SVG resolusi tinggi sinkron kode aktual
├── .env.prod.example                 # Template environment production (salin jadi .env.prod di VPS)
├── docker-compose.yml                # Compose development lokal
├── docker-compose.prod.yml           # Compose production VPS (5 containers)
├── PANDUAN_SETUP_DOCKER.md           # Panduan lengkap Docker lokal & deployment VPS production
├── LAPORAN_PROGRESS_UTS.md           # Laporan progress kelompok Ambalogi
└── README.md
```

---

## 🌐 Deployment Production (VPS + Docker + Cloudflare)

Aplikasi ini telah dikonfigurasi siap produksi menggunakan **`docker-compose.prod.yml`** (aktif di **`https://petcareku.web.id`**):

1. **Prasyarat Server:** VPS Linux (Ubuntu 24.04 LTS, minimal 2 vCPU / 2 GB RAM + 2 GB Swap / 20 GB SSD), Docker Engine + Docker Compose plugin, Firewall UFW hanya membuka port `22`, `80`, dan `443`.
2. **Cloudflare:**
   - Tambahkan DNS `A` record (`@` → IPv4 VPS, **Proxied**) dan `CNAME` (`www` → domain utama, **Proxied**).
   - Set **SSL/TLS → `Full (strict)`** dan pastikan **Network → WebSockets** aktif.
   - Buat **Origin Certificate** di **SSL/TLS → Origin Server**, lalu simpan di VPS sebagai `deploy/nginx/certs/origin.pem` dan `deploy/nginx/certs/origin.key` (`chmod 600`).
3. **Konfigurasi Environment:** Salin `.env.prod.example` menjadi `.env.prod` di VPS, isi seluruh secret (`APP_KEY`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, serta `SEED_DEFAULT_PASSWORD` minimal 10 karakter). Pastikan `VITE_ENABLE_DEMO_LOGIN=false` agar tombol quick-fill demo tidak muncul di production.
4. **Build, Jalankan, Migrasi & Seed:**
   ```bash
   docker compose -f docker-compose.prod.yml --env-file .env.prod up -d --build
   docker compose -f docker-compose.prod.yml --env-file .env.prod exec -u www-data app php artisan migrate --force
   docker compose -f docker-compose.prod.yml --env-file .env.prod exec -u www-data app php artisan db:seed --force
   ```

Lihat panduan rinci (termasuk update deploy & troubleshooting) pada [PANDUAN_SETUP_DOCKER.md](PANDUAN_SETUP_DOCKER.md).

---

## 📚 Dokumentasi & Laporan

- [Dokumen Terintegrasi SRS & SDD v2.0 + 9 Diagram SVG (IF301)](docs/SRS_SDD_PETCARE_TERINTEGRASI.md)
- [Panduan Setup Docker (Lokal & Production VPS)](PANDUAN_SETUP_DOCKER.md)
- [Dokumentasi Lengkap CRUD REST API & Matriks Pengujian](docs/LAPORAN_DOKUMENTASI_CRUD_API.md)
- [Laporan Pengujian & QA Fase 11 (Backend & Frontend)](docs/LAPORAN_PENGUJIAN_FASE_11.md)
- [Diagram Workflow & Arsitektur Sistem (Mermaid)](docs/DIAGRAM_WORKFLOW.md)
- [Postman Collection CRUD API (.json)](docs/PetCare_API_CRUD.postman_collection.json)
- [Laporan Progress UTS Kelompok Ambalogi (MD & PDF)](LAPORAN_PROGRESS_UTS.md)

---

## ⚙️ Prasyarat

Untuk pengembangan lokal:

| Tools | Versi Minimum |
|---|---|
| PHP | 8.3+ (Docker menggunakan PHP 8.4) |
| Composer | 2.x |
| Node.js | 20+ (Docker build menggunakan Node 22) |
| MySQL / MariaDB | 8.0 / 10.6+ |
| Docker Desktop / Engine | Rekomendasi utama |

---

## 🚀 Instalasi

> [!TIP]
> **Rekomendasi (Docker):** Jalankan `docker compose up -d --build` di root folder (API di `:8000`, Reverb WebSocket di `:8080`, MySQL di `127.0.0.1:3307`) lalu `npm run dev` di folder `frontend/`. Lihat panduan lengkap di [PANDUAN_SETUP_DOCKER.md](PANDUAN_SETUP_DOCKER.md).

### Menjalankan Automated Test & Verifikasi

```bash
# Backend (158 Feature tests pada 16 suites + 1 Unit test + Laravel Pint)
cd backend
php artisan test --compact
vendor/bin/pint --test

# Frontend (14 suites / 44 Vitest tests + oxlint 0 warnings/errors pada 86 file + Vite production build)
cd ../frontend
npm run lint
npm test
npm run build
```

---

## 🔑 Akun Default (Seeder)

- **Mode Lokal (`APP_ENV=local`):** Password default seeder adalah `password`.
- **Mode Production (`APP_ENV=production`):** Password **wajib** diset melalui `SEED_DEFAULT_PASSWORD` (minimal 10 karakter, bukan `"password"`) di `.env.prod`; seeder akan menolak berjalan bila masih memakai password lemah.

| Role | Email | Keterangan |
|---|---|---|
| Admin | `admin@petcare.id` | Akses penuh operasional, master data, & manajemen staf |
| Dokter | `andi@petcare.id` | Spesialis Bedah Hewan |
| Dokter | `sari@petcare.id` | Spesialis Dermatologi Hewan |
| Dokter | `budi@petcare.id` | Spesialis Gigi & Mulut Hewan |
| Customer | Daftar via `/register` | Pemilik hewan mengakses `/portal/*` |

---

## 📡 API Endpoints

Base URL: `/api/v1`

| Method | Endpoint | Akses | Keterangan |
|---|---|---|---|
| POST | `/auth/register` | Public | Pendaftaran akun customer (`customer`) + bearer token (rate limited) |
| POST | `/auth/login` | Public | Login (`admin`, `doctor`, `customer`), return bearer token (rate limited) |
| POST | `/auth/logout` | Auth | Logout & cabut token aktif |
| GET | `/auth/me` | Auth (Active) | Profil user login |
| PUT | `/auth/password` | Auth (Active) | Ganti kata sandi mandiri (verifikasi sandi lama + revoke token perangkat lain, rate limited) |
| GET, POST, PUT/PATCH | `/owners`, `/owners/{id}` | Admin & Doctor | Lihat, cari, tambah, dan ubah data pemilik |
| GET | `/owners/{id}/pets` | Admin & Doctor | Daftar hewan milik pemilik tertentu |
| DELETE | `/owners/{id}` | Admin | Hapus pemilik (`409` jika masih punya relasi) |
| GET, POST, PUT/PATCH | `/pets`, `/pets/{id}` | Admin & Doctor | Lihat, filter, tambah, dan ubah data hewan |
| DELETE | `/pets/{id}` | Admin | Hapus hewan (`409` jika masih punya riwayat) |
| GET | `/services`, `/services/{id}` | Admin & Doctor | Lihat dan filter katalog layanan |
| POST, PUT/PATCH, DELETE | `/services`, `/services/{id}` | Admin | Tambah, ubah, dan hapus layanan |
| GET | `/rooms`, `/rooms/{id}` | Admin & Doctor | Lihat dan filter daftar ruangan |
| POST, PUT/PATCH, DELETE | `/rooms`, `/rooms/{id}` | Admin | Tambah, ubah, dan hapus ruangan |
| GET | `/doctors` | Admin & Doctor | Daftar dokter (default hanya yang aktif) |
| CRUD | `/users`, `/users/{id}` | Admin | Kelola akun staf (`admin` & `doctor`) |
| GET | `/dashboard/summary` | Admin & Doctor | Statistik ringkasan klinik / terfilter dokter |
| GET | `/dashboard/top-treatments` | Admin & Doctor | Peringkat layanan terpopuler & estimasi pendapatan |
| GET | `/dashboard/schedule` | Admin & Doctor | Jadwal dokter & reservasi ruangan aktif per tanggal |
| GET | `/dashboard/visits-trend` | Admin & Doctor | Grafik tren kunjungan & pendapatan (agregasi SQL) |
| GET | `/dashboard/species-distribution` | Admin & Doctor | Distribusi spesies pasien (`dog`, `cat`, `other`) |
| GET, POST | `/bookings` | Admin & Doctor | Lihat & buat janji temu dengan deteksi bentrok jadwal |
| GET, DELETE | `/bookings/{id}` | Admin & Doctor | Detail & batalkan booking aktif (`pending`/`confirmed`) |
| PATCH | `/bookings/{id}/status` | Admin & Doctor | Transisi status booking (`done` khusus dokter; sinkron reservasi ruangan) |
| GET, POST, PUT/PATCH | `/reservations`, `/reservations/{id}` | Admin & Doctor | Kelola reservasi ruangan & deteksi bentrok slot |
| GET | `/reservations/availability` | Admin & Doctor | Cek slot ruangan / timeline harian (`?date=`) |
| PATCH | `/reservations/{id}/status` | Admin & Doctor | Transisi status reservasi (`reserved` → `in_use` → `finished` / `cancelled`) |
| DELETE | `/reservations/{id}` | Admin | Hapus reservasi (`409` jika `in_use`/`finished`) |
| GET | `/medical-records`, `/medical-records/{id}`, `/pets/{id}/medical-records` | Admin & Doctor | Riwayat & detail rekam medis pasien |
| GET | `/medical-records/{id}/attachments/{index}` | Admin & Doctor | Unduh/buka lampiran rekam medis private (`local` disk) |
| POST, PUT/PATCH | `/medical-records`, `/medical-records/{id}` | Doctor | Buat & perbarui rekam medis (EMR + upload lampiran private + sync berat) |
| GET | `/vaccinations`, `/vaccinations/{id}`, `/pets/{id}/vaccinations` | Admin & Doctor | Riwayat Buku Vaksin Digital & jadwal booster pasien |
| POST, PUT/PATCH | `/vaccinations`, `/vaccinations/{id}` | Doctor | Catat & perbarui entri vaksinasi (vaksin, batch, tanggal booster) |
| DELETE | `/vaccinations/{id}` | Admin | Hapus catatan vaksinasi |
| GET, POST | `/conversations` | Admin & Doctor | Daftar inbox percakapan & buat percakapan baru |
| GET | `/conversations/{id}`, `/conversations/{id}/messages` | Admin & Doctor | Detail percakapan & riwayat pesan terpaginasi |
| GET | `/conversations/{id}/messages/{messageId}/attachment` | Admin & Doctor | Unduh/buka lampiran chat private terisolasi |
| POST | `/conversations/{id}/messages` | Admin & Doctor | Kirim pesan staf teks/lampiran private & broadcast event `message.sent` |
| PATCH | `/conversations/{id}/read`, `/conversations/{id}/status` | Admin & Doctor | Tandai terbaca & ubah status percakapan (`open`/`closed`) |
| PATCH, DELETE | `/conversations/{id}/assign`, `/conversations/{id}` | Admin | Tugaskan/pindahkan dokter & hapus percakapan beserta lampiran |
| POST | `/broadcasting/auth` | Auth (Active) | Otorisasi private channel WebSocket Reverb |
| GET, PUT | `/portal/profile` | Customer | Lihat & ubah profil customer sendiri |
| CRUD | `/portal/pets`, `/portal/pets/{id}` | Customer | Kelola hewan peliharaan milik sendiri |
| GET, POST, DELETE | `/portal/bookings`, `/portal/bookings/{id}` | Customer | Booking janji temu mandiri & batalkan booking aktif sendiri |
| GET | `/portal/medical-records`, `/portal/medical-records/{id}/attachments/{index}` | Customer | Baca riwayat rekam medis & unduh lampiran private hewan sendiri |
| GET | `/portal/vaccinations`, `/portal/vaccinations/{id}` | Customer | Baca Buku Vaksin Digital & jadwal booster hewan sendiri |
| GET, POST | `/portal/conversations`, `/portal/conversations/{id}/messages` | Customer | Chat konsultasi realtime 2 arah dengan klinik (`sender_type = 'owner'`) |

---

## 👥 Role & Akses

| Role | Akses |
|---|---|
| `admin` | Kelola penuh master data (`owners`, `pets`, `services`, `rooms`, `users`), semua booking (`create`, `read`, `confirm`, `cancel`), reservasi ruangan, baca EMR & hapus vaksinasi bila perlu, dashboard klinik penuh (termasuk filter per dokter), serta kelola penuh chat konsultasi |
| `doctor` | Lihat/tambah/ubah `owners` & `pets`, baca katalog `services`, `rooms`, & `doctors`, kelola booking & reservasi miliknya sendiri (termasuk menyelesaikan pemeriksaan `done`), tulis/ubah rekam medis (EMR) & Buku Vaksin Digital, dashboard khusus jadwal sendiri, serta chat klinis |
| `customer` | Akun pemilik hewan: daftar mandiri (`/register`), kelola hewan peliharaan sendiri (`/portal/pets`), booking janji temu mandiri (`/portal/bookings`), baca riwayat EMR & Buku Vaksin Digital (`/portal/vaccinations`), ganti kata sandi, serta chat konsultasi realtime dengan klinik (`/portal/chat`) |

---

## 📊 Progress Pengerjaan

- [x] Fase 0 — Persiapan Environment
- [x] Fase 1 — Setup Backend Laravel (Sanctum, CORS, Middleware)
- [x] Fase 2 — Migration, Model & Relasi, Seeder
- [x] Fase 3 — Autentikasi (Register/Login/Logout/Me/Change Password)
- [x] Fase 4 — CRUD Master Data
- [x] Fase 5 — Modul Booking & Deteksi Bentrok Jadwal
- [x] Fase 6 — Modul Reservasi Ruangan
- [x] Fase 6B — Riwayat, Rekam Medis (EMR), & Buku Vaksin Digital
- [x] Fase 7 — Endpoint Dashboard & Analitik
- [x] Fase 8 — Chat Realtime (Laravel Reverb)
- [x] Fase 9 — Setup Frontend React 19 & Route Guards
- [x] Fase 10 — Halaman Operasional Staf, Customer Portal (`/portal/*`), & Buku Vaksin Digital
- [x] Fase 11 — Testing, Audit Hardening, & SRS/SDD v2.0 + 9 Diagram SVG (`158` PHPUnit Feature test + `44` Vitest test + `oxlint` 0 error)
- [x] Fase 12 — Production Deployment (`https://petcareku.web.id` — Cloud VPS Ubuntu 24.04 + Docker + Nginx + Cloudflare Origin SSL)

---

## 📄 Lisensi

Project ini dibuat oleh **Kelompok Ambalogi (Kelas R.3.2 — Pemrograman Web Lanjutan)** untuk sistem manajemen klinik hewan dan portal pelanggan.  
Dibuat dengan ❤️ menggunakan Laravel 13, React 19, & Docker.

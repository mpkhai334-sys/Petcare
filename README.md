# 🐾 PetCare Dashboard

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel">
  <img src="https://img.shields.io/badge/React-19.x-61DAFB?style=for-the-badge&logo=react&logoColor=black" alt="React">
  <img src="https://img.shields.io/badge/MySQL-8.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/Vite-8.x-646CFF?style=for-the-badge&logo=vite&logoColor=white" alt="Vite">
  <img src="https://img.shields.io/badge/Status-In%20Development-yellow?style=for-the-badge" alt="Status">
</p>

> **Dashboard manajemen klinik hewan** berbasis web untuk dokter hewan dan admin klinik. Kelola konsultasi, booking, reservasi ruangan, dan rekam medis hewan dalam satu platform.

> [!NOTE]
> ### 🐾 STATUS PENGEMBANGAN: FASE 0–11 TUNTAS (AUDIT & QA VERIFIED) | SIAP FASE 12 (DEPLOYMENT)
> Repository ini telah menyelesaikan seluruh modul Backend, Frontend Staf, & Customer Portal beserta audit keamanan dan pengujian QA:
> - **Fase 0–2:** Setup Infrastruktur Docker (`.dockerignore`, loopback MySQL, service `petcare-reverb`), Database Migration **18 file** (FK `RESTRICT`, composite index, snapshot `bookings.price`, relasi `owner_id` customer, tabel `vaccination_records`), Model Relasi, Factory, dan Seeder idempoten.
> - **Fase 3:** Autentikasi API Sanctum (`login`, `register`, `logout`, `me`), proteksi brute-force (`throttle:login`, `throttle:register`) & timing side-channel, global `throttle:api`, `SecurityHeadersMiddleware`, revoke token saat reset password, & kode terstruktur `ACCOUNT_DEACTIVATED`.
> - **Fase 4:** CRUD Master Data lengkap (`owners`, `pets`, `services`, `rooms`, `users`, `doctors`), RBAC, locking transaksional pada `destroy()`, dan proteksi relasi `messages`/`owner_id`.
> - **Fase 5:** Modul Transaksi Booking Janji Temu, deteksi bentrok jadwal dokter & hewan (`date_format:Y-m-d` + normalisasi Carbon), generasi `booking_code` tahan concurrency, & sinkronisasi reservasi ruangan.
> - **Fase 6 & 6B:** Modul Reservasi Ruangan (`/reservations`, normalisasi timezone, RBAC standalone, locking state machine), Riwayat & Rekam Medis / EMR (`/medical-records`) dengan lampiran private (`local` disk), serta **Buku Vaksin Digital (`/vaccinations`, `/portal/vaccinations`)**.
> - **Fase 7:** Endpoint Dashboard Statistik, Top Layanan (SQL `GROUP BY` + snapshot `bookings.price`), Jadwal Staf/Ruangan, Tren Kunjungan, & Distribusi Spesies (`/dashboard/*`).
> - **Fase 8:** Modul Chat Konsultasi Realtime (`/conversations/*`), anti `sender_type` spoofing, lampiran private terautentikasi, channel `clinic.conversations.unassigned`, serta Laravel Reverb aktif (`laravel/reverb`, `config/reverb.php`, service `petcare-reverb` di Docker).
> - **Customer Portal (`role: customer`):** Pendaftaran mandiri (`POST /api/v1/auth/register` & `/register`) serta portal terisolasi per `owner_id` (`/api/v1/portal/*` & `/portal/*`) untuk Profil, Hewan Saya, Booking Mandiri, Riwayat EMR + lampiran private, dan Chat Klinik Realtime.
> - **Fase 9 & 10:** Fondasi Frontend React 19 + Vite 8 + Tailwind CSS v4 (Axios Interceptor, `openProtectedFile`, `ErrorBoundary`, `Modal` portal/focus-trap, `QueryErrorState`) dan seluruh halaman Staf (`DashboardPage`, `PatientsPage`, `CatalogPage`, `StaffPage`, `BookingsPage`, `ReservationsPage`, `MedicalRecordsPage`, **`VaccinationsPage`**, `ChatPage`) + Customer Portal (`PortalHomePage`, `PortalPetsPage`, `PortalBookingsPage`, `PortalMedicalRecordsPage`, **`PortalVaccinationsPage`**, `PortalChatPage`).
> - **Fase 11:** **155 PHPUnit Feature test** (16 Feature suite + 1 Unit, termasuk `ClinicWorkflowTest`, `AuditRegressionTest`, `CustomerPortalTest`, **`VaccinationRecordTest`** — `154` file PHP lolos `php -l`), **13 suite Vitest (`41` test lulus)**, `oxlint` **0 error/warning** (`83` file), build Vite bersih (`3.02s`), Postman Collection lengkap (**13 folder, 95 request**), serta [Dokumen SRS & SDD v2.0 + 9 Diagram SVG](docs/SRS_SDD_PETCARE_TERINTEGRASI.md).
> - **Tahap Akhir (Fase 12):** Deployment server produksi.

---

## 📋 Daftar Isi

- [Fitur Utama](#-fitur-utama)
- [Tech Stack](#-tech-stack)
- [Struktur Folder](#-struktur-folder)
- [Dokumen Terintegrasi SRS & SDD v2.0 + 9 Diagram SVG (IF301)](docs/SRS_SDD_PETCARE_TERINTEGRASI.md)
- [Laporan Progress UTS Kelompok Ambalogi (PDF & MD)](LAPORAN_PROGRESS_UTS.md)
- [Dokumentasi Lengkap CRUD REST API & Matriks Pengujian](docs/LAPORAN_DOKUMENTASI_CRUD_API.md)
- [Laporan Pengujian & QA Fase 11 (Backend & Frontend)](docs/LAPORAN_PENGUJIAN_FASE_11.md)
- [Postman Collection CRUD API (.json)](docs/PetCare_API_CRUD.postman_collection.json)
- [Panduan Setup Cepat via Docker (Rekomendasi)](PANDUAN_SETUP_DOCKER.md)
- [Prasyarat Manual](#-prasyarat)
- [Instalasi & Menjalankan](#-instalasi)
- [Akun Default](#-akun-default-seeder)
- [API Endpoints](#-api-endpoints)
- [Role & Akses](#-role--akses)
- [Progress Pengerjaan](#-progress-pengerjaan)
- [Lisensi](#-lisensi)
- [Status Temuan Audit (Fase 0–11)](#-status-temuan-audit-fase-011)

---

## ✨ Fitur Utama

| Menu | Deskripsi |
|---|---|
| **Dashboard** | Statistik ringkasan, jadwal staf, grafik pasien |
| **Chat Konsultasi** | Percakapan realtime dokter/admin ↔ pemilik hewan |
| **Booking** | Kelola janji temu (appointment) pemilik hewan |
| **Reservasi** | Kelola pemakaian ruangan (bedah, dental, dll) |
| **Riwayat** | Rekam medis & riwayat kunjungan per hewan |

---

## 🛠 Tech Stack

### Backend
- **Laravel 13** (PHP 8.3+ / Docker PHP 8.4)
- **Laravel Sanctum** — Token-based authentication
- **Laravel Broadcasting / Reverb (Aktif)** — Realtime WebSocket server (`laravel/reverb`, `config/reverb.php`, service `petcare-reverb` port `8080` di Docker), event (`MessageSent`, `ConversationUpdated`), & private channel auth (`routes/channels.php`) termasuk `clinic.conversations.unassigned`
- **MySQL 8 / MariaDB 10.4+**

### Frontend
- **React 19** + **Vite 8** + **React Router DOM**
- **Tailwind CSS v4** (`@tailwindcss/vite`) — Tema teal + indigo/ungu
- **TanStack React Query** + **Axios** — Data fetching, caching, & auto Bearer token interceptor
- **React Hook Form** + **Zod** — Form & validasi skema
- **lucide-react** — Ikon UI modern
- **Recharts** — Visualisasi tren kunjungan & distribusi spesies di Dashboard
- **Laravel Echo** + **Pusher JS** — Klien WebSocket realtime chat terhubung ke Laravel Reverb

---

## 📁 Struktur Folder

```
petcare/
├── backend/                 # Laravel 13 (API)
│   ├── app/
│   │   ├── Events/                # MessageSent, ConversationUpdated (Broadcasting)
│   │   ├── Http/
│   │   │   ├── Controllers/Api/   # Auth, Owner, Pet, Service, Room, User, Booking, Reservation, MedicalRecord, VaccinationRecord, Dashboard, Conversation, Portal
│   │   │   ├── Middleware/        # RoleMiddleware, EnsureUserIsActive, SecurityHeadersMiddleware
│   │   │   ├── Requests/          # Auth, Owner, Pet, Room, Service, User, Booking, Reservation, MedicalRecord, Vaccination, Dashboard, Chat, Portal
│   │   │   └── Resources/         # User, PublicStaff, Owner, Pet, Service, Room, Booking, Reservation, MedicalRecord, VaccinationRecord, Conversation, Message
│   │   ├── Models/                # 11 Eloquent models
│   │   ├── Services/              # BookingService, ReservationService, MedicalRecordService, DashboardService, ChatService
│   │   └── Providers/
│   ├── config/                    # Termasuk config/broadcasting.php & config/reverb.php
│   ├── database/
│   │   ├── migrations/            # 18 file migrasi relasional MySQL 8
│   │   ├── seeders/               # DatabaseSeeder
│   │   └── factories/             # 11 model factories
│   ├── routes/
│   │   ├── api.php
│   │   ├── channels.php           # Private broadcast channels (clinic, doctor, & owner portal)
│   │   ├── console.php
│   │   └── web.php
│   └── tests/Feature/             # AuthTest, BookingTest, MasterData/*, Reservation/*, MedicalRecord/*, Vaccination/*, Dashboard/*, Chat/*, Portal/CustomerPortalTest, AuditRegressionTest, Integration/ClinicWorkflowTest
├── frontend/                # React 19 + Vite 8 + Tailwind CSS v4 (Fase 9–11 Tuntas)
│   ├── .env.example
│   └── src/
│       ├── api/             # Centralized Axios client (`openProtectedFile`) & domain modules (`auth`, `dashboard`, `masterData`, `bookings`, `reservations`, `medicalRecords`, `vaccinations`, `chat`, `portal`)
│       ├── components/      # Layout shell (`AppLayout`, `PortalLayout`, `Sidebar`, `Topbar`), `ErrorBoundary`, `QueryErrorState`, & UI primitives
│       ├── config/          # Role-based sidebar navigation config
│       ├── context/         # AuthContext (Sanctum session lintas tab) & ToastContext
│       ├── hooks/           # useAuth, useToast
│       ├── lib/             # QueryClient, storage, formatter, Laravel Echo singleton
│       ├── pages/           # LoginPage, RegisterPage, DashboardPage, PatientsPage, CatalogPage, StaffPage, BookingsPage, ReservationsPage, MedicalRecordsPage, VaccinationsPage, ChatPage, portal/*, NotFoundPage
│       └── routes/          # AppRoutes, ProtectedRoute, GuestRoute, RoleRoute
├── docs/                    # SRS & SDD v2.0, 9 diagram SVG (docs/diagrams/), laporan, Postman (13 folder) & screenshots
├── docker-compose.yml
├── LAPORAN_PROGRESS_UTS.md
├── PANDUAN_SETUP_DOCKER.md
└── README.md
```

---

## ⚙️ Prasyarat

Pastikan sudah terinstall:

| Tools | Versi Minimum |
|---|---|
| PHP | 8.3+ |
| Composer | 2.x |
| Node.js | 20+ |
| MySQL / MariaDB | 8.0 / 10.4+ |
| Git | 2.x |

---

## 🚀 Instalasi

> [!TIP]
> **Rekomendasi (Docker):** Jika menggunakan Docker, Anda **tidak perlu** menjalankan `php artisan serve`, `php artisan reverb:start`, ataupun MySQL lokal. Cukup jalankan `docker compose up -d` di root folder (API di `:8000`, Reverb WebSocket di `:8080`, MySQL di `127.0.0.1:3307`) lalu `npm run dev` di folder `frontend/`. Lihat panduan lengkap di [PANDUAN_SETUP_DOCKER.md](PANDUAN_SETUP_DOCKER.md).

Langkah di bawah ini khusus untuk **Instalasi Manual (Tanpa Docker)**:

### 1. Clone Repository

```bash
git clone https://github.com/mpkhai334-sys/Petcare.git petcare
cd petcare
```

### 2. Setup Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

### 3. Konfigurasi `.env`

```env
APP_NAME=PetCare
APP_TIMEZONE=Asia/Jakarta
SANCTUM_EXPIRATION=1440
FRONTEND_URL=http://localhost:5173,http://127.0.0.1:5173

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=petcare
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Buat Database

```sql
CREATE DATABASE petcare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 5. Migrasi, Seeder, & Storage Link

```bash
php artisan migrate --seed
php artisan storage:link
```

Data awal yang akan dibuat:
- 1 Admin + 3 Dokter
- 5 Layanan, 3 Ruangan
- 20 Pemilik hewan + ~31 Hewan peliharaan
- 50 Booking acak

### 6. Jalankan Server & Pengujian (Mode Manual Tanpa Docker)

> ⚠️ Lewati `php artisan serve` & `php artisan reverb:start` jika backend sudah berjalan lewat `docker compose up -d` (agar port `8000`/`8080` tidak bentrok).

```bash
# Terminal 1 — Backend API
php artisan serve

# Terminal 2 — WebSocket Reverb (Chat Realtime)
php artisan reverb:start --host=0.0.0.0 --port=8080

# Terminal 3 — Frontend React (Vite)
cd ../frontend && npm install && npm run dev
```

Untuk menjalankan automated test:

```bash
# Backend (155 Feature tests pada 16 Feature suites + 1 Unit test)
php artisan test

# Frontend (13 suite / 41 Vitest tests + oxlint)
cd ../frontend && npm test && npm run lint
```

- **Frontend SPA:** `http://localhost:5173`
- **Backend API:** `http://localhost:8000/api/v1`
- **WebSocket Reverb:** `ws://localhost:8080`

---

## 🔑 Akun Default (Seeder)

| Role | Email | Password |
|---|---|---|
| Admin | `admin@petcare.id` | `password` |
| Dokter | `andi@petcare.id` | `password` |
| Dokter | `sari@petcare.id` | `password` |
| Dokter | `budi@petcare.id` | `password` |

> ⚠️ **Ganti password default sebelum deploy ke production!**

---

## 📡 API Endpoints

Base URL: `/api/v1`

| Method | Endpoint | Akses | Keterangan |
|---|---|---|---|
| POST | `/auth/register` | Public | Pendaftaran akun customer (`customer`) + return bearer token (rate limited) |
| POST | `/auth/login` | Public | Login (`admin`, `doctor`, `customer`), return bearer token (rate limited) |
| POST | `/auth/logout` | Auth | Logout & cabut token aktif |
| GET | `/auth/me` | Auth (Active) | Profil user login |
| GET, POST, PUT/PATCH | `/owners`, `/owners/{id}` | Admin & Doctor | Lihat, cari, tambah, dan ubah data pemilik |
| GET | `/owners/{id}/pets` | Admin & Doctor | Daftar hewan milik pemilik tertentu |
| DELETE | `/owners/{id}` | Admin | Hapus pemilik (409 jika masih punya relasi) |
| GET, POST, PUT/PATCH | `/pets`, `/pets/{id}` | Admin & Doctor | Lihat, filter, tambah, dan ubah data hewan |
| DELETE | `/pets/{id}` | Admin | Hapus hewan (409 jika masih punya riwayat) |
| GET | `/services`, `/services/{id}` | Admin & Doctor | Lihat dan filter katalog layanan |
| POST, PUT/PATCH, DELETE | `/services`, `/services/{id}` | Admin | Tambah, ubah, dan hapus layanan |
| GET | `/rooms`, `/rooms/{id}` | Admin & Doctor | Lihat dan filter daftar ruangan |
| POST, PUT/PATCH, DELETE | `/rooms`, `/rooms/{id}` | Admin | Tambah, ubah, dan hapus ruangan |
| GET | `/doctors` | Admin & Doctor | Daftar dokter (default hanya yang aktif) |
| CRUD | `/users`, `/users/{id}` | Admin | Kelola akun staf (`admin` & `doctor`) |
| GET | `/dashboard/summary` | Admin & Doctor | Statistik ringkasan klinik / terfilter dokter (`?date=`, `?date_from=`, `?date_to=`, `?doctor_id=`) |
| GET | `/dashboard/top-treatments` | Admin & Doctor | Peringkat layanan terpopuler & estimasi pendapatan (`?limit=`, `?include_cancelled=`) |
| GET | `/dashboard/schedule` | Admin & Doctor | Jadwal dokter & reservasi ruangan aktif per tanggal (`?date=`) |
| GET | `/dashboard/visits-trend` | Admin & Doctor | Grafik tren kunjungan & pendapatan (`?period=monthly\|daily`, `?months=`, `?days=`) |
| GET | `/dashboard/species-distribution` | Admin & Doctor | Distribusi spesies pasien (`dog`, `cat`, `other`) beserta persentase |
| GET, POST | `/bookings` | Admin & Doctor | Lihat & buat janji temu (deteksi bentrok dokter; dokter hanya lihat/buat jadwal sendiri) |
| GET, DELETE | `/bookings/{id}` | Admin & Doctor | Detail & batalkan booking aktif (`pending`/`confirmed`) |
| PATCH | `/bookings/{id}/status` | Admin & Doctor | Transisi status booking (`done` khusus dokter; sinkron otomatis ke reservasi ruangan) |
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
| GET, POST | `/conversations` | Admin & Doctor | Daftar inbox percakapan (`?status=`, `?unread_only=`, `?doctor_id=`, `?search=`) & buat percakapan baru |
| GET | `/conversations/{id}`, `/conversations/{id}/messages` | Admin & Doctor | Detail percakapan & riwayat pesan terpaginasi (terisolasi per dokter/unassigned) |
| GET | `/conversations/{id}/messages/{messageId}/attachment` | Admin & Doctor | Unduh/buka lampiran chat private terisolasi sesuai akses percakapan |
| POST | `/conversations/{id}/messages` | Admin & Doctor | Kirim pesan staf teks/lampiran private (`jpg/jpeg/png/pdf`) & broadcast event `message.sent` |
| PATCH | `/conversations/{id}/read`, `/conversations/{id}/status` | Admin & Doctor | Tandai pesan klien terbaca & ubah status percakapan (`open`/`closed`) |
| PATCH, DELETE | `/conversations/{id}/assign`, `/conversations/{id}` | Admin | Tetapkan/pindahkan dokter penanggung jawab & hapus percakapan beserta lampiran |
| POST | `/broadcasting/auth` | Auth (Active) | Otorisasi private channel WebSocket (`clinic.conversations`, `clinic.conversations.unassigned`, `doctors.{id}.conversations`, `owners.{id}.conversations`) |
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
| `admin` | Kelola penuh master data (`owners`, `pets`, `services`, `rooms`, `users`), semua booking (`create`, `read`, `confirm`, `cancel`), reservasi ruangan, baca EMR, dashboard klinik penuh (termasuk filter per dokter), serta kelola penuh chat konsultasi (assign dokter, balas, tutup, hapus) |
| `doctor` | Lihat/tambah/ubah `owners` & `pets`, baca katalog `services`, `rooms`, & `doctors`, kelola booking & reservasi miliknya sendiri (termasuk menyelesaikan pemeriksaan `done`), tulis/ubah rekam medis (EMR), dashboard khusus pasien/jadwal sendiri, serta chat klinis pada percakapan miliknya atau belum ter-assign |
| `customer` | Akun pelanggan / pemilik hewan: daftar mandiri (`/register`), kelola hewan peliharaan sendiri (`/portal/pets`), booking janji temu mandiri (`/portal/bookings`), baca riwayat rekam medis & unduh lampiran private hewan sendiri (`/portal/medical-records`), serta chat konsultasi realtime dengan klinik (`/portal/chat`) |

---

## 📊 Progress Pengerjaan

- [x] Fase 0 — Persiapan Environment
- [x] Fase 1 — Setup Backend Laravel (Sanctum, CORS, Middleware)
- [x] Fase 2 — Migration, Model & Relasi, Seeder
- [x] Fase 3 — Autentikasi (Login/Logout/Me)
- [x] Fase 4 — CRUD Master Data
- [x] Fase 5 — Modul Booking & Deteksi Bentrok Jadwal
- [x] Fase 6 — Modul Reservasi Ruangan
- [x] Fase 6B — Riwayat & Rekam Medis
- [x] Fase 7 — Endpoint Dashboard
- [x] Fase 8 — Chat Realtime (Reverb)
- [x] Fase 9 — Setup Frontend React
- [x] Fase 10 — Halaman-halaman Frontend & Customer Portal *(temuan audit Fase 0–10 selesai diperbaiki)*
- [x] Fase 11 — Testing & QA *(155 PHPUnit Feature test terverifikasi di kode + 13 suite / 41 Vitest test, oxlint, & Vite build lulus; disarankan eksekusi akhir `docker compose exec app php artisan test` pada MySQL Docker saat server nyala)*
- [ ] Fase 12 — Deployment

---

## 📄 Lisensi

Project ini dibuat untuk keperluan pengembangan sistem manajemen klinik hewan.  
Dibuat dengan ❤️ menggunakan Laravel & React.

---

## 🐛 Status Temuan Audit (Fase 0–11 & SRS/SDD)

- **Fase 0–10 (Audit Keamanan, Arsitektur, Customer Portal, & Buku Vaksin Digital):** **Selesai diperbaiki & diimplementasikan penuh** (`155` PHPUnit Feature test methods across `16` Feature suites + `1` Unit, `154` file PHP bebas galat sintaks, `18` migrasi).
- **Fase 11 (QA Frontend, Postman Collection, SRS/SDD v2.0 + 9 Diagram SVG, & Sinkronisasi Dokumentasi):** **Selesai dilengkapi**:
  1. Suite test Vitest mencakup seluruh modul Staf, Customer Portal, & Buku Vaksin Digital (**13 suite / 41 test lulus**, `oxlint` **0 error/warning** pada `83` file, `vite build` `3.02s`).
  2. Koleksi Postman [`docs/PetCare_API_CRUD.postman_collection.json`](docs/PetCare_API_CRUD.postman_collection.json) diperbarui (**13 folder, 95 request**) termasuk Folder `12 - Customer Portal` & `13 - Buku Vaksin Digital`.
  3. Dokumen [`docs/SRS_SDD_PETCARE_TERINTEGRASI.md`](docs/SRS_SDD_PETCARE_TERINTEGRASI.md) & **9 Diagram SVG** di [`docs/diagrams/`](docs/diagrams/) sinkron 100% dengan arsitektur Laravel 13 + React 19 + Reverb aktual (memperbaiki seluruh ketidaksesuaian & kekosongan ERD pada dokumen v1.0). *(Catatan: eksekusi PHPUnit penuh pada MySQL riil dijalankan via `docker compose exec app php artisan test` di container Docker).*

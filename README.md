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
> ### 🐾 STATUS PENGEMBANGAN: FASE 0–9 TUNTAS | FASE 10–11 DALAM PERBAIKAN AUDIT
> Repository ini telah menyelesaikan fondasi Backend & Frontend, sementara implementasi Fase 10–11 sedang dalam perbaikan temuan audit teknis:
> - **Fase 0–2:** Setup Infrastruktur, Database Migration 13 tabel, Model Relasi, dan Seeder Dummy Data.
> - **Fase 3:** Autentikasi API Sanctum (`login`, `logout`, `me`) & Proteksi Brute-Force + Inactive User.
> - **Fase 4:** CRUD Master Data lengkap (`owners`, `pets`, `services`, `rooms`, `users`, `doctors`) & Role RBAC.
> - **Fase 5:** Modul Transaksi Booking Janji Temu & Algoritma Pencegahan Bentrok Jadwal Dokter.
> - **Fase 6 & 6B:** Modul Reservasi Ruangan (`/reservations`) serta Riwayat & Rekam Medis / EMR (`/medical-records`).
> - **Fase 7:** Endpoint Dashboard Statistik, Top Layanan, Jadwal Staf/Ruangan, Tren Kunjungan, & Distribusi Spesies (`/dashboard/*`).
> - **Fase 8:** Modul Chat Konsultasi Realtime (`/conversations/*`), upload lampiran, read receipt, serta WebSocket Event Broadcasting & Channel Authorization (`/api/v1/broadcasting/auth`) siap Laravel Reverb *(paket `laravel/reverb` belum terpasang)*.
> - **Fase 9:** Fondasi Frontend React 19 + Vite 8 + Tailwind CSS v4 (React Router, TanStack Query, Axios Interceptor, Echo Client, React Hook Form + Zod, Auth/RBAC Route Guards, Layout Shell, & Login).
> - **Fase 10 *(Dalam Perbaikan)*:** Halaman operasional & CRUD Frontend (`DashboardPage`, `PatientsPage`, `CatalogPage`, `StaffPage`, `BookingsPage`, `ReservationsPage`, `MedicalRecordsPage`, `ChatPage`) — masih ada temuan bug yang perlu dibereskan.
> - **Fase 11 *(Belum Selesai)*:** Integrasi test backend (`ClinicWorkflowTest.php`, 111 test lulus di SQLite), 7 suite Vitest (`17` test mock) — cakupan test & verifikasi real-DB masih perlu dilengkapi setelah perbaikan bug.
> - **Tahap Akhir (Fase 12):** Deployment server produksi.

---

## 📋 Daftar Isi

- [Fitur Utama](#-fitur-utama)
- [Tech Stack](#-tech-stack)
- [Struktur Folder](#-struktur-folder)
- [Laporan Progress UTS Kelompok Ambalogi (PDF & MD)](LAPORAN_PROGRESS_UTS.md)
- [Dokumentasi Lengkap CRUD REST API & Matriks Pengujian](docs/LAPORAN_DOKUMENTASI_CRUD_API.md)
- [Laporan Pengujian & QA Fase 11 (Backend & Frontend)](docs/LAPORAN_PENGUJIAN_FASE_11.md)
- [Postman Collection CRUD API (.json)](docs/PetCare_API_CRUD.postman_collection.json)
- [Panduan Setup Cepat via Docker (Rekomendasi)](PANDUAN_SETUP_DOCKER.md)
- [Prasyarat Manual](#-prasyarat)
- [Instalasi Manual](#-instalasi)
- [Akun Default](#-akun-default-seeder)
- [API Endpoints](#-api-endpoints)
- [Role & Akses](#-role--akses)
- [Progress Pengerjaan](#-progress-pengerjaan)
- [Lisensi](#-lisensi)
- [Temuan Audit & Bug Aktif (11 Item)](#-temuan-audit--bug-aktif-11-item)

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
- **Laravel Broadcasting / Reverb Ready** — Realtime WebSocket event (`MessageSent`, `ConversationUpdated`), `config/broadcasting.php`, & private channel auth (`routes/channels.php`); jalankan `composer require laravel/reverb` & `php artisan reverb:start` di Docker untuk server WebSocket aktif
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
│   │   │   ├── Controllers/Api/   # Auth, Owner, Pet, Service, Room, User, Booking, Reservation, MedicalRecord, Dashboard, Conversation
│   │   │   ├── Middleware/        # RoleMiddleware, EnsureUserIsActive
│   │   │   ├── Requests/          # Auth, Owner, Pet, Room, Service, User, Booking, Reservation, MedicalRecord, Dashboard, Chat
│   │   │   └── Resources/         # User, Owner, Pet, Service, Room, Booking, Reservation, MedicalRecord, Conversation, Message
│   │   ├── Models/                # 10 Eloquent models
│   │   ├── Services/              # BookingService, ReservationService, MedicalRecordService, DashboardService, ChatService
│   │   └── Providers/
│   ├── config/                    # Termasuk config/broadcasting.php (Reverb/Log/Null)
│   ├── database/
│   │   ├── migrations/            # 13 tabel relasional
│   │   ├── seeders/               # DatabaseSeeder
│   │   └── factories/             # 10 model factories
│   ├── routes/
│   │   ├── api.php
│   │   ├── channels.php           # Private broadcast channels (chat & inbox)
│   │   ├── console.php
│   │   └── web.php
│   └── tests/Feature/             # AuthTest, BookingTest, MasterData/*, Reservation/*, MedicalRecord/*, Dashboard/*, Chat/*, Integration/ClinicWorkflowTest
├── frontend/                # React 19 + Vite 8 + Tailwind CSS v4 (Fase 9–11 Tuntas)
│   ├── .env.example
│   └── src/
│       ├── api/             # Centralized Axios client & domain modules (auth, dashboard, masterData, bookings, reservations, medicalRecords, chat)
│       ├── components/      # Layout shell (AppLayout, Sidebar, Topbar) & UI primitives (Button, Card, Input, Badge, Spinner, PageHeader)
│       ├── config/          # Role-based sidebar navigation config
│       ├── context/         # AuthContext (Sanctum session) & ToastContext
│       ├── hooks/           # useAuth, useToast
│       ├── lib/             # QueryClient, storage, formatter, Laravel Echo helper
│       ├── pages/           # LoginPage, DashboardPage, PatientsPage, CatalogPage, StaffPage, BookingsPage, ReservationsPage, MedicalRecordsPage, ChatPage, NotFoundPage
│       └── routes/          # AppRoutes, ProtectedRoute, GuestRoute, RoleRoute
├── docs/                    # Laporan PDF & screenshots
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

### 6. Jalankan Server & Pengujian

```bash
php artisan serve
```

Untuk menjalankan automated test:

```bash
php artisan test
```

API tersedia di: `http://localhost:8000/api/v1`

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
| POST | `/auth/login` | Public | Login, return bearer token (rate limited) |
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
| POST, PUT/PATCH | `/medical-records`, `/medical-records/{id}` | Doctor | Buat & perbarui rekam medis (EMR + upload lampiran + sync berat) |
| GET, POST | `/conversations` | Admin & Doctor | Daftar inbox percakapan (`?status=`, `?unread_only=`, `?doctor_id=`, `?search=`) & buat percakapan baru |
| GET | `/conversations/{id}`, `/conversations/{id}/messages` | Admin & Doctor | Detail percakapan & riwayat pesan terpaginasi (terisolasi per dokter/unassigned) |
| POST | `/conversations/{id}/messages` | Admin & Doctor | Kirim pesan teks/lampiran (`jpg/jpeg/png/pdf`) & broadcast event `message.sent` |
| PATCH | `/conversations/{id}/read`, `/conversations/{id}/status` | Admin & Doctor | Tandai pesan klien terbaca & ubah status percakapan (`open`/`closed`) |
| PATCH, DELETE | `/conversations/{id}/assign`, `/conversations/{id}` | Admin | Tetapkan/pindahkan dokter penanggung jawab & hapus percakapan beserta lampiran |
| POST | `/broadcasting/auth` | Auth (Active) | Otorisasi private channel WebSocket (`conversations.{id}`, `clinic.conversations`, `doctors.{id}.conversations`) |

---

## 👥 Role & Akses

| Role | Akses |
|---|---|
| `admin` | Kelola penuh master data (`owners`, `pets`, `services`, `rooms`, `users`), semua booking (`create`, `read`, `confirm`, `cancel`), reservasi ruangan, baca EMR, dashboard klinik penuh (termasuk filter per dokter), serta kelola penuh chat konsultasi (assign dokter, balas, tutup, hapus) |
| `doctor` | Lihat/tambah/ubah `owners` & `pets`, baca katalog `services`, `rooms`, & `doctors`, kelola booking & reservasi miliknya sendiri (termasuk menyelesaikan pemeriksaan `done`), tulis/ubah rekam medis (EMR), dashboard khusus pasien/jadwal sendiri, serta chat klinis pada percakapan miliknya atau belum ter-assign |

> Pemilik hewan (`owner`) pada tahap ini **hanya sebagai data**, belum memiliki akses login. Portal pemilik direncanakan pada fase pengembangan lanjutan.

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
- [ ] Fase 10 — Halaman-halaman Frontend *(dalam perbaikan temuan audit)*
- [ ] Fase 11 — Testing *(perlu verifikasi ulang & lengkapi cakupan test)*
- [ ] Fase 12 — Deployment

---

## 📄 Lisensi

Project ini dibuat untuk keperluan pengembangan sistem manajemen klinik hewan.  
Dibuat dengan ❤️ menggunakan Laravel & React.

---

## 🐛 Temuan Audit & Bug Aktif (11 Item)

Ringkasan bug terverifikasi dari audit menyeluruh (Backend + Frontend Fase 10–11 + Kontrak API) yang **wajib dibereskan sebelum Fase 11 dinyatakan lulus dan lanjut ke Fase 12**:

1. **Payload sampah di form Ruangan (`CatalogPage.jsx`):** `RoomFormModal` mengirim `price` dan `duration_minutes` (`NaN` → `null`) hasil copy-paste dari form Layanan saat `POST`/`PUT /api/v1/rooms`.
2. **Dropdown `eligibleBookings` EMR bocor (`MedicalRecordsPage.jsx`):** Filter hanya mengecek halaman 1 EMR yang sedang tampil (`per_page: 10`), sedangkan `BookingController::index` tidak eager-load `medicalRecord`. Akibatnya booking yang sudah punya EMR di halaman 2+ tetap muncul dan gagal `422` saat disubmit.
3. **Edit EMR + upload file gagal mengosongkan field opsional & tertahan tanggal lama (`MedicalRecordsPage.jsx`, `medicalRecords.js`, `UpdateMedicalRecordRequest.php`):** Saat `hasFiles = true`, `toMedicalRecordFormData()` men-skip nilai `null` sehingga `prescription`, `weight_at_visit`, atau `follow_up_date` lama tidak bisa dihapus; selain itu `UpdateMedicalRecordRequest` masih memaksa `follow_up_date >= today` sehingga edit EMR lama dengan jadwal kontrol lampau ditolak `422`.
4. **Wiring Echo di `ChatPage.jsx` pincang & paket Reverb belum terpasang:** `ChatPage` membuat koneksi Echo baru tiap klik chat tanpa subscribe ke channel inbox (`clinic.conversations` / `doctors.{id}.conversations`), dan di backend paket `laravel/reverb` belum terinstall di `composer.json` serta service port `8080` belum ada di `docker-compose.yml` (`BROADCAST_CONNECTION=log`).
5. **Aksi status & hapus di `ReservationsPage.jsx` tidak sinkron dengan backend:** Tidak ada tombol **Batalkan** (`PATCH /reservations/{id}/status` ke `cancelled`) untuk status `reserved`/`in_use`, sementara tombol hapus (`Trash2`) Admin tetap muncul di status `in_use`/`finished` yang pasti ditolak `409 Conflict`.
6. **Mayoritas `useQuery` tidak menangani `isError`:** `BookingsPage`, `ReservationsPage`, `MedicalRecordsPage`, `PatientsPage`, `CatalogPage`, `StaffPage`, `ChatPage`, serta 4 query chart/jadwal di `DashboardPage` tidak menampilkan pesan error saat API gagal (tampil seolah data kosong / panel kanan blank).
7. **Bug UX & mutasi di `ChatPage.jsx`:** `readMutation` dan `statusMutation` tidak punya handler `onError`, `<input type="file">` tidak di-reset setelah kirim pesan, invalidasi query memakai `selectedId` closure alih-alih ID mutasi, dan `ConfirmDialog` mengakses `activeConversation.id` tanpa optional chaining (`?.`).
8. **Cache invalidation & profil sendiri belum sinkron (`PatientsPage.jsx`, `StaffPage.jsx`):** Edit Owner tidak menginvalidasi `['pets']`, hapus Pet tidak menginvalidasi `['owners']` (`pets_count` basi), dan Admin yang mengedit akunnya sendiri di `StaffPage` tidak memanggil `refreshUser()` serta masih bisa mengubah `role`/`is_active` sendiri (ditolak `422`).
9. **Celah cakupan test & klaim verifikasi Fase 11 (`LAPORAN_PENGUJIAN_FASE_11.md`, Vitest):** Laporan Fase 11 mengklaim status terverifikasi padahal PHPUnit belum sempat dieksekusi di mesin pembuatnya; di sisi frontend seluruh test (`7` file, `17` test) 100% mock API dan `5` halaman utama (`DashboardPage`, `ReservationsPage`, `MedicalRecordsPage`, `CatalogPage`, `StaffPage`) masih `0` test.
10. **Postman Collection & Dokumentasi CRUD tidak konsisten (`PetCare_API_CRUD.postman_collection.json`, `LAPORAN_DOKUMENTASI_CRUD_API.md`):** Postman hardcode `"booking_id": 1` pada Create EMR padahal instruksi koleksi menyuruh login Admin (`403`) dan 5 endpoint CRUD belum masuk; dokumen CRUD masih menyisakan placeholder `*[NPM Mahasiswa]*` dan jumlah test stale (`107` vs `110` Feature test methods).
11. **Isu keamanan, integritas, & locking backend yang belum tersentuh:** Lampiran EMR & Chat masih disimpan di disk `public` (`/storage/...`) tanpa proteksi auth/RBAC; `StoreBookingRequest` masih menerima format `booking_date` non-`Y-m-d` yang bisa melewati deteksi bentrok `whereDate()`; `generateBookingCode()` berisiko deadlock/duplikat saat transaksi paralel; `StoreMessageRequest` masih mengizinkan staf mengirim `sender_type: 'owner'`; dan relasi `Booking::reservation()` memakai `hasOne` polos yang bisa mengembalikan reservasi `cancelled` lama.

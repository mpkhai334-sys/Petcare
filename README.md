# 🐾 PetCare Dashboard

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel">
  <img src="https://img.shields.io/badge/React-18.x-61DAFB?style=for-the-badge&logo=react&logoColor=black" alt="React">
  <img src="https://img.shields.io/badge/MySQL-8.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/TailwindCSS-3.x-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS">
  <img src="https://img.shields.io/badge/Status-In%20Development-yellow?style=for-the-badge" alt="Status">
</p>

> **Dashboard manajemen klinik hewan** berbasis web untuk dokter hewan dan admin klinik. Kelola konsultasi, booking, reservasi ruangan, dan rekam medis hewan dalam satu platform.

> [!WARNING]
> ### ⚠️ PERHATIAN: PROJECT MASIH DALAM TAHAP PENGEMBANGAN (FASE 3)
> Repository ini **belum siap digunakan secara penuh (not production-ready)**:
> - Backend saat ini baru menyelesaikan **Fase 2** (Database Migration, Model Relasi, dan Seeder Dummy Data).
> - **Fase 3 (Autentikasi API / Login-Logout) sedang dikerjakan.**
> - Endpoint modul (Booking, Rekam Medis, Chat) dan Tampilan Frontend (React) **belum tersedia**.
> - Saat dijalankan, baru endpoint tes `GET /api/ping` yang dapat merespons.

---

## 📋 Daftar Isi

- [Fitur Utama](#-fitur-utama)
- [Tech Stack](#-tech-stack)
- [Struktur Folder](#-struktur-folder)
- [Laporan Progress UTS Kelompok Ambalogi (PDF & MD)](LAPORAN_PROGRESS_UTS.md)
- [Panduan Setup Cepat via Docker (Rekomendasi)](PANDUAN_SETUP_DOCKER.md)
- [Prasyarat Manual](#-prasyarat)
- [Instalasi Manual](#-instalasi)
- [Penggunaan](#-penggunaan)
- [API Endpoints](#-api-endpoints)
- [Role & Akses](#-role--akses)
- [Progress Pengerjaan](#-progress-pengerjaan)
- [Lisensi](#-lisensi)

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
- **Laravel 13** (PHP 8.4+)
- **Laravel Sanctum** — Token-based authentication
- **Laravel Reverb** — Realtime WebSocket broadcasting
- **MySQL 8 / MariaDB 10.4+**

### Frontend
- **React 18** + **Vite**
- **Tailwind CSS** — Tema teal + ungu
- **TanStack React Query** + **Axios** — Data fetching
- **React Hook Form** + **Zod** — Form & validasi
- **Recharts** — Grafik & chart
- **lucide-react** — Ikon

---

## 📁 Struktur Folder

```
petcare/
├── backend/                 # Laravel (API)
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/
│   │   │   ├── Requests/
│   │   │   ├── Resources/
│   │   │   └── Middleware/RoleMiddleware.php
│   │   ├── Models/
│   │   ├── Events/
│   │   └── Services/
│   ├── database/
│   │   ├── migrations/
│   │   ├── seeders/
│   │   └── factories/
│   └── routes/
│       ├── api.php
│       └── channels.php
├── frontend/                # React + Vite (coming soon)
│   └── src/
│       ├── api/
│       ├── components/
│       ├── hooks/
│       ├── pages/
│       ├── routes/
│       └── store/
└── README.md
```

---

## ⚙️ Prasyarat

Pastikan sudah terinstall:

| Tools | Versi Minimum |
|---|---|
| PHP | 8.2+ |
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

### 5. Migrasi & Seeder

```bash
php artisan migrate --seed
```

Data awal yang akan dibuat:
- 1 Admin + 3 Dokter
- 5 Layanan, 3 Ruangan
- 20 Pemilik hewan + ~31 Hewan peliharaan
- 50 Booking acak

### 6. Jalankan Server

```bash
php artisan serve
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
| POST | `/auth/login` | Public | Login, return token |
| POST | `/auth/logout` | Auth | Logout |
| GET | `/auth/me` | Auth | Profil user login |
| GET | `/dashboard/summary` | Auth | Statistik ringkasan |
| GET | `/dashboard/top-treatments` | Auth | Top layanan |
| GET | `/dashboard/schedule` | Auth | Jadwal staf |
| CRUD | `/owners`, `/pets` | Auth | Data pemilik & hewan |
| CRUD | `/bookings` | Auth | Kelola booking |
| PATCH | `/bookings/{id}/status` | Auth | Ubah status booking |
| CRUD | `/reservations` | Auth | Kelola reservasi ruangan |
| GET | `/medical-records` | Auth | Riwayat rekam medis |
| POST | `/medical-records` | Doctor | Buat rekam medis |

---

## 👥 Role & Akses

| Role | Akses |
|---|---|
| `admin` | Semua menu + kelola staf, layanan, laporan |
| `doctor` | Dashboard, chat, booking miliknya, reservasi, rekam medis |

> Pemilik hewan (`owner`) pada tahap ini **hanya sebagai data**, belum memiliki akses login. Portal pemilik direncanakan pada fase pengembangan lanjutan.

---

## 📊 Progress Pengerjaan

- [x] Fase 0 — Persiapan Environment
- [x] Fase 1 — Setup Backend Laravel (Sanctum, CORS, Middleware)
- [x] Fase 2 — Migration, Model & Relasi, Seeder
- [x] Fase 3 — Autentikasi (Login/Logout/Me)
- [ ] Fase 4 — CRUD Master Data
- [ ] Fase 5 — Modul Booking
- [ ] Fase 6 — Modul Reservasi Ruangan
- [ ] Fase 6B — Riwayat & Rekam Medis
- [ ] Fase 7 — Endpoint Dashboard
- [ ] Fase 8 — Chat Realtime (Reverb)
- [ ] Fase 9 — Setup Frontend React
- [ ] Fase 10 — Halaman-halaman Frontend
- [ ] Fase 11 — Testing
- [ ] Fase 12 — Deployment

---

## 📄 Lisensi

Project ini dibuat untuk keperluan pengembangan sistem manajemen klinik hewan.  
Dibuat dengan ❤️ menggunakan Laravel & React.

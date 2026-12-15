# 🐳 Panduan Setup & Menjalankan Project PetCare (Docker)

Dokumen ini adalah panduan lengkap langkah demi langkah untuk menjalankan project **PetCare Dashboard** menggunakan **Docker**. Dengan metode ini, Anda **TIDAK PERLU** menginstall PHP, Composer, MySQL, atau XAMPP secara manual di komputer/laptop Anda.

> [!NOTE]
> ### 🐾 STATUS PENGERJAAN: FASE 0–11 TUNTAS | SIAP FASE 12 (DEPLOYMENT)
> Project ini telah menyelesaikan **Backend (Fase 0–8)**, **Frontend React Staf & Customer Portal (Fase 9–10)**, serta **Testing & QA (Fase 11)**:
> - Backend: Autentikasi API (`/api/v1/auth/login`, `/register`, `/me`, `/logout`), **CRUD Master Data** (`/owners`, `/pets`, `/services`, `/rooms`, `/users`, `/doctors`), **Booking** (`/bookings`), **Reservasi Ruangan** (`/reservations`, `/reservations/availability`), **Rekam Medis / EMR** (`/medical-records` + lampiran private terautentikasi), **Buku Vaksin Digital** (`/vaccinations`), **Dashboard** (`/dashboard/*`), **Chat Konsultasi Realtime** (`/conversations/*` + `/broadcasting/auth` + **Laravel Reverb** aktif di container `petcare-reverb`), **Customer Portal** (`/api/v1/portal/*`), **18 file migrasi**, serta **155 PHPUnit Feature test methods** (16 Feature suites + 1 Unit) termasuk `AuditRegressionTest`, `CustomerPortalTest`, `VaccinationRecordTest`, & E2E `ClinicWorkflowTest`.
> - Frontend (`frontend/`): Seluruh halaman operasional Staf, Customer Portal (`/register` & `/portal/*` termasuk Buku Vaksin), grafik Recharts, EMR upload, Chat UI realtime (Echo singleton), `ErrorBoundary`, `QueryErrorState`, serta **13 suite Vitest (`41` test)** lulus dengan `oxlint` **0 error/warning** (`83` file).

---

## 📌 Prasyarat (Requirements)

Sebelum memulai, pastikan perangkat Anda sudah terinstall:

1. **Git** ([Download Git](https://git-scm.com/downloads))
2. **Docker Desktop** ([Download Docker Desktop](https://www.docker.com/products/docker-desktop/))
   - *Catatan penting:* Pastikan **Docker Desktop sudah dibuka dan berstatus Running** (ikon paus di sistem tray/taskbar menyala normal).

---

## 🚀 Langkah Instalasi & Menjalankan (Step-by-Step)

Buka aplikasi **Terminal**, **PowerShell**, atau **Git Bash**, lalu ikuti langkah-langkah berikut secara berurutan:

### 1. Clone Repository & Masuk ke Folder Project
```bash
git clone https://github.com/mpkhai334-sys/Petcare.git
cd Petcare
```

### 2. Buat File Konfigurasi Environment (`.env`)
Salin file template `.env.example` menjadi `.env`:

* **Untuk Windows (CMD / PowerShell):**
  ```powershell
  copy backend\.env.example backend\.env
  ```
* **Untuk Linux / macOS / Git Bash:**
  ```bash
  cp backend/.env.example backend/.env
  ```

*(File template ini sudah disesuaikan otomatis agar terhubung ke container database Docker).*

---

### 3. Nyalakan Container Docker
Jalankan perintah ini di root folder project:
```bash
docker compose up -d --build
```
> ⏳ **Harap tunggu:** Pada eksekusi pertama, Docker akan mengunduh base image PHP 8.4 dan MySQL 8, lalu melakukan build container. Proses ini membutuhkan koneksi internet dan waktu beberapa menit.
> 
> Setelah selesai, terminal akan menampilkan konfirmasi bahwa 3 container — `petcare-db` (MySQL 8.0 di `127.0.0.1:3307`), `petcare-app` (API di port `8000`), dan `petcare-reverb` (WebSocket di port `8080`) — telah berjalan (*Started*).

---

### 4. Setup Laravel & Database (Hanya Perlu 1x Saja)
Jalankan 4 perintah berikut secara berurutan untuk menyiapkan aplikasi:

1. **Install dependensi library Laravel:**
   ```bash
   docker compose exec app composer install
   ```
2. **Generate Application Key:**
   ```bash
   docker compose exec app php artisan key:generate
   ```
3. **Migrasi Database & Isi Data Dummy Awal (Seeder):**
   ```bash
   docker compose exec app php artisan migrate:fresh --seed
   ```
   *(Perintah ini akan membuat semua tabel database dan mengisi data sampel: akun Admin, Dokter, Layanan, Ruangan, 20 Pemilik hewan, ~31 Hewan peliharaan, dan 50 Booking).*
4. **Buat Symlink Storage Publik (untuk file avatar):**
   ```bash
   docker compose exec app php artisan storage:link
   ```

---

## ✅ Verifikasi / Pengujian

Setelah langkah-langkah di atas selesai:

1. **Cek Healthcheck API:** Buka `http://localhost:8000/api/ping` di browser. Respon sukses:
   ```json
   {
     "message": "pong",
     "app": "PetCare API"
   }
   ```
2. **Jalankan Automated Test Suite (PHPUnit):**
   ```bash
   docker compose exec app php artisan test
   ```
3. **Uji Cepat Autentikasi & Master Data (opsional via `curl`):**
   ```bash
   curl -X POST http://localhost:8000/api/v1/auth/login ^
     -H "Content-Type: application/json" ^
     -d "{\"email\":\"admin@petcare.id\",\"password\":\"password\"}"
   ```
   Gunakan bearer `token` dari respons di atas untuk mengakses `GET http://localhost:8000/api/v1/owners`:
   ```bash
   curl http://localhost:8000/api/v1/owners -H "Authorization: Bearer <TOKEN_ANDA>"
   ```

Aplikasi backend (Fase 0–8), frontend React (Fase 9–10), dan suite pengujian otomatis (Fase 11) sekarang siap untuk tahap akhir deployment (Fase 12)!

### Menjalankan Pengujian Frontend (Vitest, Linter & Build)
```bash
cd frontend
npm test        # Vitest + React Testing Library (13 suites / 41 tests)
npm run lint    # oxlint (83 files, 0 warnings/errors)
npm run build   # Vite production build
```

### Menjalankan Frontend React (Lokal)
Buka terminal baru (pastikan Node.js 20+ terinstall):
```bash
cd frontend
cp .env.example .env   # Windows CMD/PS: copy .env.example .env
npm install
npm run dev
```
Buka `http://localhost:5173` di browser dan login menggunakan akun seeder (mis. `admin@petcare.id` / `password`), atau daftar sebagai pemilik hewan melalui `http://localhost:5173/register` untuk mengakses **Customer Portal** (`/portal`).

### WebSocket Server Laravel Reverb (Aktif Otomatis di Docker)
Paket `laravel/reverb` dan konfigurasi `backend/config/reverb.php` sudah terpasang penuh. Saat menjalankan `docker compose up -d`, container `petcare-reverb` otomatis berjalan di `ws://localhost:8080` dengan `BROADCAST_CONNECTION=reverb`. Tidak perlu lagi menjalankan `php artisan serve` ataupun `php artisan reverb:start` secara manual di host Windows.

---

## 🔑 Data Akun Default (Hasil Seeder)

Untuk keperluan pengujian login atau API:

| Role | Email | Password |
|---|---|---|
| **Admin** | `admin@petcare.id` | `password` |
| **Dokter 1** | `andi@petcare.id` | `password` |
| **Dokter 2** | `sari@petcare.id` | `password` |
| **Dokter 3** | `budi@petcare.id` | `password` |

---

## 🛠 Cheat Sheet Perintah Sehari-hari

### Menghentikan Container (Saat Selesai Bekerja)
```bash
docker compose down
```

### Menjalankan Kembali (Keesokan Harinya)
```bash
docker compose up -d
```
*(Tidak perlu `--build` lagi, proses start akan berjalan instan).*

### Menjalankan Perintah Artisan / Composer
Semua perintah Laravel Artisan dijalankan dengan menambahkan awalan `docker compose exec app`:
* **Menjalankan semua test PHPUnit:**
  ```bash
  docker compose exec app php artisan test
  ```
* **Melihat daftar route:**
  ```bash
  docker compose exec app php artisan route:list
  ```
* **Membuat Controller baru:**
  ```bash
  docker compose exec app php artisan make:controller Api/NamaController
  ```
* **Membuat Model & Migration:**
  ```bash
  docker compose exec app php artisan make:model NamaModel -m
  ```

---

## ❓ Troubleshooting (Kendala Umum)

1. **Error: `docker: Cannot connect to the Docker daemon`**
   - *Penyebab:* Docker Desktop belum dibuka atau belum selesai loading.
   - *Solusi:* Buka aplikasi Docker Desktop dan tunggu sampai indikatornya hijau (engine running).

2. **Error port bentrok (`port is already allocated`):**
   - *Penyebab:* Ada web server lokal atau MySQL lokal (XAMPP/Laragon) yang sedang menggunakan port yang sama.
   - *Solusi:* Matikan service Apache/MySQL di XAMPP/Laragon Anda terlebih dahulu.

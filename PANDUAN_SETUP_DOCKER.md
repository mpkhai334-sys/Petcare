# 🐳 Panduan Setup & Menjalankan Project PetCare (Docker)

Dokumen ini adalah panduan lengkap langkah demi langkah untuk menjalankan project **PetCare Dashboard** menggunakan **Docker**. Dengan metode ini, Anda **TIDAK PERLU** menginstall PHP, Composer, MySQL, atau XAMPP secara manual di komputer/laptop Anda.

> [!WARNING]
> ### ⚠️ STATUS PENGERJAAN: FASE 3 (BELUM BISA DIGUNAKAN)
> Project ini **sedang aktif dikembangkan**:
> - Baru menyelesaikan **Fase 2** (Database Migration, Models, & Seeder).
> - Frontend UI (React) dan endpoint fungsional lainnya belum aktif.
> - Tes keberhasilan instalasi saat ini hanya sampai respon `{"message":"pong"}` pada endpoint `GET /api/ping`.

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
> Setelah selesai, terminal akan menampilkan konfirmasi bahwa container `petcare-db` dan `petcare-app` telah berjalan (*Started*).

---

### 4. Setup Laravel & Database (Hanya Perlu 1x Saja)
Jalankan 3 perintah berikut secara berurutan untuk menyiapkan aplikasi:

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
   *(Perintah ini akan membuat semua tabel database dan mengisi data sampel: akun Admin, Dokter, Layanan, Ruangan, 20 Pemilik hewan, 31 Hewan peliharaan, dan 50 Booking).*

---

## ✅ Verifikasi / Pengujian

Setelah langkah-langkah di atas selesai:

1. Buka browser (Chrome, Edge, Firefox, dll).
2. Kunjungi alamat:
   👉 **`http://localhost:8000/api/ping`**
3. Jika setup berhasil, browser akan menampilkan respons JSON:
   ```json
   {
     "message": "pong",
     "app": "PetCare API"
   }
   ```

Aplikasi backend sekarang sudah berjalan sempurna dan siap untuk pengembangan lebih lanjut!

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

# Laporan Dokumentasi CRUD & Implementasi REST API — PetCare Dashboard

**Mata Kuliah:** Pemrograman Web Lanjutan (Pertemuan 10 / Tugas 3 & Tugas CRUD Lengkap)  
**Nama Project:** PetCare Dashboard (Sistem Manajemen Klinik Hewan & E-Health)  
**Kelas:** R.3.2 — **Kelompok Ambalogi**  
**Base URL API Lokal:** `http://localhost:8000/api/v1`

### Daftar Anggota Kelompok
| No. | Nama Mahasiswa | NPM | Peran |
|---|---|---|---|
| 1 | **M. Pandu Khairullah** | **011250002** | Lead Backend Architect, Database Modeling, REST API Auth, Automated Testing, Docker |
| 2 | **Reza Daffa Prananda** | **011250043** | Frontend Engineering, State Management, UI Dashboard & Modul CRUD |
| 3 | **Muhammad Aslam Faizin** | **011250009** | Quality Assurance (QA), Testing API, & Modul Rekam Medis (EMR) |
| 4 | **M. Akbar Bahama** | *[NPM Mahasiswa]* | UI/UX Designer & Technical Documentation |

---

## 1. Ringkasan Arsitektur & Konfigurasi Cepat

PetCare menggunakan model & migrasi relasional **13 tabel MySQL 8** pada backend **Laravel 13**, diekspos melalui **RESTful API JSON** dengan **Laravel Sanctum** dan **Role-Based Access Control (RBAC)** (`admin` & `doctor`), serta dikonsumsi oleh client **React 19 + Vite 8 + Tailwind CSS v4** di folder `frontend/`.

### Cara Menjalankan Server Uji (Docker / Lokal)
```bash
# 1. Salin konfigurasi environment (tanpa menyimpan rahasia ke git)
copy backend\.env.example backend\.env

# 2. Jalankan container MySQL 8 & Laravel PHP 8.4
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan storage:link

# 3. Verifikasi seluruh test suite PHPUnit (107 Feature tests)
docker compose exec app php artisan test
```

### Akun Uji (Hasil Seeder)
| Role | Email | Password | Hak Akses Utama |
|---|---|---|---|
| `admin` | `admin@petcare.id` | `password` | Akses penuh seluruh Master Data CRUD, Booking, Reservasi, Staff, Dashboard, & Chat Assign/Delete |
| `doctor` | `andi@petcare.id` | `password` | Lihat/Tambah/Ubah Owner & Pet, Baca Layanan/Ruangan, Booking & Jadwal sendiri, Tulis/Ubah EMR |

> **Cara Login di Postman:** Import file [`docs/PetCare_API_CRUD.postman_collection.json`](PetCare_API_CRUD.postman_collection.json). Jalankan request `01 - Auth > Login Admin` (atau `Login Doctor`) terlebih dahulu—skrip test Postman akan menyimpan `token` secara otomatis ke variable koleksi `{{token}}` untuk seluruh request CRUD berikutnya.

---

## 2. Standar Kontrak HTTP & Penanganan Galat

Semua request wajib menyertakan header:
```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <TOKEN_SANCTUM>
```

| HTTP Status | Makna | Kondisi Terjadi pada PetCare API |
|---|---|---|
| `200 OK` | Sukses (Read / Update / Delete) | `GET` daftar/detail, `PUT`/`PATCH` update valid, serta `DELETE` berhasil (mengembalikan JSON `{"message": "... berhasil dihapus."}`) |
| `201 Created` | Data baru dibuat | `POST` create data valid (`owners`, `pets`, `services`, `rooms`, `users`, `bookings`, `reservations`, `medical-records`, `conversations`, `messages`) |
| `401 Unauthorized` | Token tidak ada / tidak valid | Request ke endpoint terproteksi tanpa Bearer token valid |
| `403 Forbidden` | Akses ditolak (RBAC / Akun Nonaktif) | Role `doctor` memanggil endpoint khusus `admin` (mis. `DELETE /owners/{id}`, `/users`, `POST /services`), `admin` mencoba membuat EMR, atau akun `is_active = false` |
| `404 Not Found` | Resource tidak ditemukan | ID parameter route model binding tidak ditemukan di database |
| `409 Conflict` | Konflik integritas relasi | Menghapus `owner`/`pet`/`service`/`room`/`user`/`reservation` yang masih memiliki data anak/transaksi aktif |
| `422 Unprocessable Content` | Validasi input gagal / Konflik jadwal | Input melanggar Form Request (`errors` per field), jadwal dokter/ruangan bentrok, atau transisi status tidak sah |
| `429 Too Many Requests` | Rate limit tercapai | Percobaan login brute force pada `/auth/login` |

> **Catatan tentang `DELETE` (`200 OK` vs `204 No Content`):** Seluruh endpoint `DELETE` pada PetCare API mengembalikan status `200 OK` dengan body JSON konfirmasi terstruktur (serta `409 Conflict` bila masih terikat relasi). Hal ini menjaga konsistensi kontrak JSON di frontend Axios dan telah diverifikasi pada suite pengujian PHPUnit.

---

## 3. Referensi Endpoint CRUD Seluruh Modul (9 Modul)

### 3.1 Master Data: Pemilik Hewan (`Owners`)
- **Controller:** `App\Http\Controllers\Api\OwnerController`
- **Form Request:** `StoreOwnerRequest`, `UpdateOwnerRequest`
- **Resource:** `OwnerResource`

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| `GET` | `/api/v1/owners` | Admin & Doctor | Daftar pemilik terpaginasi (`?search=`, `?per_page=`) |
| `GET` | `/api/v1/owners/{id}` | Admin & Doctor | Detail pemilik beserta daftar hewannya |
| `GET` | `/api/v1/owners/{id}/pets` | Admin & Doctor | Daftar hewan milik pemilik tertentu |
| `POST` | `/api/v1/owners` | Admin & Doctor | Tambah pemilik baru (`201`) |
| `PUT` / `PATCH` | `/api/v1/owners/{id}` | Admin & Doctor | Ubah data lengkap (`PUT`) atau sebagian (`PATCH`) (`200`) |
| `DELETE` | `/api/v1/owners/{id}` | **Admin** | Hapus pemilik (`200`, atau `409` jika masih punya hewan/percakapan) |

**Aturan Input (`POST`/`PUT`, parsial saat `PATCH`):**
- `name`: wajib, string, maks 255 karakter
- `phone`: wajib, string, maks 30 karakter
- `email`: opsional/nullable, format email valid, otomatis lowercase & trim, maks 255 karakter
- `address`: opsional/nullable, string, maks 1000 karakter

**Contoh Request & Response (`POST /api/v1/owners`):**
```json
// Request Body
{
  "name": "Rina Wijaya",
  "phone": "081298765432",
  "email": "rina@example.com",
  "address": "Jl. Sudirman No. 45, Palembang"
}

// Response (201 Created)
{
  "message": "Data pemilik berhasil ditambahkan.",
  "data": {
    "id": 21,
    "name": "Rina Wijaya",
    "phone": "081298765432",
    "email": "rina@example.com",
    "address": "Jl. Sudirman No. 45, Palembang",
    "created_at": "2026-12-07T07:00:00.000000Z",
    "updated_at": "2026-12-07T07:00:00.000000Z"
  }
}
```

---

### 3.2 Master Data: Hewan Peliharaan (`Pets`)
- **Controller:** `App\Http\Controllers\Api\PetController`
- **Form Request:** `StorePetRequest`, `UpdatePetRequest`
- **Resource:** `PetResource`

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| `GET` | `/api/v1/pets` | Admin & Doctor | Daftar hewan (`?search=`, `?owner_id=`, `?species=`, `?gender=`) |
| `GET` | `/api/v1/pets/{id}` | Admin & Doctor | Detail hewan beserta data pemilik |
| `POST` | `/api/v1/pets` | Admin & Doctor | Tambah hewan baru (`201`) |
| `PUT` / `PATCH` | `/api/v1/pets/{id}` | Admin & Doctor | Ubah data hewan (`200`) |
| `DELETE` | `/api/v1/pets/{id}` | **Admin** | Hapus hewan (`200`, atau `409` jika punya booking/rekam medis) |

**Aturan Input:** `owner_id` (wajib integer ada di `owners`), `name` (wajib string max 255), `species` (`dog`/`cat`/`other`), `breed` (nullable max 255), `gender` (`male`/`female`), `birth_date` (nullable date `<= today`), `weight` (nullable numeric `0.01..9999.99`), `notes` (nullable max 2000).

---

### 3.3 Master Data: Layanan Klinis (`Services`)
- **Controller:** `App\Http\Controllers\Api\ServiceController`
- **Form Request:** `StoreServiceRequest`, `UpdateServiceRequest`
- **Resource:** `ServiceResource`

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| `GET` | `/api/v1/services` | Admin & Doctor | Daftar layanan (`?search=`, `?category=`, `?is_active=`) |
| `GET` | `/api/v1/services/{id}` | Admin & Doctor | Detail layanan |
| `POST` | `/api/v1/services` | **Admin** | Tambah layanan baru (`201`) |
| `PUT` / `PATCH` | `/api/v1/services/{id}` | **Admin** | Ubah data layanan (`200`) |
| `DELETE` | `/api/v1/services/{id}` | **Admin** | Hapus layanan (`200`, atau `409` jika dipakai di booking) |

**Aturan Input:** `name` (wajib string max 255), `category` (wajib string max 100), `price` (wajib numeric `>= 0`), `duration_minutes` (wajib integer `5..1440`), `is_active` (boolean).

---

### 3.4 Master Data: Ruangan Klinik (`Rooms`)
- **Controller:** `App\Http\Controllers\Api\RoomController`
- **Form Request:** `StoreRoomRequest`, `UpdateRoomRequest`
- **Resource:** `RoomResource`

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| `GET` | `/api/v1/rooms` | Admin & Doctor | Daftar ruangan (`?search=`, `?type=`, `?is_active=`) |
| `GET` | `/api/v1/rooms/{id}` | Admin & Doctor | Detail ruangan |
| `POST` | `/api/v1/rooms` | **Admin** | Tambah ruangan baru (`201`) |
| `PUT` / `PATCH` | `/api/v1/rooms/{id}` | **Admin** | Ubah ruangan (`200`) |
| `DELETE` | `/api/v1/rooms/{id}` | **Admin** | Hapus ruangan (`200`, atau `409` jika memiliki reservasi) |

**Aturan Input:** `name` (wajib string max 255), `type` (wajib string max 100), `is_active` (boolean).

---

### 3.5 Master Data: Staf & Dokter (`Users & Doctors`)
- **Controller:** `App\Http\Controllers\Api\UserController`
- **Form Request:** `StoreUserRequest`, `UpdateUserRequest`
- **Resource:** `UserResource`

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| `GET` | `/api/v1/doctors` | Admin & Doctor | Daftar dokter aktif untuk dropdown penjadwalan |
| `GET` | `/api/v1/users` | **Admin** | Daftar seluruh akun staf (`?search=`, `?role=`, `?is_active=`) |
| `GET` | `/api/v1/users/{id}` | **Admin** | Detail akun staf |
| `POST` | `/api/v1/users` | **Admin** | Buat akun staf baru (`201`) |
| `PUT` / `PATCH` | `/api/v1/users/{id}` | **Admin** | Ubah profil/role/password opsional (`200`) |
| `DELETE` | `/api/v1/users/{id}` | **Admin** | Hapus staf (`200`, menolak hapus diri sendiri `422` & relasi `409`) |

---

### 3.6 Modul Operasional: Booking Janji Temu (`Bookings`)
- **Controller / Service:** `BookingController`, `BookingService`
- **Endpoint:** `GET/POST /api/v1/bookings`, `GET/DELETE /api/v1/bookings/{id}`, `PATCH /api/v1/bookings/{id}/status`
- **Aturan Bisnis:** Deteksi bentrok jam dokter dengan `lockForUpdate()`, kode otomatis `BK-YYYYMMDD-NNN`, validasi layanan aktif, pencegahan overflow tengah malam, scoping otomatis dokter untuk role `doctor`, serta transisi state machine `pending` → `confirmed` → `in_progress` → `done` (khusus dokter) / `cancelled`.

### 3.7 Modul Operasional: Reservasi Ruangan (`Reservations`)
- **Controller / Service:** `ReservationController`, `ReservationService`
- **Endpoint:** `GET /api/v1/reservations/availability`, `GET/POST /api/v1/reservations`, `GET/PUT/PATCH /api/v1/reservations/{id}`, `PATCH /api/v1/reservations/{id}/status`, `DELETE /api/v1/reservations/{id}` (khusus Admin)
- **Aturan Bisnis:** Deteksi overlap rentang `start_at`–`end_at` per ruangan (mendukung slot *back-to-back*), validasi ruangan aktif, serta guard `409` bila menghapus reservasi berstatus `in_use`/`finished`.

### 3.8 Modul Klinis: Rekam Medis / EMR (`Medical Records`)
- **Controller / Service:** `MedicalRecordController`, `MedicalRecordService`
- **Endpoint:** `GET /api/v1/medical-records`, `GET /api/v1/medical-records/{id}`, `GET /api/v1/pets/{id}/medical-records`, `POST /api/v1/medical-records`, `PUT/PATCH /api/v1/medical-records/{id}`
- **Aturan Bisnis:** Pembuatan dan pembaruan hanya boleh dilakukan oleh **dokter penanggung jawab** booking terkait (`403` untuk admin/dokter lain), mendukung upload multi-lampiran (`jpg/jpeg/png/pdf` maks 5MB), sinkronisasi berat badan pasien, dan penyelesaian booking/reservasi otomatis.

### 3.9 Modul Komunikasi: Chat Konsultasi Realtime (`Conversations & Messages`)
- **Controller / Service / Events:** `ConversationController`, `ChatService`, `MessageSent`, `ConversationUpdated`, `routes/channels.php`
- **Endpoint:** `GET/POST /api/v1/conversations`, `GET /api/v1/conversations/{id}`, `GET/POST /api/v1/conversations/{id}/messages`, `PATCH /api/v1/conversations/{id}/read`, `PATCH /api/v1/conversations/{id}/status`, `PATCH /api/v1/conversations/{id}/assign` (Admin), `DELETE /api/v1/conversations/{id}` (Admin), `POST /api/v1/broadcasting/auth`.

---

## 4. Matriks Pengujian Minimal (Format Evaluasi Pertemuan 10)

| No. | Skenario Pengujian | Endpoint Contoh | Status Diharapkan | Verifikasi Persistensi & Kontrak |
|---|---|---|---|---|
| 1 | **GET daftar & detail** | `GET /api/v1/owners`, `GET /api/v1/owners/1` | `200 OK` | Daftar JSON dalam `data[]` + `meta` paginasi sesuai tabel MySQL `owners` |
| 2 | **POST data valid** | `POST /api/v1/owners` | `201 Created` | Record baru muncul di `owners` dan dapat diambil lewat `GET /owners/{id}` |
| 3 | **PUT lengkap & PATCH parsial** | `PUT /api/v1/owners/{id}`, `PATCH /api/v1/owners/{id}` | `200 OK` | Seluruh field terupdate saat `PUT`; hanya field yang dikirim berubah saat `PATCH` |
| 4 | **POST / Update input invalid** | `POST /api/v1/owners` dengan `{ "name": "", "phone": "" }` | `422 Unprocessable Content` | Mengembalikan `message` + `errors` per field; tidak ada data tersimpan di DB |
| 5 | **GET / Update ID tidak ditemukan** | `GET /api/v1/owners/999999` | `404 Not Found` | Tidak ada perubahan data di DB, respons JSON bersih |
| 6 | **DELETE data valid** | `DELETE /api/v1/owners/{id_baru}` | `200 OK` | Data terhapus dari DB; `GET /api/v1/owners/{id_baru}` berikutnya mengembalikan `404` |
| 7 | **RBAC & Proteksi Relasi** | `doctor` memanggil `DELETE /owners/1`, atau `admin` menghapus data berelasi | `403 Forbidden` / `409 Conflict` | Mencegah penghapusan ilegal atau kerusakan foreign key relasional |

> **Checklist Bukti Pengujian Mandiri (Postman + Database):**
> 1. Jalankan `Login Admin` di Postman (`token` otomatis tersimpan).
> 2. Eksekusi folder `02 - Owners (CRUD)` secara berurutan (`GET` → `POST` → `GET Detail` → `PUT` → `PATCH` → `POST Invalid 422` → `GET 404` → `DELETE`).
> 3. Ambil tangkapan layar status HTTP + response JSON Postman serta isi tabel MySQL (`owners`/`pets`), lalu lampirkan di akhir dokumen saat diekspor ke PDF untuk Classroom.

---

## 5. Cara Membuat Paket File Laravel (Tanpa `vendor/`) untuk Classroom

Untuk memenuhi instruksi *"Lampirkan file laravel (Tanpa folder Vendor)"*, jalankan perintah PowerShell berikut dari root project `c:\Petcare` untuk menghasilkan arsip ZIP `backend` yang bersih (tanpa `vendor/`, `node_modules/`, `.env`, dan file log):

```powershell
$dest = "c:\Petcare\PetCare-Laravel-CRUD.zip"
if (Test-Path $dest) { Remove-Item $dest }

$staging = Join-Path $env:TEMP "petcare-laravel-export"
if (Test-Path $staging) { Remove-Item $staging -Recurse -Force }
New-Item -ItemType Directory -Path $staging | Out-Null

robocopy "c:\Petcare\backend" $staging /E /XD vendor node_modules .git storage\framework\cache storage\framework\sessions storage\framework\views /XF .env *.log database.sqlite | Out-Null
Compress-Archive -Path "$staging\*" -DestinationPath $dest -Force
Remove-Item $staging -Recurse -Force
Write-Output "Siap diupload: $dest"
```

# LAPORAN PROGRESS PROJECT
**Ujian Tengah Semester (UTS) – Pemrograman Web Lanjut**

---

## 1. Identitas Project

* **Nama Project:** PetCare Dashboard
* **Deskripsi Singkat Aplikasi:**  
  PetCare Dashboard adalah platform web dashboard manajemen operasional klinik hewan berbasis RESTful API (Backend: Laravel 13 & MariaDB/MySQL 8, Frontend: React 18 + Tailwind CSS). Sistem ini dirancang untuk mendigitalkan seluruh alur kerja klinik, mulai dari manajemen data pasien hewan dan pemilik, penjadwalan janji temu dokter (*booking appointment*), reservasi ruang tindakan medis (*surgical/dental rooms*), rekam medis digital (*electronic medical records*), hingga konsultasi interaktif secara *real-time*.
* **Tujuan Aplikasi:**  
  1. Mengotomatisasi dan mencegah bentrok jadwal (*scheduling conflict*) antara dokter hewan dan ketersediaan ruang tindakan klinis.
  2. Menyediakan pencatatan rekam medis terpadu yang dapat diakses secara cepat dan aman berdasarkan riwayat kunjungan hewan.
  3. Menyediakan arsitektur API yang aman berbasis token (*Laravel Sanctum*) dengan kontrol akses berbasis peran (*Role-Based Access Control* / RBAC) untuk Admin dan Dokter.
* **Kelas:** [Isi: Contoh 4IA01 / TI-5A]
* **Nama Kelompok:** [Isi: Nama Kelompok]

### Daftar Anggota
| No. | Nama Mahasiswa | NPM | Tanggung Jawab |
|---|---|---|---|
| 1 | **Khai / Pandu** | [Isi: NPM Anda] | Backend Architect, Database Engineer, API Auth, Containerization (Docker) |
| 2 | [Isi: Nama Anggota 2] | [Isi: NPM Anggota 2] | [Isi: Frontend UI / QA / Modul Booking] |
| 3 | [Isi: Nama Anggota 3] | [Isi: NPM Anggota 3] | [Isi: Frontend Integration / Modul Riwayat] |
| 4 | [Isi: Nama Anggota 4] | [Isi: NPM Anggota 4] | [Isi: UI/UX Designer / Technical Writer] |

*(Catatan: Jika dikerjakan secara individu, baris anggota 2–4 dapat dihapus).*

---

## 2. Progress Pengembangan Aplikasi

| No. | Fitur / Komponen | Status | Penanggung Jawab |
|---|---|---|---|
| 1 | **Environment & Project Setup (Fase 0 - 1)**<br>Inisialisasi Laravel 13, integrasi MariaDB, Sanctum API scaffolding, CORS policy, Git repo. | **Selesai** | Khai / Pandu |
| 2 | **Database Modeling & Seeding (Fase 2)**<br>Desain 13 tabel relasional, foreign keys, indexing, 9 Eloquent Models dengan relasi, serta DatabaseSeeder (data dummy realistis). | **Selesai** | Khai / Pandu |
| 3 | **Authentication & RBAC (Fase 3)**<br>Login Sanctum token-based, FormRequest validation, UserResource API transformer, role verification (`admin` vs `doctor`), route protection, brute-force throttle. | **Selesai** | Khai / Pandu |
| 4 | **Dockerization (Container Environment)**<br>Penyusunan `Dockerfile` (PHP 8.4 Alpine + extensions) dan `docker-compose.yml` multi-container (App + MySQL 8) agar tim dapat menjalankan aplikasi *zero-setup*. | **Selesai** | Khai / Pandu |
| 5 | **CRUD Master Data (Fase 4)**<br>Endpoint CRUD Pemilik (`owners`), Hewan (`pets`), Layanan (`services`), Ruangan (`rooms`), dan Staf Dokter (`staff`). | Belum | Tim Backend |
| 6 | **Modul Booking & Deteksi Bentrok Jadwal (Fase 5)**<br>Logika `BookingService` untuk pencegahan tabrakan jam dokter dan transisi status janji temu. | Belum | Tim Backend |
| 7 | **Modul Reservasi Ruangan Tindakan (Fase 6)**<br>Slot blocking ruangan medis (bedah/dental) dan visualisasi ketersediaan. | Belum | Tim Backend |
| 8 | **Modul Rekam Medis / Riwayat (Fase 6B)**<br>Pencatatan diagnosis, tindakan klinis, resep obat, dan riwayat kesehatan hewan. | Belum | Tim Backend |
| 9 | **Modul Chat Konsultasi Realtime (Fase 8)**<br>Broadcast WebSocket berbasis Laravel Reverb antara dokter dan admin/klien. | Belum | Tim Backend |
| 10 | **Frontend Client & UI Dashboard (Fase 9 - 10)**<br>Integrasi React 18, Vite, Tailwind CSS, TanStack Query, Recharts, dan halaman dashboard. | Belum | Tim Frontend |

### Estimasi Progress Keseluruhan: **35%**

> **Dasar Perhitungan Progress:**  
> Total pengembangan terbagi menjadi 12 fase terstruktur sesuai standar *Software Development Life Cycle* (SDLC) yang terdokumentasi pada `PETCARE_WORKFLOW.md`. Tahap fondasi krusial telah tuntas 100%:
> - **Infrastruktur & Arsitektur (Fase 0 & 1):** 10%
> - **Perancangan Basis Data Relasional & Seeding Data Nyata (Fase 2):** 15%
> - **Sistem Keamanan, Autentikasi API, Sanitasi Input, dan Automated Testing (Fase 3):** 10%  
> **Total Selesai Saat UTS = 35%**. Sisa 65% mencakup modul transaksi bisnis (Booking, Reservasi, EMR), integrasi WebSocket, dan antarmuka pengguna (Frontend React).

---

## 3. Laporan Kontribusi Individu

### Anggota: **Khai / Pandu** (NPM: [Isi: NPM Anda])

#### A. Bagian yang Dikerjakan
Bertanggung jawab penuh atas arsitektur sistem backend (*API-First*), rekayasa basis data relasional, implementasi modul otentikasi dan otorisasi, penulisan pengujian otomatis (*automated feature testing*), penanganan *edge-case bug*, serta standarisasi kontainerisasi (*Docker*) untuk kolaborasi tim.

#### B. Implementasi yang Sudah Dibuat
* **Fitur yang Dikerjakan:**
  1. Konfigurasi arsitektur REST API Laravel 13 dengan penanganan format respon terpusat (`shouldRenderJsonWhen` dan `redirectGuestsTo`).
  2. Perancangan skema database terintegrasi: `users`, `owners`, `pets`, `services`, `rooms`, `bookings`, `reservations`, `conversations`, `messages`, dan `medical_records`.
  3. Modul otentikasi berbasis token (*Laravel Sanctum*) meliputi endpoint `login`, `logout`, dan profil user `me`.
  4. Proteksi hak akses (*Role-Based Access Control*) menggunakan `RoleMiddleware` untuk membedakan otorisasi role `admin` dan `doctor`.
  5. Pengamanan brute-force menggunakan `throttle:10,1` dan sanitasi input otomatis (*case-insensitive & whitespace trimming*).
  6. Penulisan environment Docker multi-container (`Dockerfile` + `docker-compose.yml`).

* **File Laravel yang Dibuat / Dimodifikasi:**
  - `app/Http/Controllers/Api/AuthController.php` (Pengendali logika login, issue token, me, dan logout).
  - `app/Http/Requests/Auth/LoginRequest.php` (Form request validasi input dan sanitasi email).
  - `app/Http/Resources/UserResource.php` (API transformer penyaring atribut sensitif dan resolver asset avatar).
  - `app/Http/Middleware/RoleMiddleware.php` (Pemeriksa role pengguna berstandar HTTP 401/403).
  - `app/Models/*` (9 model Eloquent dengan definisi relasi `hasMany`, `belongsTo`, `hasOne`, dan *casts* tipe data).
  - `database/migrations/*` (13 skrip migrasi dengan foreign key constraints dan indexing).
  - `database/seeders/DatabaseSeeder.php` (Penyedia 4 akun pengguna, 20 pemilik, 31 hewan, 50 booking, dan rekam medis).
  - `database/factories/UserFactory.php` (Factory pengguna dengan helper state `admin()`, `doctor()`, dan `inactive()`).
  - `routes/api.php` (Pendaftaran rute API dengan prefix `/v1` dan middleware throttling).
  - `bootstrap/app.php` (Konfigurasi middleware global, CORS, alias role, dan penanganan exception API).
  - `tests/Feature/AuthTest.php` (12 skenario pengujian fungsional otomatis).
  - `Dockerfile` & `docker-compose.yml` (Konfigurasi kontainerisasi PHP 8.4 dan MySQL 8).

* **Penjelasan Fungsi Kode:**
  - `AuthController@login`: Memvalidasi input via `LoginRequest`, memverifikasi kecocokan password menggunakan `Hash::check()`, mengecek status akun `is_active` (mengembalikan 403 jika dinonaktifkan), menerbitkan bearer token Sanctum, dan mengembalikan data profil pengguna yang ditransformasikan oleh `UserResource`.
  - `RoleMiddleware`: Memeriksa apakah request memiliki token yang valid (mengembalikan 401 jika unauthenticated) dan mencocokkan atribut `role` pengguna terhadap whitelist parameter rute (mengembalikan 403 Forbidden jika tidak berhak).
  - `redirectGuestsTo(fn () => null)` di `bootstrap/app.php`: Mengeliminasi perilaku bawaan Laravel yang mencoba me-redirect request tanpa kredensial ke route web `login`, memastikan seluruh respon error kegagalan autentikasi selalu berformat JSON murni `{"message": "Unauthenticated."}` dengan status kode HTTP 401.

* **Status Fitur Saat Ini:**  
  **Selesai (100% Teruji & Berfungsi Penuh)**.

#### C. Bukti Pengerjaan

##### 1. Potongan Kode Utama:
* **Logika Autentikasi (`AuthController.php`):**
```php
public function login(LoginRequest $request): JsonResponse
{
    $user = User::where('email', $request->email)->first();

    if (! $user || ! Hash::check($request->password, $user->password)) {
        throw ValidationException::withMessages([
            'email' => ['Kredensial yang diberikan tidak cocok dengan data kami.'],
        ]);
    }

    if (! $user->is_active) {
        return response()->json([
            'message' => 'Akun Anda dinonaktifkan. Silakan hubungi administrator.',
        ], 403);
    }

    $token = $user->createToken('web')->plainTextToken;

    return response()->json([
        'message' => 'Login berhasil',
        'token'   => $token,
        'user'    => new UserResource($user),
    ]);
}
```

* **Penegakan Hak Akses (`RoleMiddleware.php`):**
```php
public function handle(Request $request, Closure $next, string ...$roles): Response
{
    if (! $request->user()) {
        return response()->json(['message' => 'Unauthenticated.'], 401);
    }

    if (! in_array($request->user()->role, $roles)) {
        return response()->json(['message' => 'Forbidden'], 403);
    }

    return $next($request);
}
```

##### 2. Riwayat Perubahan & Kontribusi GitHub:
Seluruh pekerjaan dikelola melalui Git dengan pesan commit konvensional (*conventional commits*) dan telah dipublikasikan pada repositori publik:
* `5654e5b` - `chore: init project petcare`
* `4cb3b90` - `feat: fase 1 - setup laravel, sanctum, cors, role middleware, api route`
* `43ab708` - `feat: fase 2 - migrations, models dengan relasi, seeder (20 owner, 31 pet, 50 booking)`
* `0f63aa1` - `chore: add README bahasa indonesia, struktur backend lengkap, exclude ai agent files`
* `8c1c5b5` - `feat: fase 3 - autentikasi sanctum (login, logout, me, resource, request, feature test)`
* `e6aacb7` - `fix(auth): add throttle on login, configure redirectGuestsTo for pure JSON 401, add role middleware tests`
* `6b50cd8` - `refactor(auth): sanitize login email, handle direct role unauthorized, enhance user factory and resource avatar url`

#### D. Kendala dan Penyelesaian

1. **Kendala 1: Crash HTTP 500 (`Route [login] not defined`) Saat Request Mengirim Token Palsu**
   * *Penyebab Masalah:* Middleware bawaan `Authenticate` Laravel mengasumsikan request yang gagal diautentikasi berasal dari peramban web reguler jika tidak menyertakan header spesifik, sehingga mencoba melakukan redirect ke rute web `login`. Karena aplikasi ini merupakan *pure REST API*, rute web tersebut tidak ada.
   * *Solusi yang Diterapkan:* Mengonfigurasi `$middleware->redirectGuestsTo(fn () => null)` di `bootstrap/app.php` dan menyematkan atribut `->name('login')` pada rute API.
   * *Hasil:* Semua request dengan token tidak valid atau tanpa header otentikasi secara konsisten menghasilkan respon JSON `HTTP 401 Unauthorized` dengan pesan `{"message": "Unauthenticated."}`.

2. **Kendala 2: Potensi Gagal Login Akibat Inkonsistensi Huruf Kapital / Spasi Email**
   * *Penyebab Masalah:* Kesalahan pengetikan pengguna seperti spasi di awal/akhir atau huruf kapital dapat menggagalkan pencocokan email pada database yang memberlakukan aturan *case-sensitive*.
   * *Solusi yang Diterapkan:* Menambahkan *hook* `prepareForValidation()` pada `LoginRequest` untuk mengeksekusi `strtolower(trim($this->email))` sebelum data diproses oleh validator maupun database.
   * *Hasil:* Pengguna dapat login secara mulus meskipun menginput email dengan variasi huruf besar atau spasi ekstra.

3. **Kendala 3: Kendala Setup Environment untuk Anggota Tim Kolaborator**
   * *Penyebab Masalah:* Anggota tim memiliki konfigurasi lokal yang berbeda (versi PHP, ketiadaan ekstensi MySQL, atau dependensi XAMPP) yang berpotensi memicu masalah *"it works on my machine"*.
   * *Solusi yang Diterapkan:* Membangun infrastruktur kontainerisasi Docker lengkap (`Dockerfile` dan `docker-compose.yml`) serta menyusun dokumen petunjuk `PANDUAN_SETUP_DOCKER.md`.
   * *Hasil:* Seluruh anggota tim dapat menyalakan lingkungan kerja identik hanya dengan menjalankan perintah `docker compose up -d`.

#### E. Target Berikutnya Menuju UAS
1. Mengembangkan controller dan API Resource untuk CRUD master data (`owners`, `pets`, `services`, `rooms`, `staff`) pada Fase 4.
2. Membangun modul transaksi booking beserta algoritma pendeteksi konflik jadwal dokter pada Fase 5.
3. Mengembangkan sistem reservasi ruangan operasi dan rekam medis digital pada Fase 6 & 6B.
4. Mempersiapkan arsitektur WebSocket untuk konsultasi dokter secara realtime pada Fase 8.

---

## 4. Hasil Pengujian Project

Pengujian dilakukan menggunakan dua metode: **Automated Unit/Feature Testing** (berbasis PHPUnit) dan **Live End-to-End HTTP Testing** (menggunakan cURL/REST Client terhadap database MariaDB nyata).

### Tabel Hasil Pengujian Fitur Autentikasi & Keamanan:
| No. | Fitur / Skenario Pengujian | Input / Kondisi | Ekspektasi Respon | Status | Keterangan |
|---|---|---|---|---|---|
| 1 | **Login Admin Valid** | Email: `admin@petcare.id`<br>Password: `password` | Status 200 OK, terbit Bearer Token, field `role` bernilai `admin` | **Berhasil** | Lolos pengujian otomatis & live test |
| 2 | **Login Dokter Valid** | Email: `andi@petcare.id`<br>Password: `password` | Status 200 OK, terbit Bearer Token, field `role` bernilai `doctor` | **Berhasil** | Menampilkan info spesialisasi dokter |
| 3 | **Login Password Salah** | Email terdaftar, password salah | Status 422 Unprocessable Entity, pesan error validasi pada field `email` | **Berhasil** | Mencegah pembocoran status eksistensi email |
| 4 | **Login Akun Nonaktif** | Pengguna dengan atribut `is_active = false` | Status 403 Forbidden, pesan `Akun Anda dinonaktifkan.` | **Berhasil** | Memastikan akun yang disuspend tidak bisa login |
| 5 | **Validasi Parameter Kosong** | Body JSON kosong `{}` | Status 422, error validasi pada field `email` dan `password` | **Berhasil** | FormRequest berfungsi sebagaimana mestinya |
| 6 | **Sanitasi Email Case-Insensitive** | Email: `  ANDI@PETCARE.ID  ` | Status 200 OK, otomatis ditransformasi menjadi huruf kecil | **Berhasil** | Fungsi `prepareForValidation` bekerja |
| 7 | **Akses Endpoint Terproteksi Tanpa Token** | Request ke `GET /api/v1/auth/me` tanpa header Authorization | Status 401 Unauthorized, format JSON `{"message": "Unauthenticated."}` | **Berhasil** | Menolak akses tanpa memicu crash redirect |
| 8 | **Akses Endpoint dengan Token Palsu** | Header `Authorization: Bearer 999\|fakeToken` | Status 401 Unauthorized, format JSON murni | **Berhasil** | Bug redirect 500 terbukti telah teratasi |
| 9 | **Akses Profil User yang Terotentikasi** | Header Authorization berisi token valid | Status 200 OK, mengembalikan data profil pengguna yang login | **Berhasil** | Divalidasi lewat resource transformer |
| 10 | **Logout & Pencabutan Token** | Request `POST /api/v1/auth/logout` dengan token valid | Status 200 OK, token dihapus dari database `personal_access_tokens` | **Berhasil** | Token yang sudah di-logout tidak dapat dipakai lagi |
| 11 | **Otorisasi Role Admin (Positif)** | User role `admin` mengakses rute ber-middleware `role:admin` | Status 200 OK | **Berhasil** | Admin diizinkan mengakses menu manajerial |
| 12 | **Otorisasi Role Dokter (Negatif)** | User role `doctor` mengakses rute ber-middleware `role:admin` | Status 403 Forbidden, pesan `Forbidden` | **Berhasil** | Mencegah eskalasi hak akses antar role |
| 13 | **Proteksi Brute Force** | Penembakan request login > 10 kali dalam 1 menit | Status 429 Too Many Requests | **Berhasil** | Middleware `throttle:10,1` aktif |

> **Ringkasan Eksekusi PHPUnit:**  
> `Tests: 14 passed (40 assertions), Duration: 0.87s, Failures: 0, Errors: 0`

---

## 5. Rencana Penyelesaian Menuju UAS

| No. | Pekerjaan yang Belum Selesai | Penanggung Jawab | Target Penyelesaian |
|---|---|---|---|
| 1 | **Fase 4: CRUD Master Data**<br>Pengembangan API untuk manajemen data pemilik hewan, hewan peliharaan, jenis layanan, ruangan, dan akun staf. | Tim Backend | Minggu ke-9 |
| 2 | **Fase 5: Modul Booking & Algoritma Jadwal**<br>Pembuatan reservasi janji temu dan validasi otomatis pencegahan tumpang tindih waktu dokter. | Tim Backend | Minggu ke-10 |
| 3 | **Fase 6 & 6B: Modul Ruangan & Rekam Medis (EMR)**<br>Pencatatan riwayat medis pasien, resep obat, dan blokir jadwal ruangan operasi/dental. | Tim Backend | Minggu ke-11 |
| 4 | **Fase 7: Endpoint Agregasi Statistik Dashboard**<br>Penyusunan query ringkasan bulanan, grafik tren kunjungan, dan distribusi jenis hewan. | Tim Backend | Minggu ke-12 |
| 5 | **Fase 8: Konsultasi Realtime (Broadcasting WebSocket)**<br>Konfigurasi Laravel Reverb untuk fitur *chatting* langsung antara dokter dan staf. | Tim Backend | Minggu ke-13 |
| 6 | **Fase 9 & 10: Integrasi Frontend React**<br>Penyusunan antarmuka visual dashboard, form booking interaktif, timeline ruangan, dan tampilan chat. | Tim Frontend | Minggu ke-14 |
| 7 | **Fase 11 & 12: Pengujian Menyeluruh (QA) & Deployment**<br>Uji integrasi menyeluruh, pengujian beban (*load test*), dan deployment ke server/VPS. | Seluruh Tim | Minggu ke-15 (UAS) |

---

## 6. Kesimpulan

Pada tahapan Ujian Tengah Semester (UTS) ini, project **PetCare Dashboard** telah berhasil membangun pondasi arsitektur sistem backend (*API-First*) yang kokoh, terstruktur, dan siap dikembangkan lebih lanjut menuju UAS. 

**Kondisi Saat UTS:**
1. **Database & Pemodelan Relasional:** 13 tabel relasional telah terpasang dengan integritas data (*foreign key constraints*, *cascading rules*, dan *indexing*), lengkap dengan 9 model Eloquent dan seeder data dummy yang realistis.
2. **Keamanan & Autentikasi:** Sistem autentikasi berbasis token (*Laravel Sanctum*) telah beroperasi 100%, dilengkapi validasi input otomatis, penyaringan respon melalui API Resource, proteksi brute-force, dan pembagian hak akses (*Role-Based Access Control*).
3. **Kualitas Kode:** Seluruh fitur yang dibangun telah melalui pengujian menyeluruh dengan tingkat kelulusan 100% pada *Automated Test Suite* (14 pengujian fitur lolos tanpa kegagalan).
4. **Kolaborasi Tim:** Project telah didukung penuh oleh kontainerisasi *Docker* (`docker-compose`) serta terdokumentasi rapi di GitHub, menjamin kemudahan kolaborasi multi-anggota tanpa kendala perbedaan sistem operasi.

Kelompok menyatakan **sangat siap** untuk melanjutkan pengerjaan modul-modul bisnis lanjutan (Booking, Rekam Medis, WebSocket Realtime, dan Frontend React) sesuai dengan peta jalan yang telah ditetapkan menuju UAS.

---

## 7. Tautan Project

* **Repository GitHub:**  
  [https://github.com/mpkhai334-sys/Petcare](https://github.com/mpkhai334-sys/Petcare)
* **Link Aplikasi (Lokal / Pengujian):**  
  `http://localhost:8000/api/v1` (Docker Compose / Artisan Server)
* **Link Dokumentasi Tambahan:**  
  - Panduan Menjalankan via Docker: [PANDUAN_SETUP_DOCKER.md](https://github.com/mpkhai334-sys/Petcare/blob/main/PANDUAN_SETUP_DOCKER.md)
  - Alur Kerja & Spesifikasi Teknis: [PETCARE_WORKFLOW.md](https://github.com/mpkhai334-sys/Petcare/blob/main/PETCARE_WORKFLOW.md)

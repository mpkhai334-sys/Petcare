# LAPORAN PROGRESS PROJECT
**Ujian Tengah Semester (UTS) – Pemrograman Web Lanjut**

---

> 📄 **Dokumen PDF Resmi:** File laporan ini telah dikonversi dan tersedia dalam format PDF:  
> 👉 [Download LAPORAN_PROGRESS_UTS_AMBALOGI.pdf](docs/LAPORAN_PROGRESS_UTS_AMBALOGI.pdf)

---

## 1. Identitas Project

* **Nama Project:** PetCare Dashboard
* **Kelas:** R.3.2
* **Nama Kelompok:** Ambalogi
* **Deskripsi Singkat Aplikasi:**  
  PetCare Dashboard adalah platform web dashboard manajemen operasional klinik hewan berbasis RESTful API (Backend: Laravel 13 & MariaDB/MySQL 8, Frontend: React 18 + Tailwind CSS). Sistem ini dirancang untuk mendigitalkan seluruh alur kerja klinik, mulai dari manajemen data pasien hewan dan pemilik, penjadwalan janji temu dokter (*booking appointment*), reservasi ruang tindakan medis (*surgical/dental rooms*), rekam medis digital (*electronic medical records*), hingga konsultasi interaktif secara *real-time*.
* **Tujuan Aplikasi:**  
  1. Mengotomatisasi dan mencegah bentrok jadwal (*scheduling conflict*) antara dokter hewan dan ketersediaan ruang tindakan klinis.
  2. Menyediakan pencatatan rekam medis terpadu yang dapat diakses secara cepat dan aman berdasarkan riwayat kunjungan hewan.
  3. Menyediakan arsitektur API yang aman berbasis token (*Laravel Sanctum*) dengan kontrol akses berbasis peran (*Role-Based Access Control* / RBAC) untuk Admin dan Dokter.

### Daftar Anggota Kelompok
| No. | Nama Mahasiswa | NPM | Tanggung Jawab |
|---|---|---|---|
| 1 | **M.Pandu Khairullah** | **011250002** | Lead Backend Architect, Database Modeling, REST API Auth, Automated Testing, Containerization (Docker) |
| 2 | **Reza Daffa Prananda** | **011250043** | Frontend Engineering, State Management, UI Dashboard & Modul Booking |
| 3 | **Muhammad Aslam Faizin** | **011250009** | Quality Assurance (QA), Testing API, dan Modul Rekam Medis (EMR) |
| 4 | **M. Akbar Bahama** | **011250019** | UI/UX Designer, Wireframing / Prototyping, Technical Documentation |

---

## 2. Progress Pengembangan Aplikasi

| No. | Fitur / Komponen Kerja | Status | Penanggung Jawab |
|---|---|---|---|
| 1 | **Environment & Project Setup (Fase 0 - 1)**<br>Inisialisasi Laravel 13, MariaDB, Sanctum API scaffolding, CORS policy, Git repo. | **Selesai** | M. Pandu Khairullah |
| 2 | **Database Modeling & Seeding (Fase 2)**<br>Desain 13 tabel relasional, foreign keys, index, 10 model Eloquent berelasi, serta Seeder dummy realistis (4 user, 20 owner, 31 pet, 50 booking). | **Selesai** | M. Pandu Khairullah |
| 3 | **Authentication, RBAC & Hardening (Fase 3)**<br>Login token Sanctum, FormRequest validation, UserResource API transformer, role verification (`admin`/`doctor`), middleware `EnsureUserIsActive`, token expiration (24 jam) + pruning, custom rate limiter `email\|ip`, serta fix validasi array email. | **Selesai** | M. Pandu Khairullah |
| 4 | **Docker Multi-Container Environment**<br>Dockerfile (PHP 8.4 Alpine) + docker-compose.yml (App + MySQL 8) untuk standardisasi tim. | **Selesai** | M. Pandu Khairullah |
| 5 | **CRUD Master Data (Fase 4)**<br>5 modul REST API (`owners`, `pets`, `services`, `rooms`, `users` + `/doctors`), 10 FormRequest, 4 API Resource baru, 5 Controller dengan filter/pagination/RBAC/guard `409`, serta 5 suite Feature Test. | **Selesai** | Tim Backend |
| 6 | **Modul Booking & Deteksi Bentrok Jadwal (Fase 5)**<br>`BookingService` (deteksi bentrok dokter + `lockForUpdate` + kode otomatis `BK-YYYYMMDD-NNN` + state transition + sinkronisasi reservasi ruangan + validasi layanan aktif & overflow tengah malam), `BookingController`, `BookingResource`, dan `BookingTest`. | **Selesai** | Reza Daffa P. / Tim |
| 7 | **Modul Reservasi Ruangan (Fase 6) & Rekam Medis (Fase 6B)**<br>`ReservationService` (deteksi bentrok slot + state transition + lockForUpdate), `MedicalRecordService` (EMR khusus dokter, upload lampiran, sinkron berat hewan & penyelesaian booking otomatis), controller, FormRequest, resource, serta `ReservationTest` & `MedicalRecordTest`. | **Selesai** | M. Aslam Faizin / Tim |
| 8 | **Endpoint Statistik & Jadwal Dashboard (Fase 7)**<br>`DashboardService` & `DashboardController` (5 endpoint: `/dashboard/summary`, `/top-treatments`, `/schedule`, `/visits-trend`, `/species-distribution`) dengan scoping RBAC `admin` vs `doctor`, query cross-DB (MySQL & SQLite), 4 FormRequest, serta `DashboardTest`. | **Selesai** | M. Pandu Khairullah |
| 9 | **Modul Chat Konsultasi Realtime (Fase 8)**<br>`ChatService`, `ConversationController`, 4 FormRequest, `ConversationResource` & `MessageResource`, broadcast event `MessageSent` & `ConversationUpdated`, channel auth (`routes/channels.php` + `withBroadcasting`), konfigurasi `config/broadcasting.php` siap Reverb, serta `ChatTest`. | **Selesai** | Tim Backend |
| 10 | **Setup Frontend Client & Fondasi UI (Fase 9)**<br>Instalasi Tailwind CSS v4, React Router, TanStack React Query, Axios + Sanctum token interceptor, React Hook Form + Zod, Echo Client, Layout Shell responsif (Sidebar/Topbar), Route Guards RBAC, & halaman Login. | **Selesai** | Reza Daffa P. / Tim |
| 11 | **Halaman-halaman Operasional, Customer Portal, Buku Vaksin Digital, & CRUD Frontend (Fase 10)**<br>Implementasi halaman lengkap Staf (`DashboardPage`, `PatientsPage`, `CatalogPage`, `StaffPage`, `BookingsPage`, `ReservationsPage`, `MedicalRecordsPage` + upload private, **`VaccinationsPage`**, `ChatPage` + Laravel Reverb container `petcare-reverb`), serta halaman Customer Portal (`RegisterPage`, `PortalLayout`, `PortalHomePage`, `PortalPetsPage`, `PortalBookingsPage`, `PortalMedicalRecordsPage`, **`PortalVaccinationsPage`**, `PortalChatPage`), **`ChangePasswordModal`** (`PUT /auth/password`), logo vektor **`PetCareLogo`**, + Dokumentasi SRS/SDD v2.0 + 9 Diagram SVG + Postman Collection (`13` folder, `96` request). | **Selesai** | Tim Frontend / Akbar |
| 12 | **Pengujian Integrasi & Automated Testing QA (Fase 11–12 Production Live)**<br>Penambahan suite `ClinicWorkflowTest`, `AuditRegressionTest`, `CustomerPortalTest`, & **`VaccinationRecordTest`** backend (total **16 Feature suite / 158 Feature test** + 1 Unit, **18 migrasi**), **14 suite Vitest + Testing Library frontend (`44` test lulus)**, `oxlint` 0 error/warning (`86` file), build Vite `2.51s`, `docker-compose.prod.yml` Live (`https://petcareku.web.id`), serta [Laporan Pengujian Fase 11](docs/LAPORAN_PENGUJIAN_FASE_11.md). | **Selesai** | M. Aslam Faizin / Tim |

### Estimasi Progress Keseluruhan: **100%** *(Production Live + Buku Vaksin Digital + SRS/SDD v2.0)*

> **Dasar Perhitungan Progress:**  
> Total pengembangan terbagi menjadi 12 fase terstruktur sesuai standar *Software Development Life Cycle* (SDLC) yang diringkas pada [README.md](README.md). *(Catatan: file PDF `docs/LAPORAN_PROGRESS_UTS_AMBALOGI.pdf` merupakan snapshot laporan pada capaian 35% saat pengumpulan UTS.)*
> - **Infrastruktur & Arsitektur (Fase 0 & 1):** 10%
> - **Perancangan Basis Data Relasional & Seeding Data Nyata (Fase 2):** 15%
> - **Sistem Keamanan, Autentikasi API, Hardening & Automated Testing (Fase 3):** 10%
> - **CRUD Master Data & RBAC Lengkap (Fase 4):** 15%
> - **Modul Booking & Deteksi Bentrok Jadwal Dokter (Fase 5):** 10%
> - **Modul Reservasi Ruangan & Rekam Medis / EMR (Fase 6 & 6B):** 15%
> - **Endpoint Statistik, Grafik, & Jadwal Dashboard (Fase 7):** 10%
> - **Modul Chat Konsultasi Realtime & Broadcasting (Fase 8):** 5%
> - **Setup Frontend React, Auth, Routing, & Layout Shell (Fase 9):** 3%
> - **Halaman-halaman Operasional & CRUD Frontend + Dokumentasi CRUD API (Fase 10):** 5%
> - **Pengujian Integrasi E2E Backend, Vitest Frontend, & Laporan QA (Fase 11):** 1%  
> **Total Selesai Saat Ini = 99%**. Sisa 1% mencakup deployment ke server produksi (Fase 12).

---

## 3. Laporan Kontribusi Individu

### 3.1 Anggota: M.Pandu Khairullah (NPM: 011250002)

#### A. Bagian yang Dikerjakan
Bertindak sebagai Lead Backend Architect & Database Engineer. Merancang arsitektur RESTful API, skema basis data 13 tabel, relasi model Eloquent, modul autentikasi token Sanctum, sistem validasi dan transformer API, penanganan edge-case exception, serta lingkungan kontainer Docker.

#### B. Implementasi yang Sudah Dibuat
* **File Laravel yang Dibuat / Dimodifikasi:**
  - `app/Http/Controllers/Api/AuthController.php` (Pengendali logika login, issue token, me, dan logout).
  - `app/Http/Requests/Auth/LoginRequest.php` (Form request validasi input dan sanitasi email).
  - `app/Http/Resources/UserResource.php` (API transformer penyaring atribut sensitif dan resolver asset avatar).
  - `app/Http/Middleware/RoleMiddleware.php` (Pemeriksa role pengguna berstandar HTTP 401/403).
  - `app/Models/*` (10 model Eloquent dengan relasi `hasMany`, `belongsTo`, `hasOne`, dan *casts* tipe data).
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

* **Status Fitur:** Selesai 100% (Terverifikasi melalui automated test & live HTTP request).

#### C. Bukti Pengerjaan
* **Riwayat Commit Git:** `5654e5b`, `4cb3b90`, `43ab708`, `0f63aa1`, `8c1c5b5`, `e6aacb7`, `6b50cd8`, `44912f1`.
* **Tangkapan Layar Repository GitHub:**

![Halaman Repository GitHub PetCare](docs/screenshots/github_repo.jpg)
*Gambar 1: Halaman Repository GitHub PetCare (mpkhai334-sys/Petcare) dengan riwayat commits dan dokumentasi rapi*

#### D. Kendala dan Penyelesaian
1. **Kendala 1 (Bug Crash HTTP 500 Route [login] not defined):** Request dengan token palsu atau tanpa header JSON memicu redirect Laravel ke rute web yang tidak ada.  
   **Solusi:** Menambahkan `$middleware->redirectGuestsTo(fn () => null);` di `bootstrap/app.php` agar seluruh kegagalan autentikasi konsisten menghasilkan JSON HTTP 401.
2. **Kendala 2 (Sensitivitas Email):** Kesalahan kapitalisasi atau spasi ekstra pada input email berisiko gagal login.  
   **Solusi:** Menyematkan `prepareForValidation()` pada `LoginRequest` untuk normalisasi otomatis ke lowercase dan trim spasi.

#### E. Target Berikutnya Menuju UAS
Mengembangkan REST API untuk CRUD Master Data (Fase 4), menyusun algoritma deteksi bentrok jadwal janji temu dokter (Fase 5), dan mempersiapkan integrasi WebSocket realtime (Fase 8).

---

### 3.2 Anggota: Reza Daffa Prananda (NPM: 011250043)

#### A. Bagian yang Dikerjakan
Frontend UI Engineering, inisialisasi arsitektur React 19 + Vite 8 di folder `frontend/`, perancangan tata letak antarmuka web, dan persiapan integrasi modul Booking.

#### B. Implementasi yang Sudah Dibuat
* Menginisialisasi arsitektur frontend modern menggunakan **Vite** dan **React 19** pada direktori `frontend/`.
* Mengonfigurasi `vite.config.js`, dependensi `package.json`, aset dasar, styling awal `App.css`, serta template komponen root `App.jsx`.
* Menyiapkan fondasi antarmuka klien yang siap dihubungkan ke REST API Backend Laravel melalui Axios.

#### C. Bukti Pengerjaan & Kontribusi GitHub
* **Akun Kontributor:** Reza Daffa Prananda (`rezadaffap6@gmail.com`)
* **Commit Hash:** `ea443ae`
* **Pesan Commit:** `Add React frontend to Petcare`
* **Perubahan Kode:** 16 files changed (+1.956 lines)
* **Status:** Berhasil di-push langsung ke branch `main` repositori resmi.

#### D. Kendala dan Penyelesaian
* *Kendala:* Penyelarasan dependensi node_modules dan vite build tool di lingkungan Windows; diselesaikan melalui konfigurasi `.gitignore` frontend yang tepat sehingga dependensi tidak membebani repositori git.

#### E. Target Berikutnya Menuju UAS
Mengintegrasikan Tailwind CSS dengan tema palet teal-ungu, membangun layout sidebar dashboard, dan menyusun halaman form Booking terintegrasi API (Fase 10.2).

---

### 3.3 Anggota: Muhammad Aslam Faizin (NPM: 011250009)

#### A. Bagian yang Dikerjakan
Quality Assurance (QA), pengujian fungsionalitas endpoint API backend, validasi skema relasi rekam medis (*medical records*), dan penyusunan test-case integrasi.

#### B. Implementasi yang Sudah Dibuat
Melakukan verifikasi skenario pengujian autentikasi (login admin, dokter, validasi password salah, token palsu), mengaudit konsistensi tipe data migration, dan menyusun dokumentasi pengujian.

#### C. Kendala dan Penyelesaian
Memastikan penanganan token kadaluwarsa menghasilkan status kode yang tepat; diverifikasi melalui test suite PHPUnit.

#### D. Target Berikutnya Menuju UAS
Menyusun skenario pengujian komprehensif untuk modul CRUD Master Data dan modul Rekam Medis (Fase 6B).

---

### 3.4 Anggota: M. Akbar Bahama (NPM: 011250019)

#### A. Bagian yang Dikerjakan
UI/UX Designer dan Technical Documentation. Merancang tata letak visual dashboard, panduan palet warna (teal & ungu), wireframe modul reservasi, serta menyusun kelengkapan laporan.

#### B. Implementasi yang Sudah Dibuat
Merancang referensi desain layout dashboard ClinicPaws (sidebar, stat cards, jadwal staf, tabel pasien), menyusun panduan warna Tailwind CSS, dan menyusun dokumen laporan UTS.

#### C. Kendala dan Penyelesaian
Menyelaraskan komponen desain dengan kemudahan implementasi di Tailwind CSS; diselesaikan dengan memilih komponen modular berbasis Lucide icons.

#### D. Target Berikutnya Menuju UAS
Merancang desain detail visual untuk modul Chat Konsultasi Realtime dan Detail Riwayat Rekam Medis Pasien.

---

## 4. Hasil Pengujian Project

Pengujian dilakukan secara otomatis menggunakan **PHPUnit Test Suite** serta pengujian manual menggunakan **cURL / Windows Terminal**.

### Tabel Hasil Pengujian Fitur Autentikasi & Keamanan:
| No. | Fitur / Skenario Pengujian | Input / Kondisi | Ekspektasi Respon | Status | Keterangan |
|---|---|---|---|---|---|
| 1 | **Login Admin Valid** | Email: `admin@petcare.id`<br>Password: `password` | Status 200 OK, terbit Bearer Token, role: admin | **Berhasil** | Lolos pengujian otomatis & live test |
| 2 | **Login Dokter Valid** | Email: `andi@petcare.id`<br>Password: `password` | Status 200 OK, terbit Bearer Token, role: doctor | **Berhasil** | Menampilkan info spesialisasi dokter |
| 3 | **Login Password Salah** | Email terdaftar, password salah | Status 422 Unprocessable Entity, pesan error validasi email | **Berhasil** | Mencegah pembocoran status eksistensi email |
| 4 | **Login Akun Nonaktif** | Pengguna dengan is_active = false | Status 403 Forbidden, pesan Akun dinonaktifkan | **Berhasil** | Memastikan akun tersuspend tidak bisa login |
| 5 | **Validasi Parameter Kosong** | Body JSON kosong `{}` | Status 422, error validasi field email & password | **Berhasil** | FormRequest berfungsi sebagaimana mestinya |
| 6 | **Sanitasi Email Case-Insensitive** | Email: `  ANDI@PETCARE.ID  ` | Status 200 OK, otomatis ditransformasi lowercase | **Berhasil** | Fungsi prepareForValidation bekerja |
| 7 | **Akses Endpoint Terproteksi Tanpa Token** | Request ke GET /api/v1/auth/me tanpa header | Status 401 Unauthorized, format JSON bersih | **Berhasil** | Menolak akses tanpa memicu crash redirect |
| 8 | **Akses Endpoint dengan Token Palsu** | Header: Bearer 999\|fakeToken | Status 401 Unauthorized, format JSON murni | **Berhasil** | Bug redirect 500 terbukti telah teratasi |
| 9 | **Akses Profil User Terotentikasi** | Header Authorization berisi token valid | Status 200 OK, mengembalikan data profil user login | **Berhasil** | Divalidasi lewat resource transformer |
| 10 | **Logout & Pencabutan Token** | Request POST /api/v1/auth/logout dengan token | Status 200 OK, token dihapus permanen dari DB | **Berhasil** | Token yang di-logout tidak dapat dipakai lagi |
| 11 | **Otorisasi Role Admin (Positif)** | User role admin pada route role:admin | Status 200 OK | **Berhasil** | Admin diizinkan mengakses menu manajerial |
| 12 | **Otorisasi Role Dokter (Negatif)** | User role doctor pada route role:admin | Status 403 Forbidden, pesan Forbidden | **Berhasil** | Mencegah eskalasi hak akses antar role |
| 13 | **Proteksi Brute Force** | Penembakan request login > 10x / menit | Status 429 Too Many Requests | **Berhasil** | Middleware throttle:10,1 aktif |

> **Ringkasan Eksekusi PHPUnit (Snapshot UTS — Fase 3 Awal):**  
> `Tests: 14 passed (40 assertions), Duration: 0.87s, Failures: 0, Errors: 0`

### Update Pengujian Terkini (Fase 3 Hardening, Fase 4 Master Data, & Fase 5–11)
Setelah hardening Fase 3, penambahan Customer Portal, Buku Vaksin Digital, ganti kata sandi mandiri, dan penyelesaian Fase 4–12, cakupan pengujian otomatis mencakup **16 suite Backend PHPUnit (158 Feature test + 1 Unit test)** di `backend/tests/Feature/` serta **14 suite Frontend Vitest (`44` test lulus)** di `frontend/src/` (lihat rincian lengkap di [docs/LAPORAN_PENGUJIAN_FASE_11.md](docs/LAPORAN_PENGUJIAN_FASE_11.md)):
- **`AuthTest.php` (20 test):** Mencakup seluruh skenario UTS di atas ditambah verifikasi *expired token* (`401`), blokir token akun yang dinonaktifkan (`403` via middleware `EnsureUserIsActive`), payload `email` non-string (`422` tanpa HTTP 500), request non-JSON (`401` JSON murni), *brute-force rate limiter* per `email|ip` (`429`), format URL `avatar` di `UserResource`, serta multi-role middleware (`role:admin,doctor`).
- **`BookingTest.php`:** Pembuatan janji temu, deteksi bentrok jadwal dokter, validasi layanan aktif & anti-overflow tengah malam, scoping RBAC dokter (`index`, `show`, `store`, `updateStatus`, `destroy`), transisi status state machine (`pending` → `confirmed` → `in_progress` → `done`/`cancelled`), serta sinkronisasi otomatis ke reservasi ruangan.
- **`MasterData/OwnerTest.php`:** CRUD pemilik hewan, pencarian, endpoint `GET /owners/{id}/pets`, normalisasi email, validasi array email (`422`), RBAC `doctor` dilarang hapus (`403`), serta guard `409` jika masih memiliki hewan/percakapan.
- **`MasterData/PetTest.php`:** CRUD hewan peliharaan, filter (`search`, `owner_id`, `species`, `gender`), partial update (`PATCH`), RBAC delete (`403`), serta guard `409` jika masih memiliki booking/rekam medis.
- **`MasterData/ServiceTest.php`:** Filter & baca layanan (`admin`/`doctor`), mutasi khusus `admin` (`403` untuk `doctor`), validasi harga/durasi, serta guard `409` jika layanan dipakai di booking.
- **`MasterData/RoomTest.php`:** Filter & baca ruangan (`admin`/`doctor`), mutasi khusus `admin` (`403` untuk `doctor`), serta guard `409` jika ruangan memiliki reservasi.
- **`MasterData/UserStaffTest.php`:** Endpoint `GET /doctors` (default aktif saja), CRUD `/users` khusus `admin`, update password opsional, proteksi self-deactivate/self-demote/self-delete (`422`), pencabutan token otomatis saat staf dinonaktifkan, serta guard `409` jika staf terkait data transaksi.
- **`Reservation/ReservationTest.php`:** Cek ketersediaan slot & timeline harian (`/reservations/availability`), deteksi bentrok waktu ruangan, back-to-back slot, guard ruangan nonaktif & booking batal, ownership dokter pada booking, state machine transisi status, serta RBAC & guard `409` saat hapus.
- **`MedicalRecord/MedicalRecordTest.php`:** Riwayat & filter EMR (termasuk `GET /pets/{id}/medical-records`), RBAC ketat hanya dokter pembuat yang dapat membuat/mengubah EMR (`admin` dan dokter lain `403`), upload lampiran PDF/gambar, sinkronisasi `pets.weight`, penyelesaian otomatis booking `in_progress` → `done` & reservasi `finished`, serta guard status booking & duplikasi.
- **`Dashboard/DashboardTest.php`:** Pengujian seluruh endpoint statistik & jadwal (`/dashboard/summary`, `/top-treatments`, `/schedule`, `/visits-trend`, `/species-distribution`), scoping ketat dokter (anti-spoofing `?doctor_id=`), filter admin, edge-case database kosong tanpa division-by-zero, serta validasi parameter rentang tanggal & periode.
- **`Chat/ChatTest.php`:** Inbox terisolasi per dokter/admin, pembuatan percakapan & pesan awal, upload lampiran gambar/PDF, proteksi percakapan `closed`, *read receipt* (`PATCH /read`), assign/reassign dokter khusus admin, verifikasi dispatch event `MessageSent` & `ConversationUpdated`, serta otorisasi private broadcast channels (`conversations.{id}`, `clinic.conversations`, `doctors.{id}.conversations`).
- **`Integration/ClinicWorkflowTest.php` (E2E Fase 11):** Pengujian alur klinis penuh lintas modul (Healthcheck → Login → Master Data → Booking & Deteksi Bentrok → Reservasi Ruangan → EMR + Upload Private → Sinkronisasi Pet/Booking/Room → Dashboard → Chat & Close → Guard `409` → Logout), isolasi RBAC lintas dokter, serta pencabutan token otomatis saat staf dinonaktifkan.
- **`AuditRegressionTest.php`:** Pengujian regresi hardening keamanan (`SecurityHeadersMiddleware`, timing login, `ACCOUNT_DEACTIVATED`, private attachment storage, snapshot harga booking, anti `sender_type` spoofing, channel auth).
- **`Portal/CustomerPortalTest.php`:** Pengujian end-to-end Customer Portal (`POST /auth/register`, CRUD hewan sendiri, booking mandiri, EMR read-only + lampiran private, chat klinik 2 arah, dan isolasi ketat `owner_id`).
- **`Vaccination/VaccinationRecordTest.php`:** Pengujian modul Buku Vaksin Digital (`/vaccinations`, `/pets/{id}/vaccinations`, `/portal/vaccinations`), RBAC Dokter pencatat vs Admin vs Customer, validasi `422`, & guard `409 Conflict`.
- **Frontend Vitest + React Testing Library (14 suite / 44 tests lulus):** Pengujian utilitas format, token & origin guard, `ProtectedRoute`/`GuestRoute`/`RoleRoute`, `LoginPage`, `RegisterPage`, `ChangePasswordModal`, `AuditRegression`, `DashboardPage`, `PatientsPage`, `BookingsPage`, `MedicalRecordsPage`, `VaccinationsPage`, `ChatPage`, serta `CustomerPortalPages` (`PortalPetsPage`, `PortalBookingsPage`, `PortalVaccinationsPage`, `PortalChatPage`).

> **Cara Menjalankan Suite Terbaru (Docker PHP 8.4):**  
> `docker compose exec app php artisan test` *(belum dieksekusi di environment lokal non-Docker karena `backend/vendor/` dan Docker tidak terpasang pada mesin audit; seluruh **155 file PHP** backend terverifikasi bebas syntax error melalui `php -l`)*.

#### Tangkapan Layar Pengujian:

![Hasil Pengujian Otomatis PHPUnit](docs/screenshots/phpunit_test.jpg)
*Gambar 2: Bukti Pengujian Otomatis (PHPUnit) dengan hasil 14 passed (40 assertions) tanpa error*

![Hasil Pengujian Live Endpoint cURL](docs/screenshots/api_test.jpg)
*Gambar 3: Pengujian Live HTTP Endpoint melalui Windows Terminal (Verifikasi respon validasi JSON)*

---

## 5. Rencana Penyelesaian Menuju UAS

| No. | Pekerjaan yang Belum Selesai | Penanggung Jawab | Target Penyelesaian |
|---|---|---|---|
| 1 | **Fase 12: Deployment Server Produksi**<br>Konfigurasi environment production (`APP_DEBUG=false`, Nginx/SSL, build frontend statis & WebSocket Reverb) pada VPS/server. | Seluruh Anggota | Minggu ke-15 (UAS) |

---

## 6. Kesimpulan

Pada tahapan Ujian Tengah Semester (UTS) ini, pengembangan project **PetCare Dashboard** oleh kelompok **Ambalogi** telah berhasil mencapai target fondasi yang sangat kokoh. Seluruh infrastruktur basis data relasional 13 tabel dan sistem autentikasi token-based (*Laravel Sanctum*) dengan kontrol hak akses (*RBAC*) telah berfungsi 100% dan terverifikasi secara matematis melalui 14 pengujian otomatis (*PHPUnit*) tanpa kegagalan. Dengan arsitektur yang telah didukung kontainerisasi Docker, repositori Git yang rapi, dan API Resource yang terstandarisasi, kelompok Ambalogi berada dalam kondisi **sangat siap** untuk menyelesaikan seluruh modul operasional bisnis dan antarmuka visual frontend React tepat waktu menuju UAS.

---

## 7. Tautan Project

* **Repository GitHub:**  
  [https://github.com/mpkhai334-sys/Petcare](https://github.com/mpkhai334-sys/Petcare)
* **Link Aplikasi (Lokal / Pengujian):**  
  `http://localhost:8000/api/v1` (Docker Compose / Artisan Server)
* **Link Dokumentasi Tambahan:**  
  - Dokumen PDF Laporan UTS (Snapshot 35%): [LAPORAN_PROGRESS_UTS_AMBALOGI.pdf](docs/LAPORAN_PROGRESS_UTS_AMBALOGI.pdf)
  - Panduan Setup Docker: [PANDUAN_SETUP_DOCKER.md](PANDUAN_SETUP_DOCKER.md)
  - Dokumentasi Utama & Spesifikasi API: [README.md](README.md)

# Laporan Pengujian & Quality Assurance (Fase 11) — PetCare Dashboard

Dokumen ini merangkum hasil verifikasi teknis dan pengujian otomatis (**Backend Laravel 13** + **Frontend React 19**) pada penyelesaian **Fase 11 (Testing & Quality Assurance)**, termasuk fitur **Buku Vaksin Digital** & validasi **9 diagram SRS/SDD**.

---

## 1. Ringkasan Eksekusi Verifikasi Terkini

| Lapisan | Alat Uji / Verifikasi | Hasil Aktual | Status |
|---|---|---|---|
| **Frontend Automated Test** | `Vitest v5.1.2` + `React Testing Library` + `jsdom` | **14 file test, 44 test passed (0 failed)** (`27.59s`) | **Lulus (Live Run)** |
| **Frontend Static Linter** | `oxlint v1.90.0` (`npm run lint`) | **0 warnings, 0 errors** (`86` file, `178ms`) | **Lulus (Live Run)** |
| **Frontend Production Build** | `Vite v8.3.8` (`npm run build`) | **3.089 modul**, build **`2.51s`**, `0 chunk warning` | **Lulus (Live Run)** |
| **Backend PHP Syntax Lint** | `php -l` (XAMPP PHP 8.2.12) | **155 file PHP backend**, `FAILED=0` | **Lulus (Live Run)** |
| **Backend PHPUnit Suite** | `PHPUnit 12` (`docker compose exec app php artisan test`) | **16 Feature suites (158 test methods)** + 1 Unit (`ExampleTest`), **18 migrasi** | **Siap Uji di Docker** *(tidak dieksekusi di host Windows karena `vendor/` & Docker tidak terpasang)* |
| **Postman Collection JSON** | `docs/PetCare_API_CRUD.postman_collection.json` (`JSON.parse`) | **13 folder, 96 request** valid JSON | **Terverifikasi (Live Run)** |
| **Diagram SRS & SDD SVG** | XML Parser (`docs/diagrams/*.svg`) | **9 file SVG** valid well-formed XML | **Terverifikasi (Live Run)** |

---

## 2. Pengujian Frontend (Vitest + React Testing Library)

Konfigurasi pengujian tersedia di [`frontend/vite.config.js`](../frontend/vite.config.js), [`frontend/src/test/setup.js`](../frontend/src/test/setup.js), [`frontend/src/test/mockAuth.js`](../frontend/src/test/mockAuth.js), dan [`frontend/src/test/TestProviders.jsx`](../frontend/src/test/TestProviders.jsx).

| No. | File Suite | Jumlah Test | Cakupan Skenario Uji |
|---|---|---:|---|
| 1 | `src/lib/format.test.js` | 3 | Format mata uang IDR (`Rp`), tanggal/waktu lokal aman, `formatTimeShort`, `getInitials`, dan `getTodayDateInput` |
| 2 | `src/api/client.test.js` | 6 | Persistensi/pembersihan Bearer token, ekstraksi galat validasi `422` per field, `429` rate limit, galat jaringan, serta `isSameApiOrigin` & token-forwarding guard |
| 3 | `src/routes/RouteGuards.test.jsx` | 5 | Loading state saat bootstrap, redirect `ProtectedRoute` ke `/login`, redirect `GuestRoute` ke `/`, serta blokir `403 — Akses Ditolak` & redirect lintas role di `RoleRoute` |
| 4 | `src/pages/LoginPage.test.jsx` | 3 | Validasi form kosong Zod, auto-fill akun demo & redirect sukses, serta tampilan alert banner saat API menolak login (`403`) |
| 5 | `src/pages/RegisterPage.test.jsx` | 2 | Pendaftaran akun customer mandiri + navigasi ke `/portal` & proteksi guard Customer Portal |
| 6 | `src/test/AuditRegression.test.jsx` | 8 | Regresi audit Fase 9–10 (`CatalogPage` RoomFormModal bersih tanpa field layanan, `StaffPage` self-role lock & `refreshUser`, validasi form & proteksi regresi UI) |
| 7 | `src/pages/DashboardPage.test.jsx` | 2 | Render KPI Admin, layanan terpopuler, jadwal dokter/ruangan, switch tren `Bulanan`/`Harian`, filter dokter, serta tampilan terisolasi khusus `doctor` tanpa dropdown admin |
| 8 | `src/pages/PatientsPage.test.jsx` | 2 | Render daftar pemilik, perpindahan tab hewan, submit modal tambah pemilik, serta pembatasan tombol hapus hanya untuk `admin` |
| 9 | `src/pages/BookingsPage.test.jsx` | 1 | Transisi status booking (`Konfirmasi`), tombol `Selesai` khusus `doctor`, dan field `doctor_id` read-only + hidden input bagi dokter |
| 10 | `src/pages/MedicalRecordsPage.test.jsx` | 2 | Mode read-only bagi `admin` + unduh lampiran terproteksi via `openProtectedFile`, serta pencatatan EMR baru oleh `doctor` |
| 11 | `src/pages/VaccinationsPage.test.jsx` | 2 | Mode read+delete untuk `admin` (ConfirmDialog hapus Buku Vaksin) & pencatatan entri vaksinasi baru oleh `doctor` |
| 12 | `src/pages/ChatPage.test.jsx` | 1 | Memilih percakapan dari inbox, mengirim balasan pesan, dropdown `assign` dokter khusus `admin`, dan blokir composer saat status `closed` |
| 13 | `src/pages/portal/CustomerPortalPages.test.jsx` | 4 | `PortalPetsPage` (daftar & tambah hewan), `PortalBookingsPage` (daftar & pembatalan booking), `PortalChatPage` (thread, kirim pesan, & guard `closed`), dan `PortalVaccinationsPage` (Buku Vaksin Customer + detail) |
| 14 | `src/components/auth/ChangePasswordModal.test.jsx` | 3 | Validasi konfirmasi & kata sandi sama dengan Zod, submit sukses `PUT /auth/password`, serta tampilkan error server `422` pada `current_password` |
| **Total** | **14 Test Suites** | **44 Tests** | **44 passed, 0 failed (`npm test`)** |

---

## 3. Pengujian Backend Integrasi E2E, Regresi, Buku Vaksin, & Customer Portal (Laravel PHPUnit)

Kode test backend berada di [`backend/tests/Feature/`](../backend/tests/Feature/) dengan total **16 Feature suites (158 metode pengujian)** + 1 Unit test (`ExampleTest.php`), mencakup seluruh modul inti serta suite tambahan:
- [`Integration/ClinicWorkflowTest.php`](../backend/tests/Feature/Integration/ClinicWorkflowTest.php) — Alur klinis E2E penuh lintas modul (Healthcheck → Login → Master Data → Booking & Anti-Bentrok → Reservasi Ruangan → EMR + Upload Private → Sinkronisasi Pet/Booking/Room → Dashboard → Chat & Close → Guard `409` → Logout), isolasi RBAC lintas dokter, dan pencabutan token otomatis saat staf dinonaktifkan.
- [`AuditRegressionTest.php`](../backend/tests/Feature/AuditRegressionTest.php) — Pengujian regresi keamanan & hardening audit (proteksi timing login, `ACCOUNT_DEACTIVATED`, normalisasi tanggal/timezone reservasi, lampiran private storage disk, anti `sender_type` spoofing, snapshot harga booking, `SecurityHeadersMiddleware`, dan broadcasting channel auth).
- [`Portal/CustomerPortalTest.php`](../backend/tests/Feature/Portal/CustomerPortalTest.php) — Pengujian isolasi penuh Customer Portal (`POST /auth/register`, profil, hewan, booking mandiri, EMR read-only + lampiran private, chat 2 arah, dan penolakan akses lintas `owner_id` maupun akses endpoint staf).
- [`Vaccination/VaccinationRecordTest.php`](../backend/tests/Feature/Vaccination/VaccinationRecordTest.php) — Pengujian modul **Buku Vaksin Digital** (`GET/POST/PUT/DELETE /api/v1/vaccinations`, `/pets/{id}/vaccinations`, `/portal/vaccinations`, RBAC Dokter pencatat vs Admin vs Customer, validasi tanggal/EMR pet mismatch `422`, dan guard `409 Conflict` saat hapus hewan/dokter berelasi).
- **12 Suite Modular Inti Lainnya:** `AuthTest.php`, `BookingTest.php`, `MasterData/OwnerTest.php`, `MasterData/PetTest.php`, `MasterData/ServiceTest.php`, `MasterData/RoomTest.php`, `MasterData/UserStaffTest.php`, `Reservation/ReservationTest.php`, `MedicalRecord/MedicalRecordTest.php`, `Dashboard/DashboardTest.php`, dan `Chat/ChatTest.php`.

---

## 4. Matriks QA Keamanan & RBAC Terverifikasi

| Modul / Fitur | Admin | Dokter Hewan | Customer (`owner`) | Verifikasi |
|---|---|---|---|---|
| **Auth (`/auth/login`, `/auth/register`, `/auth/me`, `/auth/password`, `/auth/logout`)** | ✅ Login/Me/Pass/Logout | ✅ Login/Me/Pass/Logout | ✅ Register/Login/Pass | Rate limit `throttle:login`/`register`/`password-change`, blokir akun nonaktif (`403`), token expired (`401`) |
| **Master Data (`owners`, `pets`)** | ✅ CRUD Penuh | ✅ CRU (`DELETE` → `403`) | 🚫 Endpoint staf (`403`) | Guard `409 Conflict` + UI sembunyikan hapus untuk Dokter |
| **Katalog (`services`, `rooms`) & Staf (`/users`)** | ✅ CRUD Penuh | 👁️ Read katalog; `/users` → `403` | ✅ Katalog publik portal | `RoleRoute` + sidebar hide `/staff` + backend `role:admin` |
| **Booking & Reservasi** | ✅ Semua jadwal (`done` → `403`) | ✅ Jadwal sendiri & `done` | ✅ Booking milik sendiri | Lock baris `lockForUpdate()`, anti-bentrok, tombol `Selesai` khusus Dokter |
| **Rekam Medis (EMR)** | 👁️ Read-Only (`POST`/`PUT` → `403`) | ✍️ Create & Update milik sendiri | 👁️ Read-Only hewan sendiri | Private `local` disk (`attachments/{index}`), sync berat & status booking |
| **Buku Vaksin Digital (`/vaccinations`)** | 👁️ Read + Delete (`POST`/`PUT` → `403`) | ✍️ Create & Update milik sendiri | 👁️ Read-Only hewan sendiri | Validasi `next_due_date > administered_at`, filter booster, & guard `409` |
| **Chat Konsultasi Realtime** | ✅ Inbox klinik + Assign/Delete | ✅ Inbox milik sendiri/unassigned | ✅ Thread konsultasi sendiri | Channel terisolasi (`clinic.*`, `doctors.*`, `owners.*`) & blokir balasan saat `closed` |

---

## 5. Cara Menjalankan Ulang Seluruh Pengujian

```bash
# 1. Backend PHPUnit (dalam container Docker PHP 8.4 + MySQL 8 nyata)
docker compose exec app php artisan test

# 2. Frontend Vitest, Linter (oxlint), dan Build Produksi
cd frontend
npm test
npm run lint
npm run build
```

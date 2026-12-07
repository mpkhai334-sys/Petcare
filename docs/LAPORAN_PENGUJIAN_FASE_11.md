# Laporan Pengujian & Quality Assurance (Fase 11) — PetCare Dashboard

Dokumen ini merangkum hasil verifikasi teknis dan pengujian otomatis (**Backend Laravel 13** + **Frontend React 19**) pada penyelesaian **Fase 11 (Testing & Quality Assurance)**.

---

## 1. Ringkasan Eksekusi Verifikasi Terkini

| Lapisan | Alat Uji / Verifikasi | Hasil Aktual | Status |
|---|---|---|---|
| **Frontend Automated Test** | `Vitest v5.1.2` + `React Testing Library` + `jsdom` | **7 file test, 17 test passed (0 failed)** | **Lulus (Live Run)** |
| **Frontend Static Linter** | `oxlint v1.90.0` (`npm run lint`) | **0 warnings, 0 errors** (62 file) | **Lulus (Live Run)** |
| **Frontend Production Build** | `Vite v8.3.8` (`npm run build`) | **3.072 modul**, build `6.33s`, 0 chunk warning | **Lulus (Live Run)** |
| **Backend PHP Syntax Lint** | `php -l` (XAMPP PHP 8.2.12) | **127 file PHP backend**, `FAILED=0` | **Lulus (Live Run)** |
| **Backend PHPUnit Suite** | `PHPUnit 12` (`docker compose exec app php artisan test`) | **12 Feature suites (110 test methods)** + 1 Unit | **Siap Uji di Docker** *(tidak dieksekusi di host Windows karena `vendor/` & Docker tidak terpasang)* |

---

## 2. Pengujian Frontend (Vitest + React Testing Library)

Konfigurasi pengujian tersedia di [`frontend/vite.config.js`](../frontend/vite.config.js), [`frontend/src/test/setup.js`](../frontend/src/test/setup.js), [`frontend/src/test/mockAuth.js`](../frontend/src/test/mockAuth.js), dan [`frontend/src/test/TestProviders.jsx`](../frontend/src/test/TestProviders.jsx).

| No. | File Suite | Jumlah Test | Cakupan Skenario Uji |
|---|---|---:|---|
| 1 | `src/lib/format.test.js` | 3 | Format mata uang IDR (`Rp`), tanggal/waktu lokal aman, `formatTimeShort`, `getInitials`, dan `getTodayDateInput` |
| 2 | `src/api/client.test.js` | 3 | Persistensi/pembersihan Bearer token `localStorage`, ekstraksi galat validasi `422` per field, `429` rate limit, dan galat jaringan |
| 3 | `src/routes/RouteGuards.test.jsx` | 4 | Loading state saat bootstrap, redirect `ProtectedRoute` ke `/login`, redirect `GuestRoute` ke `/`, dan blokir `403 — Akses Ditolak` di `RoleRoute` |
| 4 | `src/pages/LoginPage.test.jsx` | 3 | Validasi form kosong Zod, auto-fill akun demo & redirect sukses, serta tampilan alert banner saat API menolak login (`403`) |
| 5 | `src/pages/PatientsPage.test.jsx` | 2 | Render daftar pemilik, perpindahan tab hewan, submit modal tambah pemilik, serta pembatasan tombol hapus hanya untuk `admin` |
| 6 | `src/pages/BookingsPage.test.jsx` | 1 | Transisi status booking (`Konfirmasi`), tombol `Selesai` khusus `doctor`, dan field `doctor_id` read-only + hidden input bagi dokter |
| 7 | `src/pages/ChatPage.test.jsx` | 1 | Memilih percakapan dari inbox, mengirim balasan pesan, dropdown `assign` dokter khusus `admin`, dan blokir composer saat status `closed` |
| **Total** | **7 Test Suites** | **17 Tests** | **17 passed, 0 failed (`npm test`)** |

---

## 3. Pengujian Backend Integrasi E2E & Modular (Laravel PHPUnit)

Pada Fase 11 ditambahkan suite integrasi lintas modul [`backend/tests/Feature/Integration/ClinicWorkflowTest.php`](../backend/tests/Feature/Integration/ClinicWorkflowTest.php) yang melengkapi 11 suite modular sebelumnya (total **12 Feature suites / 110 metode pengujian** + 1 Unit test):

### Skenario Utama `ClinicWorkflowTest.php` (3 E2E Tests):
1. **`test_full_clinical_lifecycle_from_registration_to_emr_dashboard_and_chat`**:
   - Verifikasi `/api/ping` (`200`), login Admin (`POST /api/v1/auth/login`), pembuatan Master Data (`Owner`, `Pet`, `Service`, `Room`), dan normalisasi email.
   - Pembuatan `Booking` (`BK-...`) + penolakan jadwal dokter bentrok (`422`), pembuatan `Reservation` terkait + cek `/reservations/availability` + penolakan slot bentrok (`422`).
   - Transisi status `booking` & `reservation`, penolakan `admin` membuat EMR (`403`), login `doctor`, pencatatan `MedicalRecord` beserta upload lampiran PDF, sinkronisasi otomatis `pets.weight`, `bookings.status = done`, dan `reservations.status = finished`.
   - Verifikasi angka `dashboard/summary`, `top-treatments`, dan `species-distribution` langsung merefleksikan kunjungan & pendapatan selesai.
   - Verifikasi alur `Chat`: buat percakapan, terima pesan `owner`, `PATCH /read`, tutup percakapan (`closed`), tolak pesan baru (`422`), dan verifikasi dispatch event `MessageSent` & `ConversationUpdated`.
   - Verifikasi guard relasional `409 Conflict` saat menghapus `owner`, `pet`, `service`, `room`, `user`, dan `reservation` yang masih terikat, serta pencabutan token setelah `logout`.
2. **`test_cross_role_rbac_isolation_across_all_modules`**:
   - Memastikan `doctor` diblokir (`403`) di seluruh rute khusus `admin` (`/users`, `POST /services`, `DELETE` master/reservasi/chat), diblokir mengakses booking/EMR/percakapan dokter lain (`403`), dan spoofing `?doctor_id=` di dashboard tetap terisolasi.
3. **`test_deactivating_staff_immediately_revokes_access_across_all_modules`**:
   - Memastikan ketika `admin` menonaktifkan akun dokter (`is_active: false`), seluruh token aktif dokter tersebut langsung dicabut dan ditolak (`401`) di seluruh modul API.

---

## 4. Matriks QA Keamanan & RBAC Terverifikasi

| Modul / Fitur | Admin | Dokter Hewan | Verifikasi |
|---|---|---|---|
| **Auth (`/auth/login`, `/auth/me`, `/auth/logout`)** | ✅ | ✅ | Rate limit `throttle:login`, blokir akun nonaktif (`403`), token expired (`401`) |
| **Master Data (`owners`, `pets`)** | ✅ CRUD Penuh | ✅ CRU (`DELETE` → `403`) | Guard `409 Conflict` + UI sembunyikan hapus untuk Dokter |
| **Katalog (`services`, `rooms`) & Staf (`/users`)** | ✅ CRUD Penuh | 👁️ Read katalog; `/users` → `403` | `RoleRoute` + sidebar hide `/staff` + backend `role:admin` |
| **Booking & Reservasi** | ✅ Semua jadwal (`done` → `403`) | ✅ Jadwal sendiri & `done` | Lock baris `lockForUpdate()`, anti-bentrok, tombol `Selesai` khusus Dokter |
| **Rekam Medis (EMR)** | 👁️ Read-Only (`POST`/`PUT` → `403`) | ✍️ Create & Update milik sendiri | Upload `jpg/jpeg/png/pdf`, sync berat & status booking |
| **Chat Konsultasi Realtime** | ✅ Inbox klinik + Assign/Delete | ✅ Inbox milik sendiri/unassigned | Isolasi channel `routes/channels.php` & blokir balasan saat `closed` |

---

## 5. Cara Menjalankan Ulang Seluruh Pengujian

```bash
# 1. Backend PHPUnit (dalam container Docker PHP 8.4)
docker compose exec app php artisan test

# 2. Frontend Vitest, Linter (oxlint), dan Build Produksi
cd frontend
npm test
npm run lint
npm run build
```

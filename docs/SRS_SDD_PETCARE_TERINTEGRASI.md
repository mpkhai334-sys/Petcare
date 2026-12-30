# DOKUMEN SPESIFIKASI KEBUTUHAN DAN DESAIN PERANGKAT LUNAK (SRS & SDD)

**Versi:** `v3.0 Final UAS` *(Disinkronkan 100% dengan Implementasi Produksi PetCare Dashboard, Customer Portal, Buku Vaksin Digital, & Hybrid AI)*  
**Mata Kuliah Terintegrasi:** Analisis dan Perancangan Sistem (`IF301`), Metode Pengujian, Rekayasa Perangkat Lunak, Technopreneurship, & Pemrograman Web Lanjutan  
**Dosen Pengampu:** **Meidyan Permata Putri, S.Kom., M.Kom.** (Ansis) • **Atin Triwahyuni, S.T., M.Eng.** (Metode Pengujian & RPL) • **Muhammad Fajar Ariwibowo, S.E., M.M.** (Technopreneurship) • **Intra Swadaya Hidayat, S.Kom., M.Kom.** (PWL)  
**Institusi:** Institut Teknologi dan Bisnis PalComTech (Kelas `R.2.5`)  

## Informasi Proyek & Kelompok Ambalogi

| Informasi | Keterangan |
|---|---|
| **Nama Judul Proyek** | **PetCare** — Sistem Manajemen Klinik Hewan, Booking Anti-Bentrok, Reservasi Ruangan, Rekam Medis, Buku Vaksin Digital, Chat Realtime, & Hybrid AI Assistant |
| **Kode / Mata Kuliah** | Project UAS Terintegrasi — Analisis dan Perancangan Sistem (`IF301`), Metode Pengujian, Rekayasa Perangkat Lunak, Technopreneurship, & Pemrograman Web Lanjutan |
| **Dosen Pengampu** | 1. **Meidyan Permata Putri, S.Kom., M.Kom.** — Analisis & Perancangan Sistem<br>2. **Atin Triwahyuni, S.T., M.Eng.** — Metode Pengujian & Rekayasa Perangkat Lunak<br>3. **Muhammad Fajar Ariwibowo, S.E., M.M.** — Technopreneurship<br>4. **Intra Swadaya Hidayat, S.Kom., M.Kom.** — Pemrograman Web Lanjutan |
| **Tim Penyusun (Kelompok Ambalogi)** | 1. **M. Pandu Khairullah** (`011250002`) — Ketua Tim / Lead Backend, DB, Hybrid AI & Docker Architect<br>2. **Reza Daffa Prananda** (`011250043`) — Frontend Engineering (React 19, Dashboard Recharts & Portal UI)<br>3. **Muhammad Aslam Faizin** (`011250009`) — Quality Assurance (Alpha/Beta Testing), Clinical Modules & AI Ethics<br>4. **Muhammad Akbar Bahama** (`011250019`) — Product, Business, UI/UX Design & SRS/SDD Documentation |
| **Versi Dokumen** | `v3.0 Final UAS` (23 Desember 2026) — Selaras penuh dengan kode produksi **https://petcareku.web.id** (**Laravel 13 + React 19 + Docker + Laravel Reverb + Hybrid Gemini/Local AI**) |

---

# BAGIAN I: SPESIFIKASI KEBUTUHAN PERANGKAT LUNAK (SRS)

## 1. Pendahuluan

### 1.1 Latar Belakang & Pernyataan Masalah

| Aspek Masalah | Deskripsi |
|---|---|
| **Problem Statement** | Operasional klinik hewan & layanan perawatan hewan sering menghadapi bentrok jadwal dokter, tumpuknya pemakaian ruang tindakan, riwayat rekam medis tercecer, hilangnya buku vaksin fisik (kertas), serta komunikasi lambat antara pemilik hewan dan klinik. |
| **Bukti & Dampak** | Pencatatan manual di akhir pekan memperpanjang waktu tunggu pelanggan, membebani admin klinik, menyulitkan dokter mengecek histori medis/vaksinasi sebelumnya, serta meningkatkan risiko kehilangan catatan dosis dan jadwal booster vaksin. |
| **Solusi Sistem** | **PetCare Dashboard & Customer Portal** dibangun sebagai platform *Client-Server* berbasis **REST API Laravel 13 (Sanctum RBAC + MySQL 8 InnoDB + Laravel Reverb WebSocket)** dan **React 19 + Vite 8 + Tailwind CSS v4** dengan antarmuka terpisah untuk Staf (`admin`, `doctor`) dan Pemilik Hewan (`customer`). |

### 1.2 Pemetaan Pemangku Kepentingan (Stakeholder Mapping)

| Stakeholder (`role`) | Peran dalam Sistem | Tanggung Jawab & Hak Akses Utama |
|---|---|---|
| **Customer / Pemilik Hewan (`customer`)** | Pengguna portal mandiri (`/register`, `/portal/*`) | Registrasi mandiri, kelola hewan milik sendiri, buat/batalkan booking aktif, baca rekam medis (EMR) & unduh lampiran terproteksi, lihat **Buku Vaksin Digital**, serta chat realtime dengan klinik. |
| **Admin Klinik (`admin`)** | Pengelola operasional penuh (`/`, `/patients`, `/catalog`, `/staff`, `/bookings`, `/reservations`, `/chat`) | Kelola penuh Master Data (pemilik, hewan, layanan, ruangan, akun staf), konfirmasi/batalkan semua booking, kelola reservasi ruangan, baca EMR & hapus catatan vaksinasi bila perlu, pantau dashboard klinik, serta assign/tutup/hapus percakapan chat. |
| **Dokter Hewan (`doctor`)** | Petugas medis penanggung jawab (`/bookings`, `/medical-records`, `/vaccinations`, `/chat`) | Lihat/tambah/ubah data pemilik & hewan, kelola jadwal booking miliknya hingga status `done`, tulis & perbarui **Rekam Medis (EMR)** + upload lampiran private, catat & ubah **Buku Vaksin Digital**, pantau dashboard pribadi, serta balas chat pasien. |

### 1.3 Ruang Lingkup, Kendala Teknis, & Kelayakan

- **Termasuk (In-Scope — Terimplementasi):**
  1. Autentikasi token **Laravel Sanctum** (`login`, `register`, `logout`, `me`, `password`), **Verifikasi Email HMAC-SHA256** & **Lupa/Reset Kata Sandi khusus email terverifikasi** via **Resend HTTPS API**, dengan kedaluwarsa token 24 jam, `EnsureUserIsActive`, proteksi akun demo (`403`), `SecurityHeadersMiddleware`, serta rate-limiter berlapis (`throttle:login`, `register`, `email-verification`, `forgot-password`, `reset-password`, `portal-booking`, `portal-chat`, `staff-upload`).
  2. CRUD Master Data (`owners`, `pets`, `services`, `rooms`, `users`) lengkap dengan *relational delete guard* `409 Conflict` & *row locking*.
  3. Penjadwalan **Booking Janji Temu** (`BK-YYYYMMDD-NNN`) dengan validasi anti-bentrok dokter & hewan (`lockForUpdate`), snapshot harga layanan, dan mesin status terkontrol.
  4. **Reservasi Ruangan Tindakan** dengan pengecekan overlap waktu (*back-to-back slot*), timeline ketersediaan harian, dan sinkronisasi otomatis status saat booking selesai.
  5. **Rekam Medis Digital (EMR)** khusus Dokter pencatat dengan unggah lampiran terproteksi di disk `local` (*private storage*), sinkronisasi berat badan hewan otomatis, dan penyelesaian booking otomatis.
  6. **Buku Vaksin Digital (`vaccination_records`)** khusus Dokter pencatat (nama vaksin, tanggal pemberian, jadwal booster berikutnya, nomor batch resmi, catatan klinis) yang dapat dipantau Admin & Pemilik Hewan di Portal.
  7. **Dashboard Analitik Klinik & Jadwal Harian** berbasis peran (`admin` seluruh klinik/per dokter, `doctor` khusus jadwal sendiri) menggunakan grafik Recharts.
  8. **Chat Konsultasi Realtime 2-Arah** berbasis **Laravel Reverb WebSocket** (`wss://`) dengan otorisasi *private channel*, *read receipt*, lampiran private, & blokir balasan saat percakapan ditutup (`closed`).
  9. **Hybrid AI (PetCare AI Assistant & AI Clinic Insight)** berbasis **Google Gemini 2.5 Flash REST API** dengan fallback deterministik **`LocalPetCareAiEngine`** berbasis database, lengkap dengan prinsip *Zero-PII*, filter keamanan klinis anti-dosis obat, *Human Oversight* (pre-fill booking/chat), serta hak penghapusan riwayat (`DELETE`).
- **Di Luar Ruang Lingkup Versi Ini (Out-of-Scope):** Integrasi *payment gateway* otomatis, notifikasi SMS/WhatsApp eksternal, koneksi langsung perangkat lab IoT, dan aplikasi mobile native (Android/iOS).
- **Stack Teknologi Aktual:** PHP 8.4 (Docker) + Laravel 13, MySQL 8.0 InnoDB, Laravel Sanctum + Reverb, Resend HTTPS Email API, Google Gemini API + Local Rule Engine, React 19 + Vite 8 + Tailwind CSS v4 + TanStack Query + React Hook Form + Zod + Recharts + Laravel Echo.

### 1.4 Hasil Elisitasi Kebutuhan & Evaluasi Responden Kampus

Elisitasi dan uji pengalaman pengguna dilakukan terhadap **5 responden kampus** (`Asher`, `Arsi`, `Mirza`, `Tegar`, dan `Rusdi`) yang menguji langsung aplikasi web PetCare:

| Responden | Area yang Diuji | Temuan & Masukan Utama | Tindak Lanjut pada Sistem / Roadmap |
|---|---|---|---|
| **1. Asher** | Chat Konsultasi Realtime | Mengusulkan integrasi notifikasi/jalur cepat ke WhatsApp agar balasan dokter/admin lebih cepat terbaca pemilik hewan. | Dicatat pada *Roadmap Pasca-UAS* (integrasi webhook pengingat WhatsApp). |
| **2. Arsi** | Kenyamanan Visual UI | Menilai tema putih-toska terang berisiko melelahkan mata staf jaga jangka panjang; menyarankan opsi *dark mode* / kontras lembut. | Kontras kartu diperlembut (`slate-50`) & *dark mode toggle* dijadwalkan di iterasi UI berikutnya. |
| **3. Mirza** | Booking, EMR & Konten Seeder | Mengusulkan cetak PDF bukti booking/vaksin serta mengganti teks contoh berbahasa Latin menjadi contoh kasus klinis Bahasa Indonesia. | **Telah Diimplementasikan:** Seeder klinik Indonesia bebas Faker (`0ad653a`) menggantikan seluruh teks Latin dengan kasus klinis nyata berbahasa Indonesia. |
| **4. Tegar** | Jadwal Dokter & Reservasi Ruangan | Mengusulkan informasi jam praktik dokter & tampilan slot pemakaian ruangan dalam urutan jam harian agar celah kosong terlihat sekilas. | **Telah Diimplementasikan:** Endpoint & tampilan timeline ketersediaan harian ruangan (`/reservations/availability?date=`) serta panel jadwal dokter harian di Dashboard. |
| **5. Rusdi** | Katalog Layanan & Responsivitas Mobile | Mengusulkan perluasan katalog non-medis (seperti *grooming*), klik nomor telepon langsung, serta kerapian tabel di layar ponsel. | **Telah Diimplementasikan sebagian:** Navigasi mobile responsif & tabel `overflow-x-auto` telah diterapkan; perluasan layanan *grooming* didukung penuh lewat CRUD Katalog Admin. |

---

## 2. Spesifikasi Kebutuhan Sistem

### 2.1 Kebutuhan Fungsional (`FR-001` s.d. `FR-030`)

| ID | Deskripsi Kebutuhan Fungsional | Prioritas | Referensi UC |
|---|---|---|---|
| **FR-001** | Sistem menyediakan registrasi mandiri calon pemilik hewan (`POST /api/v1/auth/register`) yang otomatis membuat akun `customer` terhubung ke entri `owners`. | High | UC-01 |
| **FR-002** | Sistem menyediakan login, logout (pencabutan token), profil aktif (`auth/me`), ganti sandi (`auth/password`), verifikasi email HMAC-SHA256 (`auth/email/verification-notification`, `auth/email/verify`), & reset sandi *verified-only* via Resend (`auth/forgot-password`, `auth/reset-password`). | High | UC-01 |
| **FR-003** | Sistem membatasi rute API & tampilan UI secara ketat berdasarkan peran (`admin`, `doctor`, `customer`) di server (`RoleMiddleware`) dan SPA (`RoleRoute`). | High | UC-01 |
| **FR-004** | Sistem memungkinkan pemilik hewan melihat & memperbarui profil pribadinya (`GET/PUT /api/v1/portal/profile`). | Med | UC-02 |
| **FR-005** | Sistem memungkinkan pemilik hewan menambah, melihat, mengubah, dan menghapus data hewan miliknya sendiri (`/portal/pets`, ditolak `409` jika sudah berelasi). | High | UC-02 |
| **FR-006** | Sistem memungkinkan Admin mengelola penuh data pemilik & hewan, sementara Dokter dapat menambah/mengubah data pemilik & hewan tanpa akses hapus. | High | UC-03 |
| **FR-007** | Sistem menyimpan atribut hewan sekurang-kurangnya `owner_id`, `name`, `species` (`dog`/`cat`/`other`), `breed`, `gender` (`male`/`female`), `birth_date`, `weight`, dan `notes`. | High | UC-02, UC-03 |
| **FR-008** | Sistem menyediakan katalog layanan klinis (`services`), ruangan (`rooms`), dan akun staf/dokter (`users`, `/doctors`) dengan validasi aktif/nonaktif dan guard relasional `409`. | High | UC-04 |
| **FR-009** | Sistem memungkinkan Customer maupun Staf membuat booking janji temu dengan memilih hewan, layanan aktif, dokter aktif, tanggal, dan jam mulai. | High | UC-05 |
| **FR-010** | Sistem memeriksa bentrok jadwal dokter maupun hewan secara atomik (`DB::transaction` + `lockForUpdate`) serta mencegah jam layanan melewati tengah malam (`422`). | High | UC-05 |
| **FR-011** | Sistem menyimpan booking baru dengan kode unik `BK-YYYYMMDD-NNN`, snapshot harga layanan `bookings.price`, dan status awal `pending`. | High | UC-05 |
| **FR-012** | Sistem memungkinkan Admin & Dokter memantau, mengonfirmasi, atau membatalkan booking; hanya Dokter penanggung jawab yang dapat menandai status `done`. | High | UC-06 |
| **FR-013** | Sistem memungkinkan Customer membatalkan mandiri booking miliknya yang berstatus `pending` atau `confirmed` (`DELETE /portal/bookings/{id}`). | High | UC-05, UC-06 |
| **FR-014** | Sistem menyediakan manajemen reservasi ruangan (`reservations`), pengecekan slot & timeline harian (`/reservations/availability`), serta sinkronisasi status ruangan saat booking selesai/batal. | High | UC-10 |
| **FR-015** | Sistem memungkinkan Dokter mencatat Rekam Medis (EMR) untuk booking berstatus `in_progress` atau `done`, termasuk unggah hingga 5 file lampiran ke private `local` disk. | High | UC-07 |
| **FR-016** | Saat EMR disimpan, sistem otomatis memperbarui `pets.weight` (jika diisi) dan opsional menyelesaikan booking (`done`) serta reservasi ruang (`finished`). | High | UC-07 |
| **FR-017** | Sistem membatasi penayangan EMR & unduhan lampiran private (`attachments/{index}`) berdasarkan hak akses peran serta isolasi kepemilikan `owner_id` di Customer Portal. | High | UC-07 |
| **FR-018** | Sistem memungkinkan Dokter mencatat & memperbarui entri **Buku Vaksin Digital** (`POST/PUT /api/v1/vaccinations`) untuk pasien hewan. | High | UC-08 |
| **FR-019** | Entri Buku Vaksin Digital wajib menyimpan `pet_id`, `doctor_id`, `vaccine_name`, `administered_at`, serta opsional `medical_record_id`, `next_due_date` (> `administered_at`), `batch_number`, dan `notes`. | High | UC-08 |
| **FR-020** | Sistem menyediakan riwayat & filter Buku Vaksin Digital (termasuk filter jadwal booster mendatang `upcoming_only`) bagi Admin, Dokter, dan Pemilik Hewan (`/portal/vaccinations`), serta akses hapus khusus Admin (`409` pada hewan/dokter berelasi). | High | UC-08 |
| **FR-021** | Sistem menyediakan 5 endpoint analitik Dashboard (`summary`, `top-treatments`, `schedule`, `visits-trend`, `species-distribution`) terisolasi peran. | Med | UC-09 |
| **FR-022** | Sistem menyediakan percakapan konsultasi 2-arah antara Pemilik Hewan (`/portal/conversations`) dan Staf (`/conversations`) lengkap dengan pencarian, unread count, & assign dokter (Admin). | High | UC-11 |
| **FR-023** | Sistem menyiarkan pesan baru (`MessageSent`) & pembaruan status (`ConversationUpdated`) secara realtime melalui **Laravel Reverb** pada *private channels* terotorisasi. | High | UC-11 |
| **FR-024** | Sistem memblokir pengiriman pesan baru (`422`) dan menonaktifkan kolom chat UI apabila percakapan telah berstatus `closed`. | High | UC-11 |
| **FR-025** | Sistem menyediakan pencarian, paginasi (`per_page` 1–100), dan filter relevan pada seluruh daftar master data, booking, reservasi, EMR, buku vaksin, dan chat. | Med | UC-02..UC-11 |
| **FR-026** | Seluruh lampiran EMR & chat disimpan pada disk `local` non-publik dan hanya dapat diakses melalui endpoint download terautentikasi dengan header `nosniff` & `CSP sandbox`. | High | UC-07, UC-11 |
| **FR-027** | Sistem menyediakan **PetCare AI Assistant** (`POST /api/v1/portal/ai/triage`) bagi Customer untuk menganalisis keluhan gejala awal hewan dengan output urgensi (`low`–`emergency`), ringkasan non-diagnostik, tips perawatan aman, pengingat booster vaksin, serta rekomendasi layanan & dokter aktif DB. | High | UC-12 |
| **FR-028** | Sistem menerapkan arsitektur **Hybrid AI** (primary Google Gemini REST `v1beta` + automatic fallback `LocalPetCareAiEngine`) dengan penyaringan **Zero-PII**, wajib persetujuan (`consent_accepted`), sanitasi prompt injection, filter anti-dosis obat (`unsafe_output`), & *emergency safety floor*. | High | UC-12 |
| **FR-029** | Sistem mencatat keputusan verifikasi **Human Oversight** pelanggan (`PATCH /api/v1/portal/ai/triage/{id}/decision`: `accepted_booking`, `consulted_chat`, `dismissed`) dengan fitur *pre-fill* formulir booking/chat serta hak hapus permanen riwayat (`DELETE`). | High | UC-12 |
| **FR-030** | Sistem menyediakan **AI Clinic Insight** (`GET /api/v1/dashboard/ai-insight`) bagi Admin dan Dokter (terisolasi scope) yang merangkum tren kunjungan, pendapatan, dan status booster vaksin menjadi 3 temuan pola data & 3 rekomendasi aksi operasional. | Med | UC-12 |

### 2.2 Kebutuhan Non-Fungsional (`NFR-001` s.d. `NFR-012`)

| ID | Kategori | Spesifikasi Target Terukur |
|---|---|---|
| **NFR-001** | Security (Password & Auth) | Password di-hash dengan bcrypt/Hash Laravel; token Sanctum memiliki TTL 24 jam, dicabut saat logout/nonaktif/ubah peran, & dilindungi timing attack guard saat login. |
| **NFR-002** | Security (SQL Injection) | Seluruh query menggunakan Eloquent ORM / PDO parameter binding & escaping wildcard `LIKE` (`\`, `%`, `_`). |
| **NFR-003** | Security (Headers & Origin) | API menerapkan `SecurityHeadersMiddleware`; frontend `openProtectedFile()` memvalidasi *same API origin* agar Bearer token tidak pernah bocor ke origin eksternal. |
| **NFR-004** | Security (Privasi Data) | Customer Portal diisolasi ketat per `owner_id`; staf publik ke portal disaring lewat `PublicStaffResource` tanpa membocorkan email/internal metadata. |
| **NFR-005** | Rate Limiting | Rate limiter khusus aktif pada `login`, `register`, `password-change`, `email-verification`, `email-verify-confirm`, `forgot-password`, `reset-password`, `portal-booking`, `portal-chat`, `staff-upload`, `ai-assistant`, dan `ai-insight` (`429 Too Many Requests`). |
| **NFR-006** | Concurrency Integrity | Booking, reservasi ruangan, dan penghapusan relasional dilindungi `DB::transaction` + `lockForUpdate()` untuk mencegah *race condition*. |
| **NFR-007** | Usability | Antarmuka SPA berbahasa Indonesia dengan feedback validasi Zod per field, toast notification, ConfirmDialog, & `QueryErrorState`. |
| **NFR-008** | Compatibility & Build | Frontend responsif berbasis Tailwind CSS v4 (React 19 + Vite 8 code-splitting) tanpa peringatan chunk ukuran besar. |
| **NFR-009** | Data Integrity | Skema MySQL 8 InnoDB menggunakan `ON DELETE RESTRICT` pada relasi transaksi/klinis & snapshot `bookings.price`. |
| **NFR-010** | Maintainability | Pemisahan tegas Controller, FormRequest, API Resource, Domain Service, & frontend modular (`api/`, `pages/`, `components/`, `routes/`). |
| **NFR-011** | Automated QA | Diverifikasi dengan PHPUnit Feature Tests, `php -l` syntax check, Vitest + React Testing Library, `oxlint`, dan Postman Collection. |
| **NFR-012** | Auditability | Catatan EMR & Buku Vaksin Digital otomatis merekam `doctor_id` dari token terautentikasi serta timestamp `created_at`/`updated_at`. |

---

## 3. Pemodelan Proses Bisnis & Fungsi Sistem

### 3.1 Diagram Proses Bisnis (BPMN 2.0)

![Gambar 3.1 Proses Bisnis BPMN PetCare Connect](diagrams/01_bpmn_proses_bisnis.svg)

### 3.2 Diagram Use Case & Daftar Aktor (`UC-01` s.d. `UC-12`)

| ID Use Case | Nama Use Case | Aktor Terlibat | Referensi FR |
|---|---|---|---|
| **UC-01** | Registrasi Customer & Autentikasi Sanctum | Customer, Admin Klinik, Dokter Hewan | FR-001, FR-002, FR-003 |
| **UC-02** | Kelola Profil & Data Hewan Saya (Portal) | Customer | FR-004, FR-005, FR-007, FR-025 |
| **UC-03** | Kelola Data Pemilik & Hewan (Klinik) | Admin Klinik, Dokter Hewan (CRU) | FR-006, FR-007, FR-025 |
| **UC-04** | Kelola Katalog Layanan, Ruangan, & Staf | Admin Klinik (CRUD), Dokter (Read) | FR-008, FR-025 |
| **UC-05** | Buat & Batalkan Booking Janji Temu | Customer, Admin Klinik, Dokter Hewan | FR-009, FR-010, FR-011, FR-013 |
| **UC-06** | Kelola Antrean & Status Booking | Admin Klinik, Dokter Hewan (`done`) | FR-012, FR-025 |
| **UC-07** | Kelola & Lihat Rekam Medis (EMR + Private Files) | Dokter Hewan (Tulis), Admin & Customer (Baca) | FR-015, FR-016, FR-017, FR-026 |
| **UC-08** | **Kelola & Lihat Buku Vaksin Digital** | Dokter Hewan (Tulis), Admin (Baca/Hapus), Customer (Baca) | FR-018, FR-019, FR-020, FR-025 |
| **UC-09** | Lihat Dashboard Analitik & Jadwal Peran | Admin Klinik, Dokter Hewan, Customer (Portal Home) | FR-021 |
| **UC-10** | Kelola Reservasi & Ketersediaan Ruangan | Admin Klinik, Dokter Hewan | FR-014, FR-025 |
| **UC-11** | Chat Konsultasi Realtime (Laravel Reverb) | Customer, Admin Klinik, Dokter Hewan | FR-022, FR-023, FR-024, FR-026 |
| **UC-12** | **Triase Gejala Hybrid AI, Human Oversight, & AI Clinic Insight** | Customer (`/portal/ai-assistant`), Admin & Dokter (`Dashboard`) | FR-027, FR-028, FR-029, FR-030 |

![Gambar 3.2 Use Case Diagram UML PetCare Connect](diagrams/02_use_case_diagram.svg)

### 3.3 Activity Diagram Proses Utama Sistem

![Gambar 3.3 Activity Diagram PetCare Connect](diagrams/03_activity_diagram.svg)

---

## 4. Matriks Ketertelusuran Kebutuhan (Traceability Matrix)

| Masalah / Kebutuhan Stakeholder | ID Kebutuhan (FR) | Use Case | Target Modul Backend & Frontend |
|---|---|---|---|
| Kontrol akses 3 peran & registrasi aman | FR-001 s.d. FR-003 | UC-01 | `AuthController`, `RoleMiddleware`, `LoginPage`, `RegisterPage` |
| Data pemilik & hewan peliharaan tersinkron | FR-004 s.d. FR-007 | UC-02, UC-03 | `OwnerController`, `PetController`, `PortalController`, `PatientsPage`, `PortalPetsPage` |
| Katalog layanan, ruangan, & staf terkontrol | FR-008 | UC-04 | `ServiceController`, `RoomController`, `UserController`, `CatalogPage`, `StaffPage` |
| Penjadwalan booking anti-bentrok & antrean | FR-009 s.d. FR-013 | UC-05, UC-06 | `BookingService`, `BookingController`, `BookingsPage`, `PortalBookingsPage` |
| Manajemen okupansi ruangan tindakan | FR-014 | UC-10 | `ReservationService`, `ReservationController`, `ReservationsPage` |
| Rekam medis digital & lampiran terproteksi | FR-015 s.d. FR-017, FR-026 | UC-07 | `MedicalRecordService`, `MedicalRecordController`, `MedicalRecordsPage`, `PortalMedicalRecordsPage` |
| **Buku Vaksin Digital & jadwal booster** | **FR-018 s.d. FR-020** | **UC-08** | **`VaccinationRecordController`, `PortalController`, `VaccinationsPage`, `PortalVaccinationsPage`** |
| Statistik operasional & grafik kunjungan | FR-021 | UC-09 | `DashboardService`, `DashboardController`, `DashboardPage`, `PortalHomePage` |
| Konsultasi realtime 2 arah & lampiran | FR-022 s.d. FR-024, FR-026 | UC-11 | `ChatService`, `ConversationController`, `routes/channels.php`, `ChatPage`, `PortalChatPage` |
| **Triase Gejala Hybrid AI & Clinic Insight** | **FR-027 s.d. FR-030** | **UC-12** | **`PetCareAiService`, `GeminiAiClient`, `LocalPetCareAiEngine`, `PortalAiController`, `DashboardAiController`, `PortalAiAssistantPage`, `AiClinicInsightCard`** |

---

# BAGIAN II: SPESIFIKASI DESAIN PERANGKAT LUNAK (SDD)

## 5. Perancangan Struktur Objek, Interaksi, & Perilaku

### 5.1 Class Diagram Domain Model Aktual (12 Model Eloquent)

Sistem backend menggunakan 12 model Eloquent di `backend/app/Models/`: `User`, `Owner`, `Pet`, `Service`, `Room`, `Booking`, `Reservation`, `MedicalRecord`, **`VaccinationRecord`**, `Conversation`, `Message`, dan **`AiTriageLog`**, yang dilayani oleh 16 API Controller (`+PortalAiController`, `+DashboardAiController`, `+AccountRecoveryController`) & 9 Domain/AI Service (`BookingService`, `ReservationService`, `MedicalRecordService`, `DashboardService`, `ChatService`, `AccountSecurityService`, `PetCareAiService`, `LocalPetCareAiEngine`, `GeminiAiClient`). Diagram 5.1 di bawah memetakan 11 model inti operasional klinik, sedangkan entitas `AiTriageLog` beserta atribut lengkapnya dirinci pada Bagian 7.1.

![Gambar 5.1 Class Diagram Model PetCare Connect](diagrams/04_class_diagram.svg)

### 5.2 Sequence Diagram Interaksi Utama (`SQ-01` s.d. `SQ-04`)

![Gambar 5.2 Sequence Diagram PetCare Connect](diagrams/05_sequence_diagrams.svg)

### 5.3 State Machine Diagram (`Booking` & `Reservation`)

![Gambar 5.3 State Machine Diagram PetCare Connect](diagrams/06_state_machine_diagram.svg)

---

## 6. Perancangan Arsitektur & Antarmuka

### 6.1 Arsitektur Aplikasi & Deployment Diagram (Docker)

![Gambar 6.1 Arsitektur Aplikasi dan Deployment Docker](diagrams/07_architecture_deployment.svg)

### 6.2 Peta Navigasi, UI Wireframe, & Tangkapan Layar Implementasi Aktual

![Gambar 6.2 Arsitektur Navigasi dan Wireframe UI](diagrams/08_ui_wireframe_navigation.svg)

### 6.3 Tangkapan Layar Aplikasi Produksi Aktual (React 19 + Tailwind CSS v4)

![Gambar 6.3 Dashboard Operasional Staf & Panel AI Clinic Insight](uas_terintegrasi/evidence/02_admin_dashboard_ai_insight.png)

![Gambar 6.4 Customer Portal — PetCare AI Assistant, Pengingat Vaksin, & Kontrol Human Oversight](uas_terintegrasi/evidence/04_portal_ai_triage_result.png)

---

## 7. Perancangan Basis Data (ERD), API, & Keamanan

### 7.1 Entity Relationship Diagram (ERD) — Skema Basis Data MySQL 8 InnoDB

![Gambar 7.1 Entity Relationship Diagram PetCare Connect](diagrams/09_erd_database_schema.svg)

### 7.1.1 Ringkasan Skema Tabel Aktual (`19` File Migrasi Laravel — 13 Tabel Domain & Autentikasi + 7 Tabel Sistem)
1. `users`: `id`, `name`, `email` (UQ), `password`, `role` (`admin|doctor|customer`), `specialization`, `avatar`, `is_active`, timestamps.
2. `personal_access_tokens`: Token autentikasi Laravel Sanctum dengan `expires_at` (24 jam).
3. `owners`: `id`, `user_id` (nullable UQ FK → `users.id`), `name`, `phone`, `email`, `address`, timestamps.
4. `pets`: `id`, `owner_id` (FK `RESTRICT`), `name`, `species` (`dog|cat|other`), `breed`, `gender` (`male|female`), `birth_date`, `weight`, `notes`, timestamps.
5. `services`: `id`, `name`, `category`, `price`, `duration_minutes`, `is_active`, timestamps.
6. `rooms`: `id`, `name`, `type`, `is_active`, timestamps.
7. `bookings`: `id`, `code` (UQ), `pet_id`, `owner_id`, `service_id`, `doctor_id`, `created_by` (semua FK `RESTRICT`), `booking_date`, `start_time`, `end_time`, `price` (snapshot), `status` (`pending|confirmed|in_progress|done|cancelled`), `complaint`, composite index jadwal.
8. `reservations`: `id`, `room_id` (FK `RESTRICT`), `booking_id` (nullable FK), `start_at`, `end_at`, `status` (`reserved|in_use|finished|cancelled`), `notes`.
9. `medical_records`: `id`, `booking_id` (UQ FK), `pet_id`, `doctor_id`, `diagnosis`, `treatment`, `prescription`, `weight_at_visit`, `follow_up_date`, `attachments` (JSON private path).
10. **`vaccination_records`**: `id`, `pet_id` (FK `RESTRICT`), `doctor_id` (FK `RESTRICT`), `medical_record_id` (nullable FK `NULL ON DELETE`), `vaccine_name`, `administered_at`, `next_due_date`, `batch_number`, `notes`, index `(pet_id, administered_at)`, `(doctor_id, administered_at)`, `(next_due_date)`.
11. `conversations`: Inbox konsultasi (`owner_id`, `doctor_id`, `subject`, `status`, `last_message_at`).
12. `messages`: Pesan konsultasi (`conversation_id`, `sender_type`, `sender_id`, `body`, `attachment_path`, `read_at`).
13. **`ai_triage_logs`**: `id`, `owner_id` (FK `CASCADE`), `pet_id` (nullable FK `NULL ON DELETE`), `symptoms`, `duration_days`, `engine` (`gemini|local_fallback`), `model_name`, `fallback_reason`, `urgency_level`, `summary`, `care_tips` (JSON), `recommended_service_id`, `recommended_doctor_id`, `recommendation_reason`, `sources_used` (JSON), `vaccine_alert`, `user_decision` (`pending|accepted_booking|consulted_chat|dismissed`), `decision_note`, `decided_at`, timestamps.
14. **`doctor_schedules`**: `id`, `doctor_id` (FK `users`), `day_of_week` (`1` Senin – `7` Minggu), `start_time`, `end_time`, `slot_interval_minutes` (default `30`), `is_active`, timestamps (mendukung multi-shift per hari, dikelola eksklusif oleh Admin).
15. **`doctor_schedule_overrides`**: `id`, `doctor_id` (FK `users`), `date`, `type` (`off|custom_hours`), `start_time`, `end_time`, `reason`, `status` (`pending|approved|rejected`), `requested_by`, `reviewed_by`, `reviewed_at`, `review_notes`, timestamps (alur pengajuan izin Dokter dan persetujuan Admin dengan validasi anti-bentrok booking aktif). *(Kolom `pets.photo_path` turut ditambahkan pada migrasi `2026_12_30_000001` untuk penyimpanan foto hewan privat.)*
16. **Tabel Infrastruktur Laravel (`7` tabel sistem):** `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, dan `password_reset_tokens` (total `22` tabel MySQL 8 InnoDB dari `21` file migrasi).

### 7.2 Kontrak Endpoint REST API Utama (`/api/v1/*`)
Lihat spesifikasi lengkap seluruh endpoint di [Laporan Dokumentasi CRUD API](LAPORAN_DOKUMENTASI_CRUD_API.md) dan koleksi siap uji di [PetCare_API_CRUD.postman_collection.json](PetCare_API_CRUD.postman_collection.json) (`13` folder).

---

## 8. Matriks Ketertelusuran SRS-to-SDD & Integrasi Mata Kuliah

### 8.1 Traceability Matrix SRS ke SDD

| ID FR (SRS) | Controller / Service (SDD) | Sequence | Tabel DB (SDD) | Layar UI (SPA) |
|---|---|---|---|---|
| FR-001 s.d. FR-003 | `AuthController`, `AccountRecoveryController`, `AccountSecurityService`, `RoleMiddleware`, `EnsureUserIsActive` | SQ-01 | `users`, `owners`, `personal_access_tokens`, `password_reset_tokens` | `/login`, `/register`, `/forgot-password`, `/reset-password`, `/verify-email` |
| FR-004 s.d. FR-007 | `OwnerController`, `PetController`, `PetService`, `PortalController` | SQ-02 | `owners`, `pets` (`photo_path`) | `/patients`, `/portal/pets` |
| FR-008 | `ServiceController`, `RoomController`, `UserController`, `DoctorScheduleController`, `DoctorScheduleService` | — | `services`, `rooms`, `users`, `doctor_schedules`, `doctor_schedule_overrides` | `/catalog`, `/staff`, `/schedules` |
| FR-009 s.d. FR-013 | `BookingController`, `BookingService`, `PortalController` | SQ-02 | `bookings`, `services`, `pets` | `/bookings`, `/portal/bookings` |
| FR-014 | `ReservationController`, `ReservationService` | SQ-02 | `reservations`, `rooms` | `/reservations` |
| FR-015 s.d. FR-017 | `MedicalRecordController`, `MedicalRecordService` | SQ-03 | `medical_records`, `pets`, `bookings` | `/medical-records`, `/portal/medical-records` |
| **FR-018 s.d. FR-020** | **`VaccinationRecordController`, `PortalController`** | **SQ-03** | **`vaccination_records`, `pets`, `users`** | **`/vaccinations`, `/portal/vaccinations`** |
| FR-021 | `DashboardController`, `DashboardService` | — | `bookings`, `reservations`, `pets`, `services` | `/`, `/portal` |
| FR-022 s.d. FR-026 | `ConversationController`, `ChatService`, `PortalController` | SQ-04 | `conversations`, `messages` | `/chat`, `/portal/chat` |
| **FR-027 s.d. FR-030** | **`PortalAiController`, `DashboardAiController`, `PetCareAiService`** | **UC-12** | **`ai_triage_logs`, `services`, `users`, `vaccination_records`** | **`/portal/ai-assistant`, `/` (Dashboard)** |

### 8.2 Pemetaan Eksekusi ke Mata Kuliah Terintegrasi

| Mata Kuliah Terintegrasi | Dosen Pengampu | Artefak Acuan dari SRS/SDD | Hasil Implementasi Terverifikasi |
|---|---|---|---|
| **Analisis & Perancangan Sistem (`IF301`)** | Meidyan Permata Putri, S.Kom., M.Kom. | Bab 1–4 & 7 (Elisitasi, FR/NFR, BPMN, Use Case, Activity, ERD) | Spesifikasi kebutuhan `FR-001..030`, `UC-01..12`, & 9 diagram SVG terintegrasi |
| **Rekayasa Perangkat Lunak (RPL — `IF303`)** | Atin Triwahyuni, S.T., M.Eng. | Bab 5–8 (`IF303-CPMK1` SDLC & `IF303-CPMK2` dokumentasi kebutuhan/desain) | Arsitektur Laravel 13 + React 19 modular, Docker Compose, & dokumen SRS/SDD v3.0 Final |
| **Metode Pengujian** | Atin Triwahyuni, S.T., M.Eng. | Bab 1.4, Bab 4, & Bab 8 + 4 Dokumen Bukti QA (`CPMK-1` & `CPMK-2`) | **Alpha 100% (10/10 skenario + 199 PHPUnit + 66 Vitest PASS)**, evaluasi **5 responden kampus**, & Bug Log `BUG-01..06` |
| **Pemrograman Web Lanjutan (PWL)** | Intra Swadaya Hidayat, S.Kom., M.Kom. | Bab 5, 6, & 7 (REST API, Sanctum RBAC, Reverb, Hybrid AI, Deploy) | Aplikasi full-stack + Hybrid AI (Zero-PII & Human Oversight) live di `https://petcareku.web.id` |
| **Technopreneurship** | Muhammad Fajar Ariwibowo, S.E., M.M. | Bab 1 (Problem Statement, Stakeholder, Scope) & Bab 6 | Model bisnis B2B SaaS klinik + Customer Portal gratis, analitik pendapatan/retensi, & Pitch Deck |

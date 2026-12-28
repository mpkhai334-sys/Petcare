# ALPHA TESTING REPORT — PETCARE DASHBOARD & CUSTOMER PORTAL

**Proyek:** PetCare — Sistem Manajemen Klinik Hewan, Portal Pelanggan, & Hybrid AI Assistant  
**Project UAS Terintegrasi — Institut Teknologi dan Bisnis PalComTech**  
**Mata Kuliah Pengujian:** Metode Pengujian (Dosen Pengampu: **Atin Triwahyuni, S.T., M.Eng.**)  
**Kelompok:** Ambalogi — Lintas Prodi (Informatika, Sistem Informasi, Bisnis Digital) / Kelas `R.2.5`  
**Tanggal Pengujian & Retest:** 28 Desember 2026  
**URL Production:** https://petcareku.web.id  
**Repository GitHub:** https://github.com/mpkhai334-sys/Petcare  

---

## 1. Tujuan & Lingkup Alpha Testing

Alpha Testing dilakukan secara internal oleh **Tim Pengembang (Kelompok Ambalogi)** sebelum aplikasi diujikan kepada calon pengguna akhir (Beta Testing). Fokus pengujian meliputi:
1. **Autentikasi & RBAC 3 Peran** (`admin`, `doctor`, `customer`) beserta keamanan token Sanctum & rate limiting.
2. **CRUD & Integritas Basis Data Relasional** (`owners`, `pets`, `services`, `rooms`, `users`, `vaccinations`) termasuk *delete guard* `409 Conflict`.
3. **Alur Operasional Klinik** (Booking janji temu anti-bentrok, Reservasi ruangan, Rekam Medis / EMR khusus dokter, Buku Vaksin Digital, dan Chat Realtime Reverb).
4. **Dashboard Statistik & Analitik Bisnis** (KPI, grafik Recharts tren kunjungan & distribusi spesies, top layanan).
5. **Fitur Hybrid AI & Guardrail Etika AI** (**AI Clinic Insight** untuk staf dan **PetCare AI Assistant** untuk pelanggan dengan *Human Oversight*, privasi tanpa PII, serta fallback otomatis).

---

## 2. Tabel Skenario Pengujian Alpha (`A01` – `A10`)

| ID | Fitur & Skenario Uji | Langkah Pengujian Ringkas | Expected Result | Actual Result (Awal) | Status Awal | Actual Result (Setelah Retest) | Status Akhir | Bukti |
|---|---|---|---|---|---|---|---|---|
| **A01** | **Login, RBAC Multi-Role, Verifikasi Email, Lupa Sandi, & Proteksi Akun Demo** | Login `admin`, `doctor`, `customer`, uji sandi salah, akses lintas role (`/staff`, `/portal`), verifikasi email HMAC, reset sandi *verified-only* via Resend, & blokir mutasi staf/sandi akun demo. | Role sesuai hak akses; sandi salah `422`; lintas role & mutasi staf/sandi demo `403`; lupa sandi hanya kirim ke email terverifikasi (anti-enumeration) & mencabut token lama. | Sesuai ekspektasi (`200` / `422` / `403`). | **PASS** | Seluruh skenario auth, verifikasi email, lupa sandi Resend, & proteksi demo lulus (`AuthTest` + `AuthEmailRecoveryTest`). | **PASS** | `evidence/01_login_page.png` + `AuthTest` & `AuthEmailRecoveryTest` |
| **A02** | **CRUD Master Data & Guard Relasional** (`owners`, `pets`, `services`, `rooms`) | Tambah, ubah, cari data hewan/layanan, lalu coba hapus pemilik/hewan yang sudah memiliki riwayat booking/EMR. | Simpan & update berhasil ke DB; penghapusan data berelasi ditolak `409 Conflict` agar histori medis aman. | Sesuai ekspektasi (`201`/`200` & guard `409`). | **PASS** | Data tersimpan & integritas FK `RESTRICT` terjaga. | **PASS** | `OwnerTest`, `PetTest`, `ServiceTest`, `RoomTest` |
| **A03** | **Booking Anti-Bentrok Jadwal Dokter** | Buat booking dokter pada jam tersedia, lalu buat booking kedua di dokter & irisan jam yang sama. | Booking pertama berhasil (`BK-YYYYMMDD-NNN`); booking kedua yang bentrok ditolak `422`. | Test otomatis sempat gagal karena tanggal uji statis `2026-12-20` sudah terlewati (`BUG-01`). | **FAIL** | Tanggal uji diperbarui dinamis (`now()->addDays(5)`); deteksi bentrok lulus 17/17 test. | **PASS** | `BookingTest.php` (17 test) |
| **A04** | **Reservasi Ruangan Tindakan & Timeline** | Cek `/reservations/availability`, buat reservasi ruang bedah/dental pada booking aktif, uji slot tumpang tindih. | Slot kosong berhasil dipesan (`reserved`); slot tumpang tindih ditolak `422`; sinkron saat booking selesai. | Sesuai ekspektasi. | **PASS** | Validasi overlap & transisi status berjalan akurat. | **PASS** | `ReservationTest.php` |
| **A05** | **Rekam Medis (EMR) & Buku Vaksin Digital** | Login `doctor` mencatat EMR + lampiran private & entri Buku Vaksin Digital; login `admin` & `customer` memverifikasi akses baca. | Hanya `doctor` yang dapat menulis EMR/vaksin (`admin` POST ditolak `403`); lampiran hanya bisa diunduh aktor berhak. | Sesuai ekspektasi. | **PASS** | RBAC tulis dokter, sync berat badan, & riwayat vaksin akurat. | **PASS** | `evidence/03_staff_vaccinations_crud.png` + `VaccinationRecordTest` |
| **A06** | **Dashboard Statistik & Grafik Analitik** | Buka Dashboard sebagai `admin` dan `doctor`, ganti filter tanggal/dokter serta periode grafik Bulanan/Harian. | Angka KPI, grafik tren kunjungan, distribusi spesies, & layanan terpopuler sesuai query agregasi DB. | Sesuai ekspektasi. | **PASS** | Seluruh KPI & Recharts tampil akurat sesuai scope role. | **PASS** | `evidence/02b_admin_analytics_charts.png` |
| **A07** | **AI Clinic Insight (Dashboard Staf)** | Muat panel **AI Clinic Insight**, klik *Perbarui Insight*, lalu ganti filter dokter. | Menampilkan ringkasan eksekutif, 3 temuan pola data, 3 saran aksi, badge engine; klik refresh menembus cache *sekali* saja. | Setelah klik *Perbarui Insight*, flag `refresh: 1` menempel terus saat ganti filter & dedup vaksin lintas dokter belum global (`BUG-03`, `BUG-05`). | **FAIL** | Diperbaiki dengan `pendingRefreshRef` sekali-pakai & dedup vaksin global; cache & angka overdue akurat. | **PASS** | `evidence/02_admin_dashboard_ai_insight.png` |
| **A08** | **Portal AI Assistant — Triase Gejala, Privasi & Guardrail Klinis** | Login `customer`, pilih hewan **Mochi**, klik contoh keluhan, centang persetujuan privasi/non-diagnosis, jalankan analisis AI (termasuk uji fallback & injeksi dosis obat). | Menghasilkan urgensi, ringkasan, tips aman, rekomendasi layanan/dokter aktif DB, pengingat booster vaksin, tanpa mengirim PII, & menolak output dosis obat berbahaya. | Output Gemini perlu filter server-side anti-dosis obat & pelindung tag `<user_symptoms>` (`BUG-04`). | **FAIL** | Guardrail `assertSafeClinicalOutput`, sanitasi delimiter, & *emergency safety floor* aktif dan lulus uji. | **PASS** | `evidence/04_portal_ai_triage_result.png` + `PetCareAiTest` |
| **A09** | **Human Oversight AI → Pre-fill Booking & Hapus Riwayat** | Klik tombol *Terima & Lanjut Booking* pada hasil AI, verifikasi modal booking terisi otomatis; uji juga *Tolak Saran* & *Hapus Riwayat*. | Keputusan tercatat di DB; modal booking langsung terisi Hewan, Layanan, Dokter, & Keluhan; hapus riwayat menghapus baris DB permanen. | Pada *cold load*, dropdown Layanan & Dokter sempat kosong karena opsi API selesai dimuat setelah form `reset()` (`BUG-02`). | **FAIL** | Sinkronisasi opsi async ditambahkan di `PortalBookingModal`; ke-4 field terisi penuh saat modal terbuka. | **PASS** | `evidence/05_portal_ai_booking_prefill.png` |
| **A10** | **Chat Konsultasi Realtime & Proteksi Thread Closed** | Customer mengirim pesan konsultasi (dan pre-fill dari AI) ke klinik; staf membalas & menutup percakapan (`closed`). | Pesan terkirim & tersiar via WebSocket private channel; saat `closed`, balasan baru diblokir di UI & API (`422`). | Sesuai ekspektasi. | **PASS** | Percakapan 2 arah, lampiran private, & blokir `closed` berjalan normal. | **PASS** | `ChatTest.php` + `CustomerPortalPages.test.jsx` |

---

## 3. Perhitungan Tingkat Keberhasilan Alpha Testing

$$\text{Persentase Keberhasilan} = \frac{\text{Jumlah Skenario PASS}}{\text{Total Skenario}} \times 100\%$$

- **Pengujian Alpha Awal:** $6 \div 10 \times 100\% = \mathbf{60{,}00\%}$ *(6 lulus, 4 ditemukan celah pada `A03`, `A07`, `A08`, `A09`)*
- **Pengujian Alpha Ulang (Retest setelah perbaikan):** $10 \div 10 \times 100\% = \mathbf{100{,}00\%}$ *(10 dari 10 skenario LULUS)*

---

## 4. Ringkasan Verifikasi Automated Test Suite (Pendukung Alpha QA)

Selain 10 skenario uji sistem di atas, seluruh kode telah diverifikasi otomatis tanpa kegagalan:
- **Backend PHPUnit 12 (SQLite `:memory:`):** **`192 / 192` tests passed (`1,213` assertions)**
- **Backend Code Style (`Laravel Pint`):** **`passed`** (`0` style issues)
- **Frontend Static Linter (`oxlint`):** **`0` warnings, `0` errors** (`99` file)
- **Frontend Unit & Component Tests (`Vitest` + Testing Library):** **`54 / 54` tests passed (`17` test suites)**
- **Frontend Production Bundle (`Vite 8`):** **`3,099` modules built cleanly without errors**

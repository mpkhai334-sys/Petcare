# TESTING EVIDENCE (KATALOG BUKTI PENGUJIAN) — PETCARE

**Proyek:** PetCare — Sistem Manajemen Klinik Hewan, Portal Pelanggan, & Hybrid AI Assistant  
**Project UAS Terintegrasi — Institut Teknologi dan Bisnis PalComTech**  
**Mata Kuliah Pengujian:** Metode Pengujian (Dosen Pengampu: **Atin Triwahyuni, S.T., M.Eng.**)  
**Kelompok:** Ambalogi — Kelas `R.2.5`  

Dokumen ini mengindeks seluruh bukti visual (*screenshots*) dan log verifikasi otomatis dari pelaksanaan **Alpha Testing** serta menyediakan ruang terstruktur untuk bukti foto/video **Beta Testing**.

---

## 1. Bukti Tangkapan Layar Aplikasi Aktual (Alpha Testing Live Run — 23 Des 2026)

Seluruh tangkapan layar di bawah diambil langsung dari aplikasi web **PetCare** yang sedang berjalan (`React 19 + Laravel 13 API`), bukan gambar mockup ilustratif:

### Bukti 1 — Halaman Login & Autentikasi Multi-Role (`A01`)
- **File:** [`evidence/01_login_page.png`](evidence/01_login_page.png)
- **Verifikasi:** Form autentikasi Sanctum dengan validasi Zod, proteksi brute-force `throttle:login`, serta akses pendaftaran mandiri Customer Portal (`/register`).

![Halaman Login PetCare](evidence/01_login_page.png)

---

### Bukti 2 — Dashboard Admin & Panel **AI Clinic Insight** (`A06`, `A07`)
- **File:** [`evidence/02_admin_dashboard_ai_insight.png`](evidence/02_admin_dashboard_ai_insight.png)
- **Verifikasi:** Menampilkan 4 KPI utama klinik, filter tanggal & dokter, serta kartu **AI Clinic Insight** lengkap dengan badge engine (`Local Rule Engine` / `Gemini AI`), indikator *Booster Terlambat* & *Booster 7 Hari*, *Temuan Pola Data*, *Rekomendasi Aksi* berprioritas, dan pernyataan *Transparansi & Human Oversight*.

![Dashboard Admin & AI Clinic Insight](evidence/02_admin_dashboard_ai_insight.png)

---

### Bukti 3 — Grafik Analitik Bisnis Digital (Recharts) & Jadwal Harian (`A06`)
- **File:** [`evidence/02b_admin_analytics_charts.png`](evidence/02b_admin_analytics_charts.png)
- **Verifikasi:** Grafik *Tren Kunjungan Pasien* (Bulanan/Harian), *Distribusi Spesies* (`Anjing`, `Kucing`, `Lainnya`), peringkat *Layanan Terpopuler*, serta agenda *Jadwal Dokter & Ruangan*.

![Grafik Analitik & Jadwal Harian](evidence/02b_admin_analytics_charts.png)

---

### Bukti 4 — CRUD Operasional & Buku Vaksin Digital (`A02`, `A05`)
- **File:** [`evidence/03_staff_vaccinations_crud.png`](evidence/03_staff_vaccinations_crud.png)
- **Verifikasi:** Tabel **Buku Vaksin Digital** terpaginasi dengan nomor batch, tanggal pemberian, jadwal booster berikutnya, dokter pencatat, serta kontrol akses berbasis peran (RBAC).

![Buku Vaksin Digital](evidence/03_staff_vaccinations_crud.png)

---

### Bukti 5 — Customer Portal: **Hasil Analisis & Rekomendasi Asisten AI** (`A08`)
- **File:** [`evidence/04_portal_ai_triage_result.png`](evidence/04_portal_ai_triage_result.png)
- **Verifikasi:** Hasil triase keluhan kucing **Mochi** menampilkan badge urgensi (`Prioritas Sedang`), badge transparansi mesin (`Local Rule Engine`), peringatan booster vaksin jatuh tempo (`Rabies Booster`), rekomendasi layanan aktif (`Diagnostics & Lab Test`) & dokter aktif (`Dr. Sari Dewi`), langkah perawatan awal aman, sumber konteks data, disclaimer medis non-diagnosis, serta 3 tombol keputusan **Human Oversight**.

![Hasil Analisis Asisten AI di Customer Portal](evidence/04_portal_ai_triage_result.png)

---

### Bukti 6 — Human Oversight: Pre-fill Otomatis Form Booking dari Rekomendasi AI (`A09`)
- **File:** [`evidence/05_portal_ai_booking_prefill.png`](evidence/05_portal_ai_booking_prefill.png)
- **Verifikasi:** Setelah pelanggan menekan **"Terima & Lanjut Booking"**, keputusan tercatat ke database (`accepted_booking`) dan modal **Buat Janji Temu Dokter** terbuka dengan field *Pilih Hewan* (`Mochi`), *Layanan Klinik* (`Diagnostics & Lab Test`), *Dokter Hewan* (`Dr. Sari Dewi`), dan *Keluhan* terisi otomatis—namun tetap menunggu konfirmasi akhir pengguna.

![Pre-fill Form Booking dari Rekomendasi AI](evidence/05_portal_ai_booking_prefill.png)

---

## 2. Bukti Eksekusi Automated Testing & Code Quality (30 Des 2026)

| Suite / Alat Verifikasi | Perintah Eksekusi | Hasil Aktual | Status |
|---|---|---|---|
| **Backend Feature & Unit Tests** | `php artisan test --compact` | **`199` passed (`1,306` assertions), `0` failed** | **PASS** |
| **Backend Code Style** | `vendor/bin/pint --test` | **`passed`** (`0` style violations) | **PASS** |
| **Frontend Static Linter** | `npm run lint` (`oxlint`) | **`0` warnings, `0` errors** (`112` files) | **PASS** |
| **Frontend Component & Unit Tests** | `npm test` (`vitest run`) | **`21` suites passed, `66` tests passed, `0` failed** | **PASS** |
| **Frontend Production Build** | `npm run build` (`vite build`) | **`3,108` modules built cleanly** (`0` errors) | **PASS** |

---

## 3. Referensi Bukti Evaluasi Pengguna (Beta Testing & Mini Research)

- **Rekap Evaluasi 5 Responden Kampus (`Asher`, `Arsi`, `Mirza`, `Tegar`, `Rusdi`):** Terdokumentasi pada [`02_BETA_TESTING_REPORT_DAN_LEMBAR_UJI.md`](02_BETA_TESTING_REPORT_DAN_LEMBAR_UJI.md), [`04_BUG_AND_IMPROVEMENT_LOG.md`](04_BUG_AND_IMPROVEMENT_LOG.md), dan dokumen sumber `Masukan_Responden_PetCare-v2.docx`.
- **Instrumen Mini Research & Tindak Lanjut:** Terdokumentasi pada [`06_INSTRUMEN_MINI_RESEARCH.md`](06_INSTRUMEN_MINI_RESEARCH.md) dan SRS/SDD Bab 1.4.
- **Tautan Demo Produksi & Akun Uji:** `https://petcareku.web.id` (akun demo Admin, Dokter, dan Customer tercantum pada Pitch Deck Slide 11 dengan pembatasan keamanan ubah/hapus staf).

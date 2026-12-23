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

## 2. Bukti Eksekusi Automated Testing & Code Quality (23 Des 2026)

| Suite / Alat Verifikasi | Perintah Eksekusi | Hasil Aktual | Status |
|---|---|---|---|
| **Backend Feature & Unit Tests** | `php artisan test --compact` | **`182` passed (`1,143` assertions), `0` failed** (`8.83s`) | **PASS** |
| **Backend Code Style** | `vendor/bin/pint --test` | **`passed`** (`0` style violations) | **PASS** |
| **Frontend Static Linter** | `npm run lint` (`oxlint`) | **`0` warnings, `0` errors** (`93` files, `97ms`) | **PASS** |
| **Frontend Component & Unit Tests** | `npm test` (`vitest run`) | **`15` suites passed, `48` tests passed, `0` failed** | **PASS** |
| **Frontend Production Build** | `npm run build` (`vite build`) | **`3,095` modules built cleanly** (`1.08s`, `0` warnings) | **PASS** |

---

## 3. Bukti Dokumentasi Beta Testing *(Tambahkan Setelah Uji 5 Pengguna)*

Simpan foto/screenshot/video sesi pengujian 5 calon pengguna di folder `evidence/` dengan penamaan berikut:
- `evidence/beta_u01.jpg` — Dokumentasi uji tugas pengguna 1
- `evidence/beta_u02.jpg` — Dokumentasi uji tugas pengguna 2
- `evidence/beta_u03.jpg` — Dokumentasi uji tugas pengguna 3
- `evidence/beta_u04.jpg` — Dokumentasi uji tugas pengguna 4
- `evidence/beta_u05.jpg` — Dokumentasi uji tugas pengguna 5
- `evidence/mini_research_summary.png` — Tangkapan layar rekap Google Form / wawancara mini research

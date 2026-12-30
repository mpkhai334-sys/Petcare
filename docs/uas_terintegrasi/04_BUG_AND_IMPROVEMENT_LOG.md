# BUG & IMPROVEMENT LOG — PETCARE DASHBOARD & CUSTOMER PORTAL

**Proyek:** PetCare — Sistem Manajemen Klinik Hewan, Portal Pelanggan, & Hybrid AI Assistant  
**Project UAS Terintegrasi — Institut Teknologi dan Bisnis PalComTech**  
**Mata Kuliah Pengujian:** Metode Pengujian (Dosen Pengampu: **Atin Triwahyuni, S.T., M.Eng.**)  
**Kelompok:** Ambalogi — Kelas `R.2.5`  

Dokumen ini mencatat temuan bug/celah aktual selama siklus **Alpha Testing & Code Review**, akar masalah teknis, perbaikan kode yang diterapkan, serta hasil pengujian ulang (*Retest*).

---

## 1. Daftar Temuan & Perbaikan Alpha Testing

| ID Bug | Tahap & Skenario | Deskripsi Temuan Aktual | Severity | Akar Masalah (Root Cause) | Perbaikan yang Dilakukan (Commit) | Hasil Retest |
|---|---|---|---|---|---|---|
| **BUG-01** | Alpha (`A03` — Booking Anti-Bentrok) | 7 skenario pada `BookingTest` gagal dengan pesan *"Tanggal janji temu tidak boleh di masa lalu"* saat dijalankan setelah 20 Desember 2026. | Medium | Tanggal pengujian masih hardcoded ke `'2026-12-20'` sementara aturan bisnis menolak booking di masa lalu. | Mengganti tanggal uji menjadi tanggal dinamis masa depan `now()->addDays(5)->toDateString()` pada `BookingTest.php` (`c385f8f`). | **PASS** (17/17 test `BookingTest` lulus) |
| **BUG-02** | Alpha (`A09` — Pre-fill Booking dari Asisten AI) | Saat pengguna pertama kali mengklik *"Terima & Lanjut Booking"* dari halaman Asisten AI (*cold load*), dropdown **Layanan Klinik** dan **Dokter Hewan** di modal booking tampak kosong (`-- Pilih --`). | High | `PortalBookingModal` memanggil `reset()` sebelum request async `listServices()` & `listDoctors()` selesai, sehingga elemen `<select>` mereset nilai ke string kosong `""`. | Menambahkan sinkronisasi `setValue` berbasis `appliedPrefillRef` ketika opsi `services` dan `doctors` selesai dimuat + regression test async di `CustomerPortalPages.test.jsx` (`da249c8`). | **PASS** (Live UI `evidence/05_portal_ai_booking_prefill.png` & Vitest lulus) |
| **BUG-03** | Alpha (`A07` — AI Clinic Insight Cache) | Setelah staf menekan tombol *"Perbarui Insight"* satu kali, setiap pergantian filter dokter/tanggal berikutnya terus mengirim parameter `refresh=1` sehingga melewati cache 10 menit dan berisiko menghabiskan kuota API AI. | High | Nilai `shouldRefresh` diturunkan dari `manualRefreshCount > 0`, sehingga tetap bernilai `true` selamanya setelah klik pertama. | Mengubah mekanisme refresh menjadi *consume-once flag* (`pendingRefreshRef`) yang langsung direset ke `false` begitu request refresh terkirim (`da249c8`). | **PASS** (`DashboardPage.test.jsx` memastikan filter berikutnya tanpa `refresh=1`) |
| **BUG-04** | Alpha (`A08` — Keamanan Klinis & Prompt Injection AI) | Input keluhan yang menyisipkan tag penutup `</user_symptoms>` berpotensi keluar dari batas data prompt; selain itu belum ada filter server-side jika LLM mencoba meresepkan dosis obat manusia (mis. `500mg ibuprofen`) atau menurunkan level `emergency`. | Critical | Pembatas prompt hanya mengandalkan instruksi sistem tanpa sanitasi karakter tag `<`/`>` dan tanpa validasi keamanan klinis pada teks output LLM. | Menambahkan sanitasi tag pada input gejala, filter `assertSafeClinicalOutput()` yang menolak pola dosis (`mg/ml/tablet`) & obat terlarang ke fallback aman (`unsafe_output`), serta *emergency safety floor* di `PetCareAiService.php` (`da249c8`). | **PASS** (`PetCareAiTest` lulus 17/17 skenario) |
| **BUG-05** | Alpha (`A07` — Akurasi Booster Vaksin Dokter) | Pada tampilan Dashboard khusus Dokter A, booster vaksin pasien yang sudah diperbarui oleh Dokter B masih terhitung *overdue* (terlambat). | Medium | Filter `where('doctor_id', $scopedDoctorId)` dijalankan *sebelum* deduplikasi dosis terbaru per `(pet_id, vaccine_name)`, sehingga dosis baru dari dokter lain tidak terbaca. | Mengambil daftar `pet_id` pasien dokter terlebih dahulu, lalu mendeduplikasi dosis vaksin paling mutakhir lintas seluruh dokter sebelum menghitung status jatuh tempo (`da249c8`). | **PASS** (`test_doctor_scoped_vaccine_dedup...` lulus) |
| **BUG-06** | Alpha (`A07` — Validasi Query Insight) | Query `?doctor_id=` pada `/dashboard/ai-insight` menerima ID user non-dokter (`customer`/`admin`) dan menolak `?refresh=true` berformat teks dengan `422`. | Low | `DashboardAiInsightRequest` hanya memakai `exists:users,id` tanpa filter `role = doctor` dan belum menormalisasi string boolean di `prepareForValidation()`. | Menyelaraskan aturan `Rule::exists('users', 'id')->where('role', 'doctor')`, batas tanggal `2000..2037`, serta normalisasi string `'true'`/`'false'` (`da249c8`). | **PASS** (`PetCareAiTest` lulus) |

---

## 2. Riwayat Hardening Sebelumnya (Pra-Fase AI)

Sebagai bagian dari pengujian berkelanjutan di repositori PetCare, tim juga telah menyelesaikan perbaikan penting berikut:
- **Anti-PII Leak Staf ke Portal (`ee946ea` / `a265a0b`):** Pemisahan `PublicStaffResource` agar email staf/dokter tidak terekspos ke endpoint portal pelanggan.
- **Anti-Eavesdropping Chat Realtime (`a265a0b`):** Isolasi 5 private broadcast channel di `routes/channels.php` sehingga dokter lama tidak lagi menerima event chat setelah percakapan dipindahkan oleh Admin.
- **Aksesibilitas & Focus Trap Modal (`2505abd` / `3d8f0e1`):** Perbaikan *z-index* notifikasi toast, *focus trap* keyboard pada dialog modal, serta pembungkusan pesan galat panjang pada halaman autentikasi.

- **Proteksi Akun Demo Staf & Kata Sandi (`038f608`):** Akun demo publik (`demo_admin@demo.id`, `demo_dokter@demo.id`, `demo_customer@demo.id`) dikunci di level server (`403 Forbidden`) dan UI (`StaffPage` mode baca) sehingga tidak dapat menambah, mengubah, menonaktifkan, atau menghapus akun admin/staf lain maupun mengubah kata sandi demo bersama.
- **Verifikasi Email & Pemulihan Kata Sandi Verified-Only via Resend (`b790711`):** Implementasi tautan verifikasi email bertanda tangan HMAC-SHA256 (kedaluwarsa 60 menit) serta fitur *Lupa Kata Sandi* yang hanya mengirim tautan reset sekali-pakai ke alamat email terverifikasi dan non-demo melalui Resend HTTPS API (`noreply@petcareku.web.id`), lengkap dengan anti *email enumeration*, rate limiting, dan pencabutan seluruh token Sanctum lama setelah reset.
- **Upload Foto Hewan Terproteksi (`c5d67bf` — Revisi Dosen 01):** Penambahan fitur upload, pratinjau, ganti, dan hapus foto hewan opsional (JPG/PNG/WebP maks. 2 MB) pada Staff (`PatientsPage`) dan Customer Portal (`PortalPetsPage`) dengan penyimpanan privat (`local` disk `pets/photos/`), endpoint terautentikasi (`/pets/{pet}/photo` & `/portal/pets/{pet}/photo`), isolasi kepemilikan `owner_id`, serta pembersihan file otomatis pasca commit/delete.
- **Jadwal Spesifik Dokter, Approval Izin, & Slot Picker Booking (`cf6dc83` — Revisi Dosen 02):** Penambahan tabel `doctor_schedules` (multi-shift mingguan khusus Admin) dan `doctor_schedule_overrides` (cuti/jam khusus dengan alur pengajuan izin oleh Dokter & persetujuan Admin plus proteksi `409 Conflict` bila masih ada booking aktif), endpoint `available-slots`, komponen `DoctorSlotPicker` di Staff & Portal, serta validasi ketat di `BookingService` dan kesadaran praktik harian di `PetCareAiService`.

---

## 3. Log Temuan & Perbaikan Evaluasi Beta Testing (5 Responden Kampus)

| ID | Sumber Responden | Kendala Usability / Masukan yang Ditemukan | Perbaikan yang Dilakukan | Status |
|---|---|---|---|---|
| **BETA-01** | `U03` (Mirza) | Data contoh seeder masih menggunakan teks berbahasa Latin (*Faker*) sehingga kurang realistis saat uji alur booking & rekam medis. | Mengganti seluruh seeder menjadi kasus klinis hewan berbahasa Indonesia nyata (`0ad653a`). | **SELESAI (PASS)** |
| **BETA-02** | `U04` (Tegar) | Jadwal pemakaian ruang tindakan & jam praktik dokter sulit dilihat celah kosongnya secara sekilas. | Menambahkan timeline ketersediaan harian ruangan (`/reservations/availability`), panel jadwal harian di Dashboard, serta **Jadwal Spesifik Dokter + Slot Picker otomatis** pada form booking (`cf6dc83`). | **SELESAI (PASS)** |
| **BETA-03** | `U05` (Rusdi) | Kerapian tabel di layar ponsel dan kebutuhan layanan non-medis seperti *grooming* di katalog klinik. | Menerapkan navigasi mobile responsif + wrapper `overflow-x-auto` pada tabel serta dukungan CRUD kategori *Grooming* oleh Admin. | **SELESAI SEBAGIAN** |
| **BETA-04** | `U02` (Arsi) | Tema putih-toska terang berisiko melelahkan mata bila dipakai staf jaga berjam-jam. | Menghaluskan kontras permukaan (`slate-50`); toggle *Dark Mode* penuh dicatat pada backlog rilis v1.1. | **SELESAI SEBAGIAN / ROADMAP** |
| **BETA-05** | `U01` (Asher) | Mengusulkan notifikasi cepat ke WhatsApp saat dokter/admin membalas chat konsultasi. | Dicatat sebagai integrasi webhook WhatsApp pada Roadmap Pasca-UAS (di luar scope arsitektur UAS saat ini). | **ROADMAP** |

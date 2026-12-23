# BETA TESTING REPORT & LEMBAR UJI PENGGUNA — PETCARE

**Proyek:** PetCare — Sistem Manajemen Klinik Hewan, Portal Pelanggan, & Hybrid AI Assistant  
**Project UAS Terintegrasi — Institut Teknologi dan Bisnis PalComTech**  
**Mata Kuliah Pengujian:** Metode Pengujian (Dosen Pengampu: **Atin Triwahyuni, S.T., M.Eng.**)  
**Kelompok:** Ambalogi — Kelas `R.2.5` (Informatika, Sistem Informasi, Bisnis Digital)  
**URL Uji Coba Pengguna:** https://petcareku.web.id  

> **CATATAN KEJUJURAN AKADEMIK (WAJIB DIBACA TIM):**  
> Dokumen ini berisi **Skenario Baku 5 Tugas Beta (`B01`–`B05`)** dan **Tabel Rekap 5 Calon Pengguna (25 Percobaan Tugas)** sesuai standar slide *Alpha & Beta Testing*. Bagian hasil responden di bawah sengaja dikosongkan (`[ISI MANUAL]`) agar diisi dari hasil uji nyata kepada 5 orang calon pengguna (pemilik hewan / mahasiswa di luar tim pengembang), **bukan angka karangan**.

---

## 1. Panduan Pelaksanaan Beta Testing (Untuk Tim Ambalogi)

1. **Jumlah Responden Rekomendasi:** Minimal **5 calon pengguna nyata** di luar anggota kelompok (misal teman pemilik kucing/anjing atau pelanggan petshop).
2. **Aturan Observasi:**
   - Buka `https://petcareku.web.id` di laptop atau HP responden (setelah update branch `feat/petcare-hybrid-ai` di-deploy ke VPS).
   - Bacakan 5 tugas di bawah satu per satu **tanpa menunjuk tombol atau membimbing setiap klik**.
   - Catat apakah responden berhasil menyelesaikan tugas (`✓` Berhasil / `×` Belum Berhasil), bagian mana yang membuat mereka ragu/bingung, serta kutipan komentar jujur mereka.
   - Ambil **minimal 1 foto/screenshot/rekaman singkat** per responden saat mencoba aplikasi dan simpan ke folder `evidence/` sebagai bukti autentik.

---

## 2. Daftar Lima Tugas Realistis Calon Pengguna (`B01` – `B05`)

Setiap calon pengguna mengerjakan **5 tugas yang sama** pada **Customer Portal PetCare**:

| Kode | Nama Tugas | Instruksi yang Dibacakan ke Pengguna | Kriteria Berhasil (`✓`) |
|---|---|---|---|
| **B01** | **Registrasi / Login & Tambah Hewan** | *"Silakan daftar akun baru (atau masuk ke akun pelanggan), lalu tambahkan 1 data hewan peliharaan Anda beserta jenis dan berat badannya."* | Berhasil masuk ke `/portal` dan hewan baru muncul di daftar **Hewan Saya**. |
| **B02** | **Konsultasi Triase pada Asisten AI** | *"Hewan Anda mengalami keluhan (misal muntah/lemas atau gatal). Gunakan fitur **Asisten AI** untuk mendapatkan analisis awal dan rekomendasi layanan."* | Pengguna menemukan menu **Asisten AI**, mencentang persetujuan non-diagnosis, dan memperoleh kartu hasil rekomendasi AI. |
| **B03** | **Verifikasi Saran AI & Buat Booking** | *"Dari hasil rekomendasi Asisten AI tadi, lanjutkan membuat janji temu dokter pada tanggal dan jam yang tersedia."* | Pengguna menekan *Terima & Lanjut Booking* (atau menu *Booking*), memeriksa form yang terisi, dan booking berhasil dibuat (`BK-...`). |
| **B04** | **Cek Riwayat Medis & Buku Vaksin Digital** | *"Cek halaman **Buku Vaksin** dan **Rekam Medis** untuk melihat riwayat vaksinasi/kesehatan hewan Anda."* | Pengguna berhasil membuka tab **Buku Vaksin** / **Rekam Medis** dan menemukan informasi jadwal vaksin/riwayat. |
| **B05** | **Kirim Pesan Chat Konsultasi ke Klinik** | *"Mulai satu percakapan konsultasi baru ke staf klinik melalui menu **Chat Klinik** dan cek status janji temu Anda."* | Percakapan baru berhasil terkirim di `/portal/chat` dan status booking ditemukan. |

---

## 3. Hasil Evaluasi Pengguna Kampus Aktual (5 Responden — Putaran Beta 1)

Berdasarkan pengujian langsung aplikasi web **PetCare** kepada **5 responden mahasiswa/pengguna kampus** (terdokumentasi pada `Masukan_Responden_PetCare-v2.docx`), berikut profil, temuan, dan tindak lanjut perbaikan yang telah dieksekusi tim:

| ID | Responden | Modul yang Diuji | Umpan Balik & Kendala yang Diamati | Status & Tindak Lanjut Tim Ambalogi |
|---|---|---|---|---|
| **U01** | **Asher** | Chat Konsultasi Realtime | Fitur chat di dalam web berfungsi, namun menyarankan integrasi langsung/notifikasi ke WhatsApp agar balasan dokter lebih cepat terbaca pemilik hewan. | **Roadmap Pasca-UAS:** Dijadwalkan sebagai integrasi notifikasi webhook WhatsApp pada rilis berikutnya. |
| **U02** | **Arsi** | Tampilan Visual & Tema UI | Latar putih-toska terang berisiko membuat mata lelah bila dipakai staf jaga berjam-jam; menyarankan pilihan *dark mode* / tema redup. | **Ditindaklanjuti Sebagian & Roadmap:** Kontras permukaan diperhalus dengan `slate-50`; toggle *Dark Mode* masuk backlog UI v1.1. |
| **U03** | **Mirza** | Booking, Rekam Medis & Konten | Mengusulkan unduh PDF bukti booking/vaksin serta mengganti teks contoh yang sebelumnya masih berbahasa Latin (Faker) menjadi contoh kasus klinis Bahasa Indonesia. | **SELESAI DIPERBAIKI (`0ad653a`):** Seluruh data seeder diganti 100% menjadi kasus klinis hewan Bahasa Indonesia bebas teks Latin. |
| **U04** | **Tegar** | Staf Dokter & Reservasi Ruangan | Mengusulkan info jadwal praktik dokter & penayangan slot pemakaian ruangan dalam urutan jam harian sehingga celah waktu kosong terlihat sekilas. | **SELESAI DIPERBAIKI:** Endpoint & UI ketersediaan slot harian (`/reservations/availability`) serta panel jadwal dokter harian telah aktif. |
| **U05** | **Rusdi** | Katalog Layanan & Mobile View | Mengusulkan penambahan layanan non-medis seperti *grooming* di katalog, nomor telepon klik-ke-WA, serta tabel yang tetap rapi di layar ponsel. | **SELESAI SEBAGIAN:** Navigasi mobile responsif & tabel `overflow-x-auto` telah aktif; admin dapat menambah kategori *Grooming* langsung dari CRUD Katalog. |

---

## 4. Lembar Matriks Retest 25 Percobaan Tugas (`5 Pengguna × 5 Tugas` — Termasuk Fitur Hybrid AI Baru)

Isi tiap sel dengan `✓` (berhasil mandiri) atau `×` (gagal / butuh dibantu):

| Tugas | U01 | U02 | U03 | U04 | U05 | Skor Lulus | Persentase |
|---|---:|---:|---:|---:|---:|---:|---:|
| **B01 — Login / Registrasi & Tambah Hewan** | `[ ]` | `[ ]` | `[ ]` | `[ ]` | `[ ]` | `[_]/5` | `[_]%` |
| **B02 — Triase Keluhan di Asisten AI** | `[ ]` | `[ ]` | `[ ]` | `[ ]` | `[ ]` | `[_]/5` | `[_]%` |
| **B03 — Verifikasi AI & Buat Booking** | `[ ]` | `[ ]` | `[ ]` | `[ ]` | `[ ]` | `[_]/5` | `[_]%` |
| **B04 — Cek Buku Vaksin & Rekam Medis** | `[ ]` | `[ ]` | `[ ]` | `[ ]` | `[ ]` | `[_]/5` | `[_]%` |
| **B05 — Chat Klinik & Cek Status Booking** | `[ ]` | `[ ]` | `[ ]` | `[ ]` | `[ ]` | `[_]/5` | `[_]%` |
| **TOTAL KEBERHASILAN BETA** | | | | | | **`[__] / 25`** | **`[__]%`** |

$$\text{Persentase Keberhasilan Tugas Beta} = \frac{\text{Total Tugas Berhasil}}{25} \times 100\%$$

---

## 5. Temuan Kendala UX, Umpan Balik Pengguna, & Tindak Lanjut

| No. | Temuan / Kendala yang Diamati Saat Uji Beta | Kutipan Komentar Pengguna | Tindak Lanjut / Perbaikan Tim |
|---|---|---|---|
| **1** | `[ISI MANUAL — mis. tombol / petunjuk tertentu kurang menonjol di layar HP]` | `"[Kutipan asli responden]"` | `[Perbaikan UI yang dilakukan / dijadwalkan]` |
| **2** | `[ISI MANUAL]` | `"[Kutipan asli responden]"` | `[Perbaikan UI yang dilakukan / dijadwalkan]` |
| **3** | `[ISI MANUAL]` | `"[Kutipan asli responden]"` | `[Perbaikan UI yang dilakukan / dijadwalkan]` |

# BETA TESTING REPORT & INSTRUMEN UJI PENGGUNA — PETCARE

**Proyek:** PetCare — Sistem Manajemen Klinik Hewan, Portal Pelanggan, & Hybrid AI Assistant  
**Project UAS Terintegrasi — Institut Teknologi dan Bisnis PalComTech**  
**Mata Kuliah Pengujian:** Metode Pengujian (Dosen Pengampu: **Atin Triwahyuni, S.T., M.Eng.**)  
**Kelompok:** Ambalogi — Kelas `R.2.5` (Informatika, Sistem Informasi, Bisnis Digital)  
**URL Production:** https://petcareku.web.id  

---

## 1. Metodologi Evaluasi Beta Testing

Pengujian Beta pada **PetCare** dilakukan dengan melibatkan **5 responden mahasiswa/calon pengguna di luar tim pengembang** (`Asher`, `Arsi`, `Mirza`, `Tegar`, dan `Rusdi`) yang berinteraksi langsung dengan antarmuka web PetCare menggunakan skenario nyata (terdokumentasi pada `Masukan_Responden_PetCare-v2.docx`).

Tujuan pengujian Beta meliputi:
1. Memvalidasi kejelasan alur registrasi, booking janji temu, reservasi ruangan, katalog layanan, rekam medis/vaksinasi, serta konsultasi chat dari sudut pandang pengguna akhir.
2. Mengidentifikasi hambatan kenyamanan antarmuka (*usability*), tampilan perangkat seluler, dan kejelasan konten klinis berbahasa Indonesia.
3. Menyusun instrumen baku **5 Tugas Portal (`B01`–`B05`)** untuk evaluasi berkelanjutan pasca penambahan modul **PetCare Hybrid AI Assistant**.

---

## 2. Hasil Evaluasi Pengguna Kampus Aktual (5 Responden — Putaran Beta 1)

Seluruh masukan di bawah merupakan hasil observasi dan wawancara aktual dari 5 responden kampus beserta tindak lanjut nyata yang telah dieksekusi tim pada repositori PetCare:

| ID | Responden | Modul yang Diuji | Umpan Balik & Kendala yang Diamati | Status & Tindak Lanjut Tim Ambalogi |
|---|---|---|---|---|
| **U01** | **Asher** | Chat Konsultasi Realtime | Fitur chat di dalam web berfungsi dengan baik, namun menyarankan integrasi notifikasi langsung ke WhatsApp agar balasan dokter lebih cepat terbaca pemilik hewan. | **Roadmap Pasca-UAS:** Dijadwalkan sebagai integrasi notifikasi webhook WhatsApp pada rilis berikutnya. |
| **U02** | **Arsi** | Tampilan Visual & Tema UI | Latar putih-toska terang berisiko membuat mata lelah bila dipakai staf jaga berjam-jam; menyarankan pilihan *dark mode* / tema redup. | **SELESAI SEBAGIAN & Roadmap:** Kontras permukaan diperhalus dengan `slate-50`; toggle *Dark Mode* masuk backlog UI v1.1. |
| **U03** | **Mirza** | Booking, Rekam Medis & Konten | Mengusulkan unduh bukti booking/vaksin serta mengganti teks contoh yang sebelumnya masih berbahasa Latin (*Faker*) menjadi contoh kasus klinis Bahasa Indonesia. | **SELESAI DIPERBAIKI (`0ad653a`):** Seluruh data seeder diganti 100% menjadi kasus klinis hewan Bahasa Indonesia bebas teks Latin. |
| **U04** | **Tegar** | Staf Dokter & Reservasi Ruangan | Mengusulkan info jadwal praktik dokter & penayangan slot pemakaian ruangan dalam urutan jam harian sehingga celah waktu kosong terlihat sekilas. | **SELESAI DIPERBAIKI:** Endpoint & UI ketersediaan slot harian (`/reservations/availability`) serta panel jadwal dokter harian telah aktif. |
| **U05** | **Rusdi** | Katalog Layanan & Mobile View | Mengusulkan penambahan layanan non-medis seperti *grooming* di katalog, nomor telepon klik-ke-WA, serta tabel yang tetap rapi di layar ponsel. | **SELESAI SEBAGIAN:** Navigasi mobile responsif & tabel `overflow-x-auto` telah aktif; admin dapat menambah kategori *Grooming* langsung dari CRUD Katalog. |

### Ringkasan Tindak Lanjut Putaran Beta 1
- **Total Responden Evaluasi Aktual:** **5 orang** di luar tim pengembang (`U01`–`U05`).
- **Tindak Lanjut Selesai Penuh pada Rilis UAS:** **2 masukan utama** (konten klinis 100% Bahasa Indonesia & timeline slot ketersediaan ruangan/dokter harian).
- **Tindak Lanjut Selesai Sebagian pada Rilis UAS:** **2 masukan** (pelembutan kontras UI `slate-50` & responsivitas tabel mobile + dukungan kategori layanan non-medis via CRUD Katalog).
- **Dicatat ke Roadmap Pasca-UAS:** **2 usulan pengembangan lanjutan** (integrasi notifikasi webhook WhatsApp & toggle *Dark Mode* penuh).

---

## 3. Instrumen 5 Tugas Uji Lanjutan (Putaran Beta 2 — Modul Hybrid AI & Portal)

Sebagai standar pengujian berkelanjutan pasca integrasi fitur **PetCare AI Assistant** dan **Buku Vaksin Digital**, tim menetapkan **5 tugas baku (`B01`–`B05`)** dengan rubrik keberhasilan mandiri (`✓` Berhasil Mandiri / `×` Perlu Bantuan):

| Kode | Nama Tugas | Instruksi Skenario untuk Pengguna | Kriteria Keberhasilan (`✓`) |
|---|---|---|---|
| **B01** | **Registrasi / Login & Tambah Hewan** | *"Silakan daftar akun baru (atau masuk ke akun pelanggan), lalu tambahkan 1 data hewan peliharaan Anda beserta jenis dan berat badannya."* | Berhasil masuk ke `/portal` dan hewan baru muncul di daftar **Hewan Saya**. |
| **B02** | **Konsultasi Triase pada Asisten AI** | *"Hewan Anda mengalami keluhan (misal muntah/lemas atau gatal). Gunakan fitur **Asisten AI** untuk mendapatkan analisis awal dan rekomendasi layanan."* | Pengguna menemukan menu **Asisten AI**, mencentang persetujuan non-diagnosis, dan memperoleh kartu hasil rekomendasi AI. |
| **B03** | **Verifikasi Saran AI & Buat Booking** | *"Dari hasil rekomendasi Asisten AI tadi, lanjutkan membuat janji temu dokter pada tanggal dan jam yang tersedia."* | Pengguna menekan *Terima & Lanjut Booking* (atau menu *Booking*), memeriksa form yang terisi otomatis, dan booking berhasil dibuat (`BK-...`). |
| **B04** | **Cek Riwayat Medis & Buku Vaksin Digital** | *"Cek halaman **Buku Vaksin** dan **Rekam Medis** untuk melihat riwayat vaksinasi/kesehatan hewan Anda."* | Pengguna berhasil membuka tab **Buku Vaksin** / **Rekam Medis** dan menemukan informasi jadwal vaksin/riwayat. |
| **B05** | **Kirim Pesan Chat Konsultasi ke Klinik** | *"Mulai satu percakapan konsultasi baru ke staf klinik melalui menu **Chat Klinik** dan cek status janji temu Anda."* | Percakapan baru berhasil terkirim di `/portal/chat` dan status booking ditemukan. |

### Formula Pengukuran Keberhasilan Tugas Beta

$$\text{Persentase Keberhasilan Tugas Beta} = \frac{\text{Total Tugas Berhasil Mandiri}}{\text{Jumlah Responden} \times 5} \times 100\%$$

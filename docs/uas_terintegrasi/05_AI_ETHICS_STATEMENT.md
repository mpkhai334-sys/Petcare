# AI ETHICS & RESPONSIBLE AI STATEMENT — PETCARE

**Produk:** PetCare Dashboard & Customer Portal (`https://petcareku.web.id`)  
**Institusi:** Institut Teknologi dan Bisnis PalComTech — Project UAS Terintegrasi  
**Tim Pengembang:** Kelompok Ambalogi (`M. Pandu Khairullah`, `Reza Daffa Prananda`, `Muhammad Aslam Faizin`, `Muhammad Akbar Bahama`)  
**Tanggal Pembaruan:** 23 Desember 2026  

---

## 1. Tujuan & Batas Peran Kecerdasan Buatan di PetCare

PetCare mengimplementasikan arsitektur **Hybrid AI** pada dua fitur pendukung keputusan:
1. **PetCare AI Assistant (Customer Portal — `/portal/ai-assistant`):** Membantu pemilik hewan melakukan *triase gejala awal*, memahami langkah perawatan awal non-farmakologis yang aman, menerima pengingat booster vaksin dari Buku Vaksin Digital, serta menemukan layanan & dokter hewan aktif yang relevan di klinik.
2. **AI Clinic Insight (Staff Dashboard — `/api/v1/dashboard/ai-insight`):** Membantu Admin Klinik dan Dokter Hewan menginterpretasikan data agregat operasional (tren kunjungan, layanan terpopuler, distribusi spesies, dan kepatuhan jadwal booster vaksin) menjadi rekomendasi tindakan manajerial.

**Batas Tegas Sistem:** Fitur AI di PetCare **bukan alat diagnosis medis veteriner**, **tidak meresepkan obat atau dosis obat**, dan **tidak pernah menulis atau mengubah Rekam Medis Elektronik (EMR)** maupun membuat janji temu secara otonom tanpa tindakan eksplisit manusia.

---

## 2. Lima Pilar Tanggung Jawab & Etika AI (Implementasi Teknis Nyata)

### 2.1 Privacy (Data Minimum, Persetujuan, & Hak Penghapusan)
- **Data Minimization (Zero-PII Outbound):** Sebelum `PetCareAiService` memanggil Google Gemini API, sistem secara terprogram membuang seluruh informasi identitas pribadi (*Personally Identifiable Information* / PII) pemilik hewan (`nama`, `email`, `nomor telepon`, `alamat`, `owner_id`, `user_id`), nama hewan, maupun alamat email staf/dokter. Payload eksternal hanya memuat profil klinis anonim (`species`, `breed`, `gender`, `age_months`, `weight_kg`), status tanggal jatuh tempo vaksin, teks keluhan, dan daftar layanan/spesialisasi generik. Diverifikasi secara otomatis melalui assertion HTTP pada `PetCareAiTest`.
- **Informed Consent:** Pengguna wajib mencentang persetujuan eksplisit (`consent_accepted = true`) mengenai kebijakan privasi dan batas non-diagnosis sebelum analisis AI dapat dijalankan (`HTTP 422` jika belum disetujui).
- **Right to Erasure (Hak Hapus Data):** Pemilik hewan dapat menghapus riwayat analisis AI miliknya kapan saja secara permanen melalui tombol **Hapus Riwayat** (`DELETE /api/v1/portal/ai/triage/{id}`).

### 2.2 Bias & Fairness (Keadilan & Grounding Data Aktual)
- **Catalog Grounding (Anti-Halusinasi):** AI dilarang merekomendasikan layanan atau dokter fiktif. Setiap `recommended_service_id` dan `recommended_doctor_id` yang dikembalikan model divalidasi silang terhadap tabel `services` dan `users` berstatus `is_active = true` di database.
- **Pemerataan Beban Dokter & Lintas Spesies:** Pemilihan dokter hewan mempertimbangkan kecocokan bidang spesialisasi sekaligus jumlah antrean booking aktif hari tersebut (`today_bookings_count`) agar rekomendasi tidak bias ke satu dokter secara statis. Logika triase dan distribusi analitik diuji lintas kategori spesies (`dog`, `cat`, `other`).

### 2.3 Transparency (Keterbukaan Mesin, Sumber Data, & Batasan)
- **Identitas Mesin yang Jelas:** Setiap kartu hasil selalu menampilkan badge mesin yang memprosesnya secara jujur: **`Gemini AI`** (saat diproses oleh LLM `gemini-2.5-flash`) atau **`Local Rule Engine`** (saat sistem menggunakan mesin aturan deterministik `petcare-rule-v1`).
- **Transparansi Sumber Konteks:** UI menampilkan daftar sumber data yang digunakan dalam analisis (mis. *Profil Hewan Anonim*, *Katalog Layanan Aktif*, *Jadwal Dokter Aktif*, *Buku Vaksin Digital*).
- **Disclaimer Permanen:** Seluruh output AI pada Portal Pelanggan maupun Dashboard Staf menyertakan banner peringatan tetap bahwa hasil AI hanyalah pendukung keputusan awal, bukan diagnosis klinis.

### 2.4 Security & Clinical Safety (Keamanan Akses & Keselamatan Klinis)
- **Kontrol Akses & Isolasi Multi-Tenant:** Seluruh endpoint AI dilindungi `auth:sanctum`, `EnsureUserIsActive`, `RoleMiddleware`, serta isolasi kepemilikan `owner_id` (mencegah IDOR antar-pelanggan) dan pemaksaan scope `doctor_id` pada dokter (mencegah *doctor spoofing*).
- **Proteksi API Key & Rate Limiting:** Kunci `GEMINI_API_KEY` disimpan eksklusif di environment server dan dikirim melalui header HTTP `x-goog-api-key` (tidak pernah di URL/frontend). Endpoint dilindungi pembatas laju `throttle:ai-assistant` (10 req/menit) dan `throttle:ai-insight` (15 req/menit).
- **Mitigasi Prompt Injection & Filter Dosis Obat:** Teks keluhan pengguna disanitasi dari karakter pembobol delimiter tag `<user_symptoms>`, diperiksa oleh filter server `assertSafeClinicalOutput()` yang menolak output berisi takaran dosis (`mg`, `ml`, `tablet`, `kapsul`) atau instruksi pemberian obat manusia berbahaya (seperti *ibuprofen*/*paracetamol*), serta dikunci dengan *Emergency Safety Floor* sehingga LLM tidak pernah bisa menurunkan status gawat darurat (`kejang`, `sesak napas`, `keracunan`) menjadi prioritas rendah.

### 2.5 Human Oversight (Manusia Sebagai Pemegang Keputusan Akhir)
- **Verifikasi Eksplisit Pelanggan:** Setiap rekomendasi Asisten AI berstatus awal `pending` (*Menunggu Verifikasi Anda*). Pelanggan memegang kendali penuh untuk memilih satu dari tiga keputusan yang tercatat di basis data:
  1. **Terima & Lanjut Booking (`accepted_booking`)** — hanya mengisi awal (*pre-fill*) formulir janji temu; pelanggan tetap memeriksa dan menekan konfirmasi manual.
  2. **Konsultasi via Chat Klinik (`consulted_chat`)** — meneruskan ringkasan keluhan untuk dikonsultasikan langsung dengan dokter/staf manusia.
  3. **Tolak / Abaikan Saran (`dismissed`)** — menolak rekomendasi AI secara eksplisit.
- **Otoritas Medis Eksklusif Dokter Hewan:** Pencatatan diagnosis resmi, tindakan medis, dan resep pada modul **Rekam Medis (EMR)** dikunci secara arsitektural hanya untuk pengguna manusia ber-role `doctor`.

---

## 3. Pernyataan Komitmen Tim Ambalogi

> *"Kami, Kelompok Ambalogi, berkomitmen merancang dan mengoperasikan fitur kecerdasan buatan pada PetCare secara transparan, aman, menghormati privasi data pemilik hewan, serta menempatkan keselamatan pasien hewan dan penilaian profesional dokter hewan manusia sebagai otoritas tertinggi di atas setiap rekomendasi algoritmik."*

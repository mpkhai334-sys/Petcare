# 🗺️ Diagram Workflow Lengkap & Arsitektur PetCare Dashboard

Dokumen ini memetakan seluruh alur kerja (*business workflow*), arsitektur teknis, siklus status (*state transition*), serta urutan interaksi sistem pada aplikasi **PetCare Dashboard**.

---

## 1. Alur Operasional Bisnis Klinik Hewan (End-to-End Workflow)

Diagram ini menggambarkan alur kerja nyata di klinik: mulai dari pasien/pemilik datang, proses booking, pengecekan ketersediaan dokter & ruangan, tindakan medis, hingga pengisian rekam medis digital.

```mermaid
flowchart TD
    Start(["Mulai: Klien / Pemilik Hewan Datang / Menghubungi Klinik"]) --> CheckOwner{"Pemilik & Hewan Terdaftar di Sistem?"}
    
    CheckOwner -- "Belum" --> RegOwner["Admin Input Data Pemilik & Hewan<br>(POST /api/v1/owners & /pets)"]
    CheckOwner -- "Sudah" --> SelectPet["Pilih Data Hewan & Layanan Klinis<br>(Check-up, Vaksin, Bedah, Dental)"]
    RegOwner --> SelectPet

    SelectPet --> SelectDoctor["Pilih Dokter Hewan & Tentukan Waktu"]
    SelectDoctor --> ConflictCheck{"Cek Jadwal Dokter Bentrok?<br>(BookingService::hasConflict)"}
    
    ConflictCheck -- "Bentrok (Overlap)" --> Reschedule["Ditolak (HTTP 422)<br>Pilih Jam Lain / Ganti Dokter"]
    Reschedule --> SelectDoctor
    
    ConflictCheck -- "Aman (Tersedia)" --> CreateBooking["Buat Booking Baru (Status: pending)<br>Kode Unik: BK-YYYYMMDD-XXX"]
    CreateBooking --> NeedRoom{"Layanan Butuh Ruang Khusus?<br>(Bedah / Dental)"}
    
    NeedRoom -- "Ya" --> RoomCheck{"Ruang Operasi / Dental Kosong?<br>(Check Room Availability)"}
    RoomCheck -- "Penuh" --> Reschedule
    RoomCheck -- "Tersedia" --> ReserveRoom["Blokir Jadwal Ruangan<br>(Status: reserved)"]
    ReserveRoom --> ConfirmBooking["Konfirmasi Janji Temu (Status: confirmed)"]
    
    NeedRoom -- "Tidak (Pemeriksaan Umum)" --> ConfirmBooking
    
    ConfirmBooking --> Examination["Hari H: Pemeriksaan / Tindakan Berjalan<br>(Status Booking: in_progress)"]
    Examination --> DoctorAction["Dokter Memeriksa Hewan & Melakukan Tindakan"]
    
    DoctorAction --> FillEMR["Dokter Mengisi Rekam Medis (EMR)<br>(Diagnosis, Tindakan, Resep, Berat, Tanggal Kontrol)"]
    FillEMR --> FinishBooking["Selesaikan Booking (Status: done)<br>& Ruangan Selesai (Status: finished)"]
    FinishBooking --> EndProcess(["Selesai: Pasien Pulang & Riwayat Tersimpan"])
```

---

## 2. Diagram Arsitektur Sistem (Client-Server & Security)

Menggambarkan bagaimana **Frontend React 19**, **Backend Laravel 13**, sistem autentikasi **Sanctum**, serta basis data **MariaDB/MySQL** saling berkomunikasi.

```mermaid
flowchart LR
    subgraph ClientLayer ["1. Frontend Client (React 19 + Vite 8)"]
        UI["UI Components<br>(Tailwind CSS + Lucide Icons)"]
        State["State / Cache Management<br>(TanStack React Query)"]
        AxiosClient["Centralized API Client<br>(src/api/client.js)"]
        UI --> State --> AxiosClient
    end

    subgraph SecurityLayer ["2. Security & Middleware Boundary"]
        CORS["CORS Middleware<br>(Origin: FRONTEND_URL / localhost:5173)"]
        Throttle["Rate Limiter<br>(throttle:login)"]
        SanctumAuth["Sanctum Token Guard<br>(auth:sanctum)"]
        ActiveCheck["Active Account Guard<br>(EnsureUserIsActive: active)"]
        RoleCheck["Role Authorization<br>(RoleMiddleware: admin / doctor)"]
    end

    subgraph BackendLayer ["3. Backend Core (Laravel 13 API)"]
        Controllers["API Controllers<br>(Auth, Master Data, Booking, Reservation, MedicalRecord)"]
        Requests["Form Requests<br>(Validation & Data Sanitization)"]
        Resources["API Resources<br>(JSON Transformers)"]
        Eloquent["Eloquent ORM Models<br>(10 Models)"]
    end

    subgraph DatabaseLayer ["4. Persistent Storage (MySQL 8 / MariaDB)"]
        DB[(petcare Database<br>13 Relational Tables)]
    end

    AxiosClient -- "HTTP REST Requests<br>Bearer Token" --> CORS
    CORS --> Throttle --> SanctumAuth --> ActiveCheck --> RoleCheck
    RoleCheck --> Requests --> Controllers
    Controllers --> Eloquent
    Eloquent <--> DB
    Controllers --> Resources -- "Clean JSON Response" --> AxiosClient
```

---

## 3. Sequence Diagram: Alur Booking & Pencegahan Bentrok Jadwal

Menjelaskan urutan pertukaran pesan secara mendalam saat staf membuat booking baru dan sistem secara otomatis mendeteksi apakah dokter sedang menangani pasien lain pada jam yang sama.

```mermaid
sequenceDiagram
    autonumber
    actor Staff as Admin / Dokter
    participant FE as Frontend (React UI)
    participant API as BookingController
    participant Svc as BookingService
    participant DB as MariaDB / Database

    Staff->>FE: Isi Form Booking (Pet, Layanan, Dokter, Tanggal, Jam Mulai)
    FE->>API: POST /api/v1/bookings (Authorization: Bearer Token)
    
    activate API
    API->>API: Validasi Data (BookingRequest)
    API->>Svc: hasConflict(doctorId, date, startTime, endTime)
    
    activate Svc
    Svc->>DB: Query Booking aktif dokter pada tanggal & jam terkait
    DB-->>Svc: Hasil pencarian booking
    
    alt Jadwal Bentrok (Overlap Ditemukan)
        Svc-->>API: return true (Jadwal Bentrok)
        API-->>FE: HTTP 422 Unprocessable Entity<br>{"message": "Dokter sudah memiliki jadwal di jam tersebut"}
        FE-->>Staff: Tampilkan Alert Merah: Jadwal bentrok, pilih jam lain
    else Jadwal Kosong (Aman)
        Svc-->>API: return false (Tersedia)
        deactivate Svc
        
        API->>API: Generate Kode Booking (BK-YYYYMMDD-NNN)
        API->>DB: INSERT into bookings (status: 'pending')
        DB-->>API: Booking ID Created
        
        API-->>FE: HTTP 201 Created (Data Booking + Kode)
        deactivate API
        FE-->>Staff: Tampilkan Notifikasi Sukses & Muncul di Tabel
    end
```

---

## 4. Diagram Status Booking (State Transition Lifecycle)

Siklus hidup status pemesanan janji temu dari awal pendaftaran hingga selesai atau dibatalkan:

```mermaid
stateDiagram-v2
    [*] --> pending: Booking Dibuat (Admin / Staf)
    
    pending --> confirmed: Admin / Dokter Mengonfirmasi
    pending --> cancelled: Pasien Batal / Waktu Tidak Cocok
    
    confirmed --> in_progress: Pasien Tiba & Tindakan Dimulai
    confirmed --> cancelled: Dibatalkan Sebelum Hari H
    
    in_progress --> done: Tindakan Selesai & Rekam Medis Diisi
    
    done --> [*]: Selesai (Data Arsip Riwayat)
    cancelled --> [*]: Dibatalkan (Slot Jam Dibebaskan)
```

---

## 5. Ringkasan Hak Akses Berdasarkan Role (RBAC Matrix)

| Modul / Fitur | Role `admin` | Role `doctor` |
|---|:---:|:---:|
| **Dashboard Statistik** | Akses Penuh (Seluruh Klinik) | Akses Terbatas (Jadwal & Pasien Sendiri) |
| **Kelola Akun Staf & Dokter** | ✅ Create, Read, Update, Delete | ❌ Tidak Memiliki Akses (403 Forbidden) |
| **Kelola Master Ruangan & Layanan** | ✅ Create, Read, Update, Delete | 👁️ Read-Only (Hanya Melihat) |
| **Kelola Data Pasien (Owner & Pet)** | ✅ Akses Penuh (`CRUD`) | ✏️ Create, Read, Update (`DELETE` khusus `admin`) |
| **Pemesanan Jadwal (Booking)** | ✅ Kelola Semua Booking | ✅ Kelola Booking Milik Sendiri |
| **Reservasi Ruang Operasi/Dental** | ✅ Akses Penuh | ✅ Akses Penuh Sesuai Tindakan |
| **Pengisian Rekam Medis (EMR)** | 👁️ Read-Only (Melihat Riwayat) | ✍️ **Hanya Dokter yang Boleh Mengisi/Ubah** |
| **Chat Konsultasi Klien** | ✅ Menjawab atas nama klinik | ✅ Menjawab konsultasi medis langsung |

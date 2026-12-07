# PetCare Frontend

Antarmuka web client untuk **PetCare Dashboard** yang dibangun menggunakan **React 19**, **Vite 8**, dan **Tailwind CSS v4**.

> **Status Saat Ini:** **Fase 11 Selesai** (Halaman operasional lengkap dari Fase 10 kini dilengkapi suite pengujian otomatis **Vitest + React Testing Library** — 7 file test / 17 test case lulus, `oxlint` 0 error/warning, dan build produksi Vite bersih).

## Prasyarat

- **Node.js** 20+
- **npm**

## Menjalankan Secara Lokal

```bash
cd frontend
cp .env.example .env   # Windows CMD/PS: copy .env.example .env
npm install
npm run dev
```

Aplikasi berjalan secara default di `http://localhost:5173` (sudah diizinkan di konfigurasi CORS backend melalui `FRONTEND_URL`).

## Perintah Tersedia

| Perintah | Deskripsi |
|---|---|
| `npm run dev` | Menjalankan dev server Vite dengan HMR |
| `npm run build` | Build bundle produksi ke `dist/` |
| `npm run lint` | Menjalankan linter `oxlint` |
| `npm run test` | Menjalankan automated test Vitest + React Testing Library (`vitest run`) |
| `npm run test:watch` | Menjalankan Vitest dalam mode watch |
| `npm run preview` | Preview hasil build produksi |

## Struktur `src/`

- `src/api/` — Centralized Axios instance (`client.js`) & service per modul (`auth.js`, `dashboard.js`, `masterData.js`, `bookings.js`, `reservations.js`, `medicalRecords.js`, `chat.js`)
- `src/components/` — Layout shell (`AppLayout`, `Sidebar`, `Topbar`) & komponen UI reusable (`Button`, `Badge`, `Card`, `Input`, `Select`, `Textarea`, `Modal`, `ConfirmDialog`, `Pagination`, `Spinner`, `PageHeader`, `EmptyState`)
- `src/config/` — Konfigurasi navigasi berbasis role (`navigation.js`)
- `src/context/` & `src/hooks/` — `AuthContext` (`useAuth`), `ToastContext` (`useToast`)
- `src/lib/` — `queryClient.js`, `storage.js`, `format.js`, `status.js`, dan `echo.js` (Laravel Reverb / Pusher)
- `src/pages/` — `LoginPage`, `DashboardPage`, `PatientsPage`, `CatalogPage`, `StaffPage`, `BookingsPage`, `ReservationsPage`, `MedicalRecordsPage`, `ChatPage`, `NotFoundPage`
- `src/routes/` — `AppRoutes` (lazy-loaded code splitting), `ProtectedRoute`, `GuestRoute`, `RoleRoute`

## Target Backend API

- Base URL lokal: `http://localhost:8000/api/v1` (atur via `VITE_API_BASE_URL` di `.env`)
- Endpoint aktif saat ini: Autentikasi (`/auth/login`, `/auth/logout`, `/auth/me`), Master Data (`/owners`, `/pets`, `/services`, `/rooms`, `/doctors`, `/users`), Booking (`/bookings`, `/bookings/{id}/status`), Reservasi Ruangan (`/reservations`, `/reservations/availability`, `/reservations/{id}/status`), Rekam Medis (`/medical-records`, `/pets/{id}/medical-records`), Dashboard (`/dashboard/summary`, `/dashboard/top-treatments`, `/dashboard/schedule`, `/dashboard/visits-trend`, `/dashboard/species-distribution`), dan Chat Konsultasi Realtime (`/conversations`, `/conversations/{id}/messages`, `/conversations/{id}/read`, `/conversations/{id}/status`, `/conversations/{id}/assign`, `/broadcasting/auth`).

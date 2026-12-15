# PetCare Frontend

Antarmuka web client untuk **PetCare Dashboard** & **Customer Portal** yang dibangun menggunakan **React 19**, **Vite 8**, dan **Tailwind CSS v4**.

> **Status Saat Ini:** **Fase 0–12 Tuntas (Live Production)** — Seluruh halaman Staf & Customer Portal (termasuk **Buku Vaksin Digital**, **`ChangePasswordModal`**, dan custom vector **`PetCareLogo`**) dilengkapi suite pengujian otomatis **Vitest + React Testing Library**: **14 file test / 44 test case lulus**, `oxlint` **0 error/warning** pada **86 file**, dan build produksi Vite bersih dalam `2.51s` (`3.089` modul).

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
| `npm run build` | Build bundle produksi ke `dist/` (`3.089` modul, `vite v8.3.8`) |
| `npm run lint` | Menjalankan linter `oxlint` (`86` file) |
| `npm run test` | Menjalankan automated test Vitest + React Testing Library (`vitest run`, 14 suites / 44 tests) |
| `npm run test:watch` | Menjalankan Vitest dalam mode watch |
| `npm run preview` | Preview hasil build produksi |

## Struktur `src/`

- `src/api/` — Centralized Axios instance (`client.js`, termasuk `openProtectedFile` & token-forwarding guard) & service per modul (`auth.js`, `dashboard.js`, `masterData.js`, `bookings.js`, `reservations.js`, `medicalRecords.js`, `vaccinations.js`, `chat.js`, `portal.js`)
- `src/components/` — Auth (`ChangePasswordModal`), Layout shell (`AppLayout`, `PortalLayout`, `Sidebar`, `Topbar`), resilience (`ErrorBoundary`, `QueryErrorState`), `PetCareLogo`, & UI primitives
- `src/config/` — Konfigurasi navigasi berbasis role (`navigation.js`)
- `src/context/` & `src/hooks/` — `AuthContext` (`useAuth`, sinkronisasi lintas tab), `ToastContext` (`useToast`)
- `src/lib/` — `queryClient.js`, `storage.js`, `format.js`, `navigation.js`, `status.js`, dan `echo.js` (singleton client WebSocket Laravel Reverb / Pusher)
- `src/pages/` — Halaman staf (`LoginPage`, `RegisterPage`, `DashboardPage`, `PatientsPage`, `CatalogPage`, `StaffPage`, `BookingsPage`, `ReservationsPage`, `MedicalRecordsPage`, `VaccinationsPage`, `ChatPage`, `NotFoundPage`)
- `src/pages/portal/` — Halaman Customer Portal (`PortalHomePage`, `PortalPetsPage`, `PortalBookingsPage`, `PortalMedicalRecordsPage`, `PortalVaccinationsPage`, `PortalChatPage`)
- `src/routes/` — `AppRoutes` (lazy-loaded code splitting), `ProtectedRoute`, `GuestRoute`, `RoleRoute`

## Target Backend API

- Base URL lokal: `http://localhost:8000/api/v1` (atur via `VITE_API_BASE_URL` di `.env`)
- Endpoint aktif saat ini:
  - **Autentikasi:** `/auth/login`, `/auth/register`, `/auth/logout`, `/auth/me`, `/auth/password` (`PUT`)
  - **Operasional Staf (`admin`/`doctor`):** Master Data (`/owners`, `/pets`, `/services`, `/rooms`, `/doctors`, `/users`), Booking (`/bookings`, `/bookings/{id}/status`), Reservasi Ruangan (`/reservations`, `/reservations/availability`, `/reservations/{id}/status`), Rekam Medis (`/medical-records`, `/medical-records/{id}/attachments/{index}`, `/pets/{id}/medical-records`), **Buku Vaksin Digital (`/vaccinations`, `/pets/{id}/vaccinations`)**, Dashboard (`/dashboard/summary`, `/dashboard/top-treatments`, `/dashboard/schedule`, `/dashboard/visits-trend`, `/dashboard/species-distribution`), dan Chat Konsultasi Realtime (`/conversations`, `/conversations/{id}/messages`, `/conversations/{id}/messages/{message}/attachment`, `/conversations/{id}/read`, `/conversations/{id}/status`, `/conversations/{id}/assign`, `/broadcasting/auth`)
  - **Customer Portal (`customer`):** `/portal/profile`, `/portal/catalog/{services,doctors}`, `/portal/pets`, `/portal/bookings`, `/portal/medical-records` (+ attachment download), **`/portal/vaccinations`**, serta `/portal/conversations` (+ messages & attachment download).

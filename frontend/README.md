# PetCare Frontend

Antarmuka web client untuk **PetCare Dashboard** yang dibangun menggunakan **React 19** dan **Vite 8**.

> **Status Saat Ini:** Scaffold awal telah diinisialisasi (**Fase 9 — Setup Awal**). Integrasi Tailwind CSS, state/data fetching (TanStack React Query + Axios), autentikasi, dan halaman dashboard/modul direncanakan pada lanjutan **Fase 9–10**.

## Prasyarat

- **Node.js** 20+
- **npm**

## Menjalankan Secara Lokal

```bash
cd frontend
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
| `npm run preview` | Preview hasil build produksi |

## Target Backend API

- Base URL lokal: `http://localhost:8000/api/v1`
- Endpoint aktif saat ini: Autentikasi (`/auth/login`, `/auth/logout`, `/auth/me`), Master Data (`/owners`, `/pets`, `/services`, `/rooms`, `/doctors`, `/users`), Booking (`/bookings`, `/bookings/{id}/status`), Reservasi Ruangan (`/reservations`, `/reservations/availability`, `/reservations/{id}/status`), Rekam Medis (`/medical-records`, `/pets/{id}/medical-records`), Dashboard (`/dashboard/summary`, `/dashboard/top-treatments`, `/dashboard/schedule`, `/dashboard/visits-trend`, `/dashboard/species-distribution`), dan Chat Konsultasi Realtime (`/conversations`, `/conversations/{id}/messages`, `/conversations/{id}/read`, `/conversations/{id}/status`, `/conversations/{id}/assign`, `/broadcasting/auth`).

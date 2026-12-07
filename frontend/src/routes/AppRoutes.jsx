import { Route, Routes } from 'react-router-dom'
import { AppLayout } from '@/components/layout/AppLayout'
import { DashboardFoundationPage } from '@/pages/DashboardFoundationPage'
import { LoginPage } from '@/pages/LoginPage'
import { ModulePlaceholderPage } from '@/pages/ModulePlaceholderPage'
import { NotFoundPage } from '@/pages/NotFoundPage'
import { GuestRoute } from '@/routes/GuestRoute'
import { ProtectedRoute } from '@/routes/ProtectedRoute'
import { RoleRoute } from '@/routes/RoleRoute'

export function AppRoutes() {
  return (
    <Routes>
      <Route element={<GuestRoute />}>
        <Route path="/login" element={<LoginPage />} />
      </Route>

      <Route element={<ProtectedRoute />}>
        <Route element={<AppLayout />}>
          <Route index element={<DashboardFoundationPage />} />

          <Route
            path="/chat"
            element={
              <ModulePlaceholderPage
                title="Chat Konsultasi Realtime"
                description="Kelola percakapan dokter/admin dengan pemilik hewan melalui REST API & Laravel Reverb."
                endpoints={[
                  'GET /api/v1/conversations',
                  'POST /api/v1/conversations/{id}/messages',
                  'PATCH /api/v1/conversations/{id}/read',
                  'POST /api/v1/broadcasting/auth',
                ]}
              />
            }
          />

          <Route
            path="/bookings"
            element={
              <ModulePlaceholderPage
                title="Booking Janji Temu"
                description="Penjadwalan pasien dengan deteksi bentrok jadwal dokter otomatis."
                endpoints={[
                  'GET, POST /api/v1/bookings',
                  'PATCH /api/v1/bookings/{id}/status',
                  'DELETE /api/v1/bookings/{id}',
                ]}
              />
            }
          />

          <Route
            path="/reservations"
            element={
              <ModulePlaceholderPage
                title="Reservasi Ruangan"
                description="Kelola pemakaian ruang bedah, dental, dan rawat inap beserta cek ketersediaan slot."
                endpoints={[
                  'GET /api/v1/reservations/availability',
                  'GET, POST, PUT /api/v1/reservations',
                  'PATCH /api/v1/reservations/{id}/status',
                ]}
              />
            }
          />

          <Route
            path="/medical-records"
            element={
              <ModulePlaceholderPage
                title="Riwayat & Rekam Medis (EMR)"
                description="Pencatatan diagnosa klinis, resep, berat badan, lampiran lab, dan jadwal kontrol."
                endpoints={[
                  'GET /api/v1/medical-records',
                  'GET /api/v1/pets/{id}/medical-records',
                  'POST, PUT /api/v1/medical-records (Khusus Dokter)',
                ]}
                roleNote="Admin hanya dapat melihat riwayat EMR; penulisan dan pembaruan EMR dibatasi khusus untuk Dokter penanggung jawab."
              />
            }
          />

          <Route
            path="/patients"
            element={
              <ModulePlaceholderPage
                title="Data Pemilik & Hewan"
                description="Kelola profil pemilik hewan dan rekam identitas pasien hewan peliharaan."
                endpoints={[
                  'GET, POST, PUT /api/v1/owners',
                  'GET /api/v1/owners/{id}/pets',
                  'GET, POST, PUT /api/v1/pets',
                ]}
              />
            }
          />

          <Route
            path="/catalog"
            element={
              <ModulePlaceholderPage
                title="Layanan & Ruangan Klinik"
                description="Katalog tarif layanan medis, durasi tindakan, dan daftar fasilitas ruangan."
                endpoints={[
                  'GET /api/v1/services (Mutasi khusus Admin)',
                  'GET /api/v1/rooms (Mutasi khusus Admin)',
                ]}
              />
            }
          />

          <Route element={<RoleRoute allowedRoles={['admin']} />}>
            <Route
              path="/staff"
              element={
                <ModulePlaceholderPage
                  title="Manajemen Staf & Dokter"
                  description="Pengelolaan akun administrator klinik dan dokter hewan aktif."
                  endpoints={[
                    'GET, POST, PUT, DELETE /api/v1/users',
                    'GET /api/v1/doctors',
                  ]}
                  roleNote="Halaman ini dilindungi RoleRoute dan backend role:admin sehingga hanya dapat diakses oleh Admin klinik."
                />
              }
            />
          </Route>
        </Route>
      </Route>

      <Route path="*" element={<NotFoundPage />} />
    </Routes>
  )
}

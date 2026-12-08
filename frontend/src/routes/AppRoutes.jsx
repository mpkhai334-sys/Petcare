import { Suspense, lazy } from 'react'
import { Route, Routes } from 'react-router-dom'
import { AppLayout } from '@/components/layout/AppLayout'
import { ErrorBoundary } from '@/components/ui/ErrorBoundary'
import { FullPageLoader } from '@/components/ui/Spinner'
import { GuestRoute } from '@/routes/GuestRoute'
import { ProtectedRoute } from '@/routes/ProtectedRoute'
import { RoleRoute } from '@/routes/RoleRoute'

const LoginPage = lazy(() => import('@/pages/LoginPage').then((m) => ({ default: m.LoginPage })))
const DashboardPage = lazy(() => import('@/pages/DashboardPage').then((m) => ({ default: m.DashboardPage })))
const ChatPage = lazy(() => import('@/pages/ChatPage').then((m) => ({ default: m.ChatPage })))
const BookingsPage = lazy(() => import('@/pages/BookingsPage').then((m) => ({ default: m.BookingsPage })))
const ReservationsPage = lazy(() =>
  import('@/pages/ReservationsPage').then((m) => ({ default: m.ReservationsPage })),
)
const MedicalRecordsPage = lazy(() =>
  import('@/pages/MedicalRecordsPage').then((m) => ({ default: m.MedicalRecordsPage })),
)
const PatientsPage = lazy(() => import('@/pages/PatientsPage').then((m) => ({ default: m.PatientsPage })))
const CatalogPage = lazy(() => import('@/pages/CatalogPage').then((m) => ({ default: m.CatalogPage })))
const StaffPage = lazy(() => import('@/pages/StaffPage').then((m) => ({ default: m.StaffPage })))
const NotFoundPage = lazy(() => import('@/pages/NotFoundPage').then((m) => ({ default: m.NotFoundPage })))

export function AppRoutes() {
  return (
    <ErrorBoundary>
      <Suspense fallback={<FullPageLoader message="Memuat halaman PetCare..." />}>
        <Routes>
        <Route element={<GuestRoute />}>
          <Route path="/login" element={<LoginPage />} />
        </Route>

        <Route element={<ProtectedRoute />}>
          <Route element={<AppLayout />}>
            <Route index element={<DashboardPage />} />
            <Route path="/chat" element={<ChatPage />} />
            <Route path="/bookings" element={<BookingsPage />} />
            <Route path="/reservations" element={<ReservationsPage />} />
            <Route path="/medical-records" element={<MedicalRecordsPage />} />
            <Route path="/patients" element={<PatientsPage />} />
            <Route path="/catalog" element={<CatalogPage />} />

            <Route element={<RoleRoute allowedRoles={['admin']} />}>
              <Route path="/staff" element={<StaffPage />} />
            </Route>
          </Route>
        </Route>

          <Route path="*" element={<NotFoundPage />} />
        </Routes>
      </Suspense>
    </ErrorBoundary>
  )
}

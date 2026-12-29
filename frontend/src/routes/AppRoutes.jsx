import { Suspense, lazy } from 'react'
import { Route, Routes } from 'react-router-dom'
import { AppLayout } from '@/components/layout/AppLayout'
import { PortalLayout } from '@/components/layout/PortalLayout'
import { ErrorBoundary } from '@/components/ui/ErrorBoundary'
import { FullPageLoader } from '@/components/ui/Spinner'
import { GuestRoute } from '@/routes/GuestRoute'
import { ProtectedRoute } from '@/routes/ProtectedRoute'
import { RoleRoute } from '@/routes/RoleRoute'

const LoginPage = lazy(() => import('@/pages/LoginPage').then((m) => ({ default: m.LoginPage })))
const RegisterPage = lazy(() => import('@/pages/RegisterPage').then((m) => ({ default: m.RegisterPage })))
const ForgotPasswordPage = lazy(() =>
  import('@/pages/ForgotPasswordPage').then((m) => ({ default: m.ForgotPasswordPage })),
)
const ResetPasswordPage = lazy(() =>
  import('@/pages/ResetPasswordPage').then((m) => ({ default: m.ResetPasswordPage })),
)
const VerifyEmailPage = lazy(() =>
  import('@/pages/VerifyEmailPage').then((m) => ({ default: m.VerifyEmailPage })),
)
const DashboardPage = lazy(() => import('@/pages/DashboardPage').then((m) => ({ default: m.DashboardPage })))
const ChatPage = lazy(() => import('@/pages/ChatPage').then((m) => ({ default: m.ChatPage })))
const BookingsPage = lazy(() => import('@/pages/BookingsPage').then((m) => ({ default: m.BookingsPage })))
const DoctorSchedulesPage = lazy(() =>
  import('@/pages/DoctorSchedulesPage').then((m) => ({ default: m.DoctorSchedulesPage })),
)
const ReservationsPage = lazy(() =>
  import('@/pages/ReservationsPage').then((m) => ({ default: m.ReservationsPage })),
)
const MedicalRecordsPage = lazy(() =>
  import('@/pages/MedicalRecordsPage').then((m) => ({ default: m.MedicalRecordsPage })),
)
const VaccinationsPage = lazy(() =>
  import('@/pages/VaccinationsPage').then((m) => ({ default: m.VaccinationsPage })),
)
const PatientsPage = lazy(() => import('@/pages/PatientsPage').then((m) => ({ default: m.PatientsPage })))
const CatalogPage = lazy(() => import('@/pages/CatalogPage').then((m) => ({ default: m.CatalogPage })))
const StaffPage = lazy(() => import('@/pages/StaffPage').then((m) => ({ default: m.StaffPage })))
const PortalHomePage = lazy(() =>
  import('@/pages/portal/PortalHomePage').then((m) => ({ default: m.PortalHomePage })),
)
const PortalPetsPage = lazy(() =>
  import('@/pages/portal/PortalPetsPage').then((m) => ({ default: m.PortalPetsPage })),
)
const PortalBookingsPage = lazy(() =>
  import('@/pages/portal/PortalBookingsPage').then((m) => ({ default: m.PortalBookingsPage })),
)
const PortalMedicalRecordsPage = lazy(() =>
  import('@/pages/portal/PortalMedicalRecordsPage').then((m) => ({ default: m.PortalMedicalRecordsPage })),
)
const PortalVaccinationsPage = lazy(() =>
  import('@/pages/portal/PortalVaccinationsPage').then((m) => ({ default: m.PortalVaccinationsPage })),
)
const PortalAiAssistantPage = lazy(() =>
  import('@/pages/portal/PortalAiAssistantPage').then((m) => ({ default: m.PortalAiAssistantPage })),
)
const PortalChatPage = lazy(() =>
  import('@/pages/portal/PortalChatPage').then((m) => ({ default: m.PortalChatPage })),
)
const NotFoundPage = lazy(() => import('@/pages/NotFoundPage').then((m) => ({ default: m.NotFoundPage })))

export function AppRoutes() {
  return (
    <ErrorBoundary>
      <Suspense fallback={<FullPageLoader message="Memuat halaman PetCare..." />}>
        <Routes>
          <Route element={<GuestRoute />}>
            <Route path="/login" element={<LoginPage />} />
            <Route path="/register" element={<RegisterPage />} />
            <Route path="/forgot-password" element={<ForgotPasswordPage />} />
            <Route path="/reset-password" element={<ResetPasswordPage />} />
          </Route>

          <Route path="/verify-email" element={<VerifyEmailPage />} />

          <Route element={<ProtectedRoute />}>
            {/* Staff Dashboard (Admin & Doctor) */}
            <Route element={<RoleRoute allowedRoles={['admin', 'doctor']} />}>
              <Route element={<AppLayout />}>
                <Route index element={<DashboardPage />} />
                <Route path="/chat" element={<ChatPage />} />
                <Route path="/bookings" element={<BookingsPage />} />
                <Route path="/schedules" element={<DoctorSchedulesPage />} />
                <Route path="/reservations" element={<ReservationsPage />} />
                <Route path="/medical-records" element={<MedicalRecordsPage />} />
                <Route path="/vaccinations" element={<VaccinationsPage />} />
                <Route path="/patients" element={<PatientsPage />} />
                <Route path="/catalog" element={<CatalogPage />} />

                <Route element={<RoleRoute allowedRoles={['admin']} />}>
                  <Route path="/staff" element={<StaffPage />} />
                </Route>
              </Route>
            </Route>

            {/* Customer Portal */}
            <Route element={<RoleRoute allowedRoles={['customer']} />}>
              <Route path="/portal" element={<PortalLayout />}>
                <Route index element={<PortalHomePage />} />
                <Route path="pets" element={<PortalPetsPage />} />
                <Route path="bookings" element={<PortalBookingsPage />} />
                <Route path="medical-records" element={<PortalMedicalRecordsPage />} />
                <Route path="vaccinations" element={<PortalVaccinationsPage />} />
                <Route path="ai-assistant" element={<PortalAiAssistantPage />} />
                <Route path="chat" element={<PortalChatPage />} />
              </Route>
            </Route>
          </Route>

          <Route path="*" element={<NotFoundPage />} />
        </Routes>
      </Suspense>
    </ErrorBoundary>
  )
}

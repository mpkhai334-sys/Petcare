import { useState } from 'react'
import { Outlet } from 'react-router-dom'
import { EmailVerificationBanner } from '@/components/auth/EmailVerificationBanner'
import { Sidebar } from '@/components/layout/Sidebar'
import { Topbar } from '@/components/layout/Topbar'

export function AppLayout() {
  const [isMobileSidebarOpen, setIsMobileSidebarOpen] = useState(false)

  return (
    <div className="min-h-screen bg-slate-50">
      <Sidebar
        isOpen={isMobileSidebarOpen}
        onClose={() => setIsMobileSidebarOpen(false)}
      />

      <div className="flex min-h-screen flex-col lg:pl-68">
        <Topbar onOpenMenu={() => setIsMobileSidebarOpen(true)} />

        <main className="mx-auto w-full max-w-7xl flex-1 p-4 sm:p-6">
          <EmailVerificationBanner />
          <Outlet />
        </main>
      </div>
    </div>
  )
}

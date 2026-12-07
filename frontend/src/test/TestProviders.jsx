import { useState } from 'react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { MemoryRouter } from 'react-router-dom'
import { AuthContext } from '@/context/auth-context'
import { ToastProvider } from '@/context/ToastContext'
import { createMockAuthValue } from '@/test/mockAuth'

export function TestProviders({ children, authOverrides, initialEntries = ['/'] }) {
  const [client] = useState(
    () =>
      new QueryClient({
        defaultOptions: {
          queries: { retry: false },
          mutations: { retry: false },
        },
      }),
  )

  const authValue = createMockAuthValue(authOverrides)

  return (
    <QueryClientProvider client={client}>
      <ToastProvider>
        <AuthContext.Provider value={authValue}>
          <MemoryRouter initialEntries={initialEntries}>{children}</MemoryRouter>
        </AuthContext.Provider>
      </ToastProvider>
    </QueryClientProvider>
  )
}

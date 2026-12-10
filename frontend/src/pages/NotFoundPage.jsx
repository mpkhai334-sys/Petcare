import { PawPrint } from 'lucide-react'
import { Link } from 'react-router-dom'
import { Button } from '@/components/ui/Button'
import { useAuth } from '@/hooks/useAuth'

export function NotFoundPage() {
  const { isOwner } = useAuth()
  const homePath = isOwner ? '/portal' : '/'
  const homeLabel = isOwner ? 'Kembali ke Portal' : 'Kembali ke Dashboard'

  return (
    <div className="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 text-center">
      <div className="teal-gradient mb-4 flex h-14 w-14 items-center justify-center rounded-2xl text-white shadow-md">
        <PawPrint className="h-7 w-7" />
      </div>
      <p className="text-sm font-bold uppercase tracking-widest text-teal-600">404 Not Found</p>
      <h1 className="mt-1 text-3xl font-extrabold text-slate-900">Halaman Tidak Ditemukan</h1>
      <p className="mt-2 max-w-md text-sm text-slate-500">
        Alamat yang Anda buka tidak tersedia pada aplikasi PetCare Dashboard.
      </p>
      <Link to={homePath} className="mt-6">
        <Button variant="primary">{homeLabel}</Button>
      </Link>
    </div>
  )
}

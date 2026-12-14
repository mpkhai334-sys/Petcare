import { Loader2 } from 'lucide-react'
import { PetCareLogo } from '@/components/ui/PetCareLogo'

const SIZE_CLASSES = {
  sm: 'h-4 w-4',
  md: 'h-6 w-6',
  lg: 'h-8 w-8',
}

export function Spinner({ size = 'md', className = 'text-teal-600' }) {
  return <Loader2 className={`animate-spin ${SIZE_CLASSES[size] || SIZE_CLASSES.md} ${className}`} />
}

export function FullPageLoader({ message = 'Memuat sesi PetCare...' }) {
  return (
    <div className="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4">
      <div className="flex flex-col items-center gap-3 rounded-2xl border border-slate-200 bg-white px-8 py-7 shadow-sm">
        <div className="brand-gradient flex h-12 w-12 items-center justify-center rounded-2xl text-white shadow-md">
          <PetCareLogo className="h-7.5 w-7.5" />
        </div>
        <div className="flex items-center gap-2 text-sm font-semibold text-slate-700">
          <Spinner size="sm" />
          <span>{message}</span>
        </div>
      </div>
    </div>
  )
}

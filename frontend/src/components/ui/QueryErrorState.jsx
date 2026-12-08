import { AlertCircle, RotateCcw } from 'lucide-react'
import { extractApiError } from '@/api/client'
import { Button } from '@/components/ui/Button'

export function QueryErrorState({
  error,
  onRetry,
  title = 'Gagal memuat data',
  compact = false,
}) {
  const { message } = extractApiError(error, 'Terjadi kendala saat mengambil data dari server.')

  if (compact) {
    return (
      <div
        role="alert"
        className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50/80 px-4 py-3 text-sm text-rose-800"
      >
        <div className="flex items-start gap-2.5">
          <AlertCircle className="mt-0.5 h-4.5 w-4.5 shrink-0 text-rose-600" />
          <div>
            <p className="font-semibold">{title}</p>
            <p className="text-xs text-rose-700">{message}</p>
          </div>
        </div>
        {onRetry ? (
          <Button size="sm" variant="outline" onClick={onRetry}>
            <RotateCcw className="h-3.5 w-3.5" />
            Coba Lagi
          </Button>
        ) : null}
      </div>
    )
  }

  return (
    <div
      role="alert"
      className="flex flex-col items-center justify-center rounded-2xl border border-rose-200 bg-rose-50/60 px-6 py-10 text-center"
    >
      <div className="mb-3 flex h-11 w-11 items-center justify-center rounded-2xl bg-rose-100 text-rose-600">
        <AlertCircle className="h-5.5 w-5.5" />
      </div>
      <p className="text-sm font-bold text-rose-900">{title}</p>
      <p className="mt-1 max-w-md text-xs text-rose-700">{message}</p>
      {onRetry ? (
        <Button size="sm" variant="outline" onClick={onRetry} className="mt-4">
          <RotateCcw className="h-3.5 w-3.5" />
          Coba Lagi
        </Button>
      ) : null}
    </div>
  )
}

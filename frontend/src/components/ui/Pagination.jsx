import { ChevronLeft, ChevronRight } from 'lucide-react'
import { Button } from '@/components/ui/Button'

export function Pagination({ meta, onPageChange, compact = false }) {
  if (!meta || (meta.last_page <= 1 && meta.current_page <= 1)) return null

  const prevPage = Math.max(1, Math.min(meta.current_page - 1, meta.last_page))

  if (compact) {
    return (
      <div className="flex items-center justify-between gap-2 border-t border-slate-100 px-3 py-2.5">
        <p className="text-[11px] font-medium text-slate-500">
          Hal {meta.current_page}/{meta.last_page} ({meta.total ?? 0})
        </p>
        <div className="flex items-center gap-1">
          <Button
            variant="outline"
            size="sm"
            aria-label="Halaman sebelumnya"
            disabled={meta.current_page <= 1}
            onClick={() => onPageChange(prevPage)}
          >
            <ChevronLeft className="h-3.5 w-3.5" />
          </Button>
          <Button
            variant="outline"
            size="sm"
            aria-label="Halaman berikutnya"
            disabled={meta.current_page >= meta.last_page}
            onClick={() => onPageChange(meta.current_page + 1)}
          >
            <ChevronRight className="h-3.5 w-3.5" />
          </Button>
        </div>
      </div>
    )
  }

  return (
    <div className="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3.5 sm:flex-row">
      <p className="text-xs text-slate-500">
        Menampilkan <span className="font-semibold text-slate-700">{meta.from ?? 0}</span>–
        <span className="font-semibold text-slate-700">{meta.to ?? 0}</span> dari{' '}
        <span className="font-semibold text-slate-700">{meta.total ?? 0}</span> data (Halaman{' '}
        {meta.current_page} / {meta.last_page})
      </p>

      <div className="flex items-center gap-2">
        <Button
          variant="outline"
          size="sm"
          disabled={meta.current_page <= 1}
          onClick={() => onPageChange(prevPage)}
        >
          <ChevronLeft className="h-3.5 w-3.5" />
          Sebelumnya
        </Button>
        <Button
          variant="outline"
          size="sm"
          disabled={meta.current_page >= meta.last_page}
          onClick={() => onPageChange(meta.current_page + 1)}
        >
          Berikutnya
          <ChevronRight className="h-3.5 w-3.5" />
        </Button>
      </div>
    </div>
  )
}

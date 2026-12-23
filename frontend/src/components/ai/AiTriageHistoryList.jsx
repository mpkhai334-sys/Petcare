import { Eye, Sparkles, Trash2 } from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card, CardHeader } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { Pagination } from '@/components/ui/Pagination'
import { Spinner } from '@/components/ui/Spinner'
import { formatDateTime } from '@/lib/format'

const URGENCY_BADGE = {
  low: { label: 'Rendah', variant: 'emerald' },
  medium: { label: 'Sedang', variant: 'amber' },
  high: { label: 'Tinggi', variant: 'rose' },
  emergency: { label: 'Darurat', variant: 'rose' },
}

const DECISION_BADGE = {
  pending: { label: 'Menunggu', variant: 'slate' },
  accepted_booking: { label: 'Lanjut Booking', variant: 'teal' },
  consulted_chat: { label: 'Chat Klinik', variant: 'indigo' },
  dismissed: { label: 'Ditolak', variant: 'amber' },
}

export function AiTriageHistoryList({
  items,
  meta,
  isLoading,
  selectedId,
  onSelect,
  onDelete,
  onPageChange,
}) {
  return (
    <Card>
      <CardHeader
        title="Riwayat Analisis AI Anda"
        subtitle="Anda memiliki kendali penuh untuk meninjau ulang atau menghapus permanen riwayat analisis Anda."
      />
      {isLoading ? (
        <div className="flex justify-center py-10">
          <Spinner />
        </div>
      ) : items.length === 0 ? (
        <div className="p-6">
          <EmptyState
            icon={<Sparkles className="h-6 w-6" />}
            title="Belum Ada Riwayat Analisis AI"
            description="Kirim keluhan pertama Anda di formulir atas untuk mendapatkan rekomendasi layanan dan langkah awal."
          />
        </div>
      ) : (
        <div className="divide-y divide-slate-100">
          {items.map((item) => {
            const urgency = URGENCY_BADGE[item.urgency_level] || { label: item.urgency_level, variant: 'slate' }
            const decision = DECISION_BADGE[item.user_decision] || { label: item.user_decision, variant: 'slate' }
            const isSelected = selectedId === item.id

            return (
              <div
                key={item.id}
                className={`flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 transition ${
                  isSelected ? 'bg-teal-50/50' : 'hover:bg-slate-50/70'
                }`}
              >
                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-center gap-1.5">
                    <Badge variant={urgency.variant}>{urgency.label}</Badge>
                    <Badge variant={decision.variant}>{decision.label}</Badge>
                    <Badge variant={item.engine === 'gemini' ? 'indigo' : 'teal'}>
                      {item.engine === 'gemini' ? 'Gemini AI' : 'Local Rule Engine'}
                    </Badge>
                    <span className="text-[11px] text-slate-400">{formatDateTime(item.created_at)}</span>
                  </div>
                  <p className="mt-1.5 truncate text-sm font-semibold text-slate-900">
                    {item.pet?.name ? `[${item.pet.name}] ` : ''}
                    {item.symptoms}
                  </p>
                  <p className="mt-0.5 text-xs text-slate-500">
                    Saran: {item.recommended_service?.name || 'Pemeriksaan Umum'}
                    {item.recommended_doctor?.name ? ` • ${item.recommended_doctor.name}` : ''}
                  </p>
                </div>

                <div className="flex items-center gap-1.5">
                  <Button variant="outline" size="sm" onClick={() => onSelect(item)}>
                    <Eye className="h-3.5 w-3.5" />
                    Lihat
                  </Button>
                  <Button
                    variant="ghost"
                    size="sm"
                    aria-label="Hapus Riwayat"
                    className="text-rose-600 hover:bg-rose-50"
                    onClick={() => onDelete(item)}
                  >
                    <Trash2 className="h-3.5 w-3.5" />
                    Hapus Riwayat
                  </Button>
                </div>
              </div>
            )
          })}
        </div>
      )}
      <Pagination meta={meta} onPageChange={onPageChange} />
    </Card>
  )
}

import {
  AlertTriangle,
  CalendarClock,
  CheckCircle2,
  Cpu,
  MessageSquareText,
  Sparkles,
  Stethoscope,
  Syringe,
  XCircle,
} from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card, CardContent, CardHeader } from '@/components/ui/Card'
import { formatCurrency } from '@/lib/format'

const URGENCY_META = {
  low: { label: 'Prioritas Rendah', variant: 'emerald' },
  medium: { label: 'Prioritas Sedang', variant: 'amber' },
  high: { label: 'Prioritas Tinggi', variant: 'rose' },
  emergency: { label: 'Gawat Darurat', variant: 'rose' },
}

const SOURCE_LABELS = {
  profil_hewan: 'Profil Hewan Anonim',
  katalog_layanan: 'Katalog Layanan Aktif',
  jadwal_dokter: 'Jadwal Dokter Aktif',
  buku_vaksin: 'Buku Vaksin Digital',
}

const DECISION_LABELS = {
  pending: 'Menunggu Verifikasi Anda',
  accepted_booking: 'Diterima → Lanjut Booking',
  consulted_chat: 'Diverifikasi → Chat Dokter',
  dismissed: 'Ditolak / Diabaikan',
}

export function AiTriageResultCard({
  result,
  isUpdatingDecision,
  onAcceptBooking,
  onConsultChat,
  onDismiss,
}) {
  if (!result) return null

  const urgency = URGENCY_META[result.urgency_level] || { label: result.urgency_level, variant: 'slate' }
  const isGemini = result.engine === 'gemini'

  return (
    <Card className="border-teal-200/80">
      <CardHeader
        title="Hasil Analisis & Rekomendasi AI"
        subtitle={
          result.pet?.name
            ? `Untuk ${result.pet.name} • Keputusan: ${DECISION_LABELS[result.user_decision] || result.user_decision}`
            : `Keputusan: ${DECISION_LABELS[result.user_decision] || result.user_decision}`
        }
        action={
          <div className="flex flex-wrap items-center gap-1.5">
            <Badge variant={urgency.variant}>{urgency.label}</Badge>
            <Badge variant={isGemini ? 'indigo' : 'teal'}>
              {isGemini ? <Sparkles className="h-3 w-3" /> : <Cpu className="h-3 w-3" />}
              {isGemini ? 'Gemini AI' : 'Local Rule Engine'}
            </Badge>
          </div>
        }
      />

      <CardContent className="space-y-4">
        {result.urgency_level === 'emergency' ? (
          <div
            role="alert"
            className="flex items-start gap-2.5 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-900"
          >
            <AlertTriangle className="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
            <div>
              <p className="font-bold">Indikasi Gawat Darurat Terdeteksi</p>
              <p className="mt-0.5 text-xs">
                Segera bawa hewan peliharaan Anda ke klinik hewan terdekat dan hubungi staf melalui Chat Klinik atau
                telepon darurat.
              </p>
            </div>
          </div>
        ) : null}

        {result.vaccine_alert ? (
          <div className="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            <Syringe className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
            <p className="font-medium">{result.vaccine_alert}</p>
          </div>
        ) : null}

        <div>
          <p className="text-xs font-bold uppercase tracking-wider text-slate-500">Ringkasan Triase Awal</p>
          <p className="mt-1 text-sm leading-relaxed text-slate-800">{result.summary}</p>
        </div>

        <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
          <div className="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
            <p className="text-xs font-bold uppercase tracking-wider text-slate-500">Rekomendasi Layanan</p>
            {result.recommended_service ? (
              <div className="mt-1.5">
                <p className="text-sm font-bold text-slate-900">{result.recommended_service.name}</p>
                <p className="text-xs text-slate-600">
                  {result.recommended_service.category} • {result.recommended_service.duration_minutes} menit •{' '}
                  {formatCurrency(result.recommended_service.price)}
                </p>
              </div>
            ) : (
              <p className="mt-1.5 text-xs text-slate-500">Belum ada layanan aktif tersedia.</p>
            )}
          </div>

          <div className="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
            <p className="text-xs font-bold uppercase tracking-wider text-slate-500">Rekomendasi Dokter Hewan</p>
            {result.recommended_doctor ? (
              <div className="mt-1.5 flex items-center gap-2">
                <Stethoscope className="h-4 w-4 text-teal-600" />
                <div>
                  <p className="text-sm font-bold text-slate-900">{result.recommended_doctor.name}</p>
                  <p className="text-xs text-slate-600">
                    {result.recommended_doctor.specialization || 'Dokter Hewan Umum'}
                  </p>
                </div>
              </div>
            ) : (
              <p className="mt-1.5 text-xs text-slate-500">Belum ada dokter aktif tersedia.</p>
            )}
          </div>
        </div>

        <p className="text-xs text-slate-600">
          <span className="font-semibold text-slate-800">Alasan rekomendasi:</span> {result.recommendation_reason}
        </p>

        {result.care_tips?.length ? (
          <div>
            <p className="text-xs font-bold uppercase tracking-wider text-slate-500">Langkah Perawatan Awal Aman</p>
            <ul className="mt-1.5 space-y-1.5 text-sm text-slate-700">
              {result.care_tips.map((tip) => (
                <li key={tip} className="flex items-start gap-2">
                  <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-teal-600" />
                  <span>{tip}</span>
                </li>
              ))}
            </ul>
          </div>
        ) : null}

        <div className="flex flex-wrap items-center gap-1.5 border-t border-slate-100 pt-3">
          <span className="text-[11px] font-semibold text-slate-500">Sumber konteks:</span>
          {(result.sources_used ?? []).map((src) => (
            <Badge key={src} variant="slate">
              {SOURCE_LABELS[src] || src}
            </Badge>
          ))}
        </div>

        <div className="rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 text-xs text-amber-900">
          <span className="font-bold">Disclaimer Medis:</span> {result.disclaimer}
        </div>

        <div className="border-t border-slate-100 pt-3">
          <p className="mb-2.5 text-xs font-bold text-slate-700">
            Verifikasi & Keputusan Anda (Human Oversight):
          </p>
          <div className="flex flex-wrap gap-2">
            <Button
              size="sm"
              loading={isUpdatingDecision}
              onClick={() => onAcceptBooking(result)}
            >
              <CalendarClock className="h-4 w-4" />
              Terima & Lanjut Booking
            </Button>
            <Button
              variant="secondary"
              size="sm"
              loading={isUpdatingDecision}
              onClick={() => onConsultChat(result)}
            >
              <MessageSquareText className="h-4 w-4" />
              Konsultasi via Chat Klinik
            </Button>
            <Button
              variant="outline"
              size="sm"
              loading={isUpdatingDecision}
              onClick={() => onDismiss(result)}
            >
              <XCircle className="h-4 w-4" />
              Tolak / Abaikan Saran
            </Button>
          </div>
        </div>
      </CardContent>
    </Card>
  )
}

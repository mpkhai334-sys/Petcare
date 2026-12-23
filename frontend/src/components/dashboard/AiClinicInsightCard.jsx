import { useEffect, useRef } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Cpu, Lightbulb, RefreshCw, Sparkles, Syringe, TrendingUp } from 'lucide-react'
import { dashboardAiApi } from '@/api/ai'
import { extractApiError } from '@/api/client'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card, CardContent, CardHeader } from '@/components/ui/Card'
import { Spinner } from '@/components/ui/Spinner'

const PRIORITY_META = {
  high: { label: 'Prioritas Tinggi', variant: 'rose' },
  medium: { label: 'Prioritas Sedang', variant: 'amber' },
  low: { label: 'Prioritas Rendah', variant: 'emerald' },
}

export function AiClinicInsightCard({ filterParams, refreshNonce = 0 }) {
  const pendingRefreshRef = useRef(false)
  const lastRefreshNonceRef = useRef(refreshNonce)

  const insightQuery = useQuery({
    queryKey: ['dashboard', 'ai-insight', filterParams],
    queryFn: () => {
      const shouldForceRefresh = pendingRefreshRef.current
      pendingRefreshRef.current = false
      return dashboardAiApi.getClinicInsight({
        ...filterParams,
        ...(shouldForceRefresh ? { refresh: 1 } : {}),
      })
    },
  })

  const { refetch } = insightQuery

  useEffect(() => {
    if (refreshNonce !== lastRefreshNonceRef.current) {
      lastRefreshNonceRef.current = refreshNonce
      pendingRefreshRef.current = true
      refetch()
    }
  }, [refreshNonce, refetch])

  function handleManualRefresh() {
    pendingRefreshRef.current = true
    refetch()
  }

  const insight = insightQuery.data
  const isGemini = insight?.engine === 'gemini'

  return (
    <Card className="border-indigo-200/80 bg-gradient-to-br from-white via-white to-indigo-50/30">
      <CardHeader
        title="AI Clinic Insight"
        subtitle="Analisis otomatis pola kunjungan, booster vaksin, & saran operasional berbasis data database aktual."
        action={
          <div className="flex flex-wrap items-center gap-2">
            {insight ? (
              <Badge variant={isGemini ? 'indigo' : 'teal'}>
                {isGemini ? <Sparkles className="h-3 w-3" /> : <Cpu className="h-3 w-3" />}
                {isGemini ? 'Gemini AI' : 'Local Rule Engine'}
              </Badge>
            ) : null}
            <Button
              variant="outline"
              size="sm"
              loading={insightQuery.isFetching}
              onClick={handleManualRefresh}
            >
              <RefreshCw className="h-3.5 w-3.5" />
              Perbarui Insight
            </Button>
          </div>
        }
      />

      <CardContent>
        {insightQuery.isLoading ? (
          <div className="flex items-center justify-center gap-2 py-8 text-xs text-slate-500">
            <Spinner />
            <span>Menganalisis data operasional klinik...</span>
          </div>
        ) : insightQuery.isError ? (
          <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            <span>{extractApiError(insightQuery.error).message}</span>
            <Button variant="secondary" size="sm" onClick={() => insightQuery.refetch()}>
              Coba Lagi
            </Button>
          </div>
        ) : insight ? (
          <div className="space-y-4">
            <div className="rounded-xl border border-indigo-100 bg-indigo-50/50 px-4 py-3 text-sm leading-relaxed text-slate-800">
              {insight.executive_summary}
            </div>

            <div className="flex flex-wrap gap-2">
              <Badge variant="slate">
                <TrendingUp className="h-3 w-3" />
                Pertumbuhan MoM: {insight.metrics_snapshot?.growth_percent ?? 0}%
              </Badge>
              <Badge variant={(insight.metrics_snapshot?.overdue_vaccines ?? 0) > 0 ? 'rose' : 'emerald'}>
                <Syringe className="h-3 w-3" />
                Booster Terlambat: {insight.metrics_snapshot?.overdue_vaccines ?? 0}
              </Badge>
              <Badge variant="amber">
                <Syringe className="h-3 w-3" />
                Booster 7 Hari: {insight.metrics_snapshot?.upcoming_vaccines_7d ?? 0}
              </Badge>
            </div>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
              <div className="rounded-xl border border-slate-200/80 bg-white p-4">
                <p className="text-xs font-bold uppercase tracking-wider text-slate-500">Temuan Pola Data</p>
                <ul className="mt-2.5 space-y-2 text-sm text-slate-700">
                  {(insight.key_findings ?? []).map((finding) => (
                    <li key={finding} className="flex items-start gap-2">
                      <span className="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-teal-500" />
                      <span>{finding}</span>
                    </li>
                  ))}
                </ul>
              </div>

              <div className="rounded-xl border border-slate-200/80 bg-white p-4">
                <p className="text-xs font-bold uppercase tracking-wider text-slate-500">Rekomendasi Aksi</p>
                <div className="mt-2.5 space-y-2.5">
                  {(insight.recommended_actions ?? []).map((act) => {
                    const meta = PRIORITY_META[act.priority] || PRIORITY_META.medium
                    return (
                      <div key={act.title} className="rounded-lg border border-slate-100 bg-slate-50/70 p-2.5">
                        <div className="flex flex-wrap items-center justify-between gap-1.5">
                          <p className="flex items-center gap-1.5 text-xs font-bold text-slate-900">
                            <Lightbulb className="h-3.5 w-3.5 text-amber-500" />
                            {act.title}
                          </p>
                          <Badge variant={meta.variant}>{meta.label}</Badge>
                        </div>
                        <p className="mt-1 text-xs text-slate-600">{act.rationale}</p>
                      </div>
                    )
                  })}
                </div>
              </div>
            </div>

            <p className="text-[11px] text-slate-500">
              <span className="font-semibold text-slate-700">Transparansi & Human Oversight:</span> {insight.disclaimer}
            </p>
          </div>
        ) : null}
      </CardContent>
    </Card>
  )
}

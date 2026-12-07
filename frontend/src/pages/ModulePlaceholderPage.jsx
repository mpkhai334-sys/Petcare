import { ArrowLeft, Layers } from 'lucide-react'
import { Link } from 'react-router-dom'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card, CardContent, CardHeader } from '@/components/ui/Card'
import { PageHeader } from '@/components/ui/PageHeader'

export function ModulePlaceholderPage({ title, description, endpoints = [], roleNote }) {
  return (
    <div className="space-y-6">
      <PageHeader
        title={title}
        subtitle={description}
        badge={<Badge variant="indigo">UI Lengkap: Fase 10</Badge>}
        actions={
          <Link to="/">
            <Button variant="outline" size="sm">
              <ArrowLeft className="h-3.5 w-3.5" />
              Kembali ke Dashboard
            </Button>
          </Link>
        }
      />

      <Card>
        <CardHeader
          title="Kesiapan Integrasi Backend (Fase 3–8)"
          subtitle="Client API Axios, TanStack Query, autentikasi Sanctum, dan guard role untuk modul ini sudah terkonfigurasi."
        />
        <CardContent className="space-y-4">
          <div className="flex items-start gap-3 rounded-2xl border border-teal-200/80 bg-teal-50/50 p-4">
            <Layers className="mt-0.5 h-5 w-5 shrink-0 text-teal-600" />
            <div className="text-sm text-teal-900">
              <p className="font-bold">Siap Dikembangkan di Fase 10</p>
              <p className="mt-0.5 text-xs text-teal-800">
                {roleNote || 'Halaman ini dapat diakses oleh Admin dan Dokter sesuai aturan RBAC backend.'}
              </p>
            </div>
          </div>

          {endpoints.length > 0 ? (
            <div>
              <p className="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                Endpoint API Terhubung
              </p>
              <ul className="space-y-1.5">
                {endpoints.map((endpoint) => (
                  <li
                    key={endpoint}
                    className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-xs text-slate-700"
                  >
                    {endpoint}
                  </li>
                ))}
              </ul>
            </div>
          ) : null}
        </CardContent>
      </Card>
    </div>
  )
}

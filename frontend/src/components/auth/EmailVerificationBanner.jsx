import { useState } from 'react'
import { CheckCircle2, MailWarning, Send } from 'lucide-react'
import { authApi } from '@/api/auth'
import { extractApiError } from '@/api/client'
import { Button } from '@/components/ui/Button'
import { useAuth } from '@/hooks/useAuth'
import { useToast } from '@/hooks/useToast'

export function EmailVerificationBanner() {
  const { user } = useAuth()
  const toast = useToast()
  const [sending, setSending] = useState(false)
  const [sent, setSent] = useState(false)

  if (!user || user.is_email_verified || user.is_demo) {
    return null
  }

  async function handleSend() {
    if (sending) return
    setSending(true)
    try {
      const res = await authApi.resendVerificationEmail()
      setSent(true)
      toast.success('Email verifikasi terkirim', res?.message || 'Silakan cek kotak masuk atau folder spam Anda.')
    } catch (error) {
      const parsed = extractApiError(error, 'Gagal mengirim email verifikasi. Coba lagi beberapa saat.')
      toast.error('Gagal mengirim email', parsed.message)
    } finally {
      setSending(false)
    }
  }

  return (
    <div
      role="status"
      className="mb-5 flex flex-col justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/90 px-4 py-3 text-sm text-amber-950 sm:flex-row sm:items-center"
    >
      <div className="flex items-start gap-2.5">
        <MailWarning className="mt-0.5 h-4.5 w-4.5 shrink-0 text-amber-600" />
        <p className="leading-snug">
          Email <strong className="font-semibold">{user.email}</strong> belum terverifikasi. Verifikasi sekarang
          agar fitur <strong>Lupa Kata Sandi</strong> aktif untuk akun Anda.
        </p>
      </div>

      <Button
        type="button"
        size="sm"
        variant={sent ? 'outline' : 'primary'}
        loading={sending}
        disabled={sending || sent}
        onClick={handleSend}
        className="shrink-0"
      >
        {sent ? (
          <>
            <CheckCircle2 className="h-3.5 w-3.5" />
            Email Terkirim
          </>
        ) : (
          <>
            <Send className="h-3.5 w-3.5" />
            Kirim Verifikasi
          </>
        )}
      </Button>
    </div>
  )
}

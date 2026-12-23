import { zodResolver } from '@hookform/resolvers/zod'
import { ShieldCheck, Sparkles } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { Button } from '@/components/ui/Button'
import { Card, CardContent, CardHeader } from '@/components/ui/Card'
import { Input } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { Textarea } from '@/components/ui/Textarea'

const QUICK_PROMPTS = [
  {
    label: 'Kucing muntah 2x & lemas',
    symptoms: 'Kucing saya muntah 2x sejak pagi, terlihat lemas, dan belum mau makan.',
    duration_days: '1',
  },
  {
    label: 'Anjing gatal & garuk telinga',
    symptoms: 'Anjing sering menggaruk telinga, kulit tampak kemerahan, dan bulu mulai rontok.',
    duration_days: '3',
  },
  {
    label: 'Cek rutin & jadwal vaksinasi',
    symptoms: 'Ingin menjadwalkan pemeriksaan kesehatan rutin dan mengecek kebutuhan vaksin booster.',
    duration_days: '0',
  },
]

const triageSchema = z.object({
  pet_id: z.string().optional(),
  duration_days: z
    .string()
    .optional()
    .refine(
      (val) => !val || (/^\d+$/.test(val) && Number(val) >= 0 && Number(val) <= 365),
      'Durasi harus berupa angka 0–365 hari.',
    ),
  symptoms: z
    .string()
    .trim()
    .min(10, 'Jelaskan keluhan minimal 10 karakter agar analisis lebih akurat.')
    .max(1000, 'Keluhan maksimal 1000 karakter.'),
  consent_accepted: z.boolean().refine((val) => val === true, {
    message: 'Anda wajib menyetujui pemberitahuan privasi dan batas non-diagnosis AI.',
  }),
})

export function AiTriageForm({ pets, isSubmitting, onSubmitTriage }) {
  const {
    register,
    handleSubmit,
    setValue,
    setError,
    formState: { errors },
  } = useForm({
    resolver: zodResolver(triageSchema),
    defaultValues: {
      pet_id: pets[0]?.id ? String(pets[0].id) : '',
      duration_days: '',
      symptoms: '',
      consent_accepted: false,
    },
  })

  function applyQuickPrompt(preset) {
    setValue('symptoms', preset.symptoms, { shouldValidate: true })
    setValue('duration_days', preset.duration_days, { shouldValidate: true })
  }

  function handleFormSubmit(values) {
    onSubmitTriage(
      {
        pet_id: values.pet_id ? Number(values.pet_id) : null,
        duration_days: values.duration_days !== '' ? Number(values.duration_days) : null,
        symptoms: values.symptoms.trim(),
        consent_accepted: values.consent_accepted,
      },
      setError,
    )
  }

  return (
    <Card>
      <CardHeader
        title="Form Triase Gejala & Rekomendasi Layanan"
        subtitle="Ceritakan keluhan hewan Anda untuk mendapatkan prioritas urgensi, langkah awal aman, dan rekomendasi layanan klinik."
      />
      <CardContent>
        <div className="mb-4">
          <p className="mb-2 text-xs font-semibold text-slate-500">Contoh pertanyaan cepat:</p>
          <div className="flex flex-wrap gap-2">
            {QUICK_PROMPTS.map((preset) => (
              <button
                key={preset.label}
                type="button"
                onClick={() => applyQuickPrompt(preset)}
                className="rounded-full border border-teal-200 bg-teal-50/70 px-3 py-1 text-xs font-semibold text-teal-700 transition hover:bg-teal-100"
              >
                {preset.label}
              </button>
            ))}
          </div>
        </div>

        <form onSubmit={handleSubmit(handleFormSubmit)} className="space-y-4" noValidate>
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Select label="Pilih Hewan (Opsional)" error={errors.pet_id?.message} {...register('pet_id')}>
              <option value="">-- Tanpa memilih hewan spesifik --</option>
              {pets.map((pet) => (
                <option key={pet.id} value={pet.id}>
                  {pet.name} ({pet.species === 'dog' ? 'Anjing' : pet.species === 'cat' ? 'Kucing' : 'Lainnya'})
                </option>
              ))}
            </Select>
            <Input
              label="Lama Gejala (Hari, Opsional)"
              type="number"
              min="0"
              max="365"
              placeholder="Mis. 2"
              error={errors.duration_days?.message}
              {...register('duration_days')}
            />
          </div>

          <Textarea
            label="Keluhan / Gejala Hewan"
            rows={4}
            placeholder="Jelaskan gejala yang terlihat, perubahan nafsu makan, perilaku, atau kebutuhan pemeriksaan..."
            error={errors.symptoms?.message}
            {...register('symptoms')}
          />

          <div className="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-600">
            <div className="flex items-start gap-2">
              <ShieldCheck className="mt-0.5 h-4 w-4 shrink-0 text-teal-600" />
              <p>
                <span className="font-semibold text-slate-800">Privasi & Data Minimum:</span> Nama, email, nomor
                telepon, dan alamat Anda <span className="font-semibold">tidak pernah</span> dikirim ke layanan AI
                eksternal. Hanya profil klinis anonim hewan dan keluhan yang diproses.
              </p>
            </div>
            <label className="mt-3 flex cursor-pointer items-start gap-2.5 text-slate-800">
              <input
                type="checkbox"
                className="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                {...register('consent_accepted')}
              />
              <span>
                Saya memahami hasil AI ini <span className="font-semibold">bukan diagnosis medis</span> dan keputusan
                akhir tetap berada pada saya bersama dokter hewan.
              </span>
            </label>
            {errors.consent_accepted?.message ? (
              <p className="mt-1.5 font-medium text-rose-600">{errors.consent_accepted.message}</p>
            ) : null}
          </div>

          <div className="flex justify-end">
            <Button type="submit" loading={isSubmitting}>
              <Sparkles className="h-4 w-4" />
              Analisis Gejala dengan AI
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  )
}

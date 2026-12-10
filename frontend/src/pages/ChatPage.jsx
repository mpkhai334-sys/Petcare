import { useEffect, useRef, useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import {
  CheckCheck,
  Lock,
  MessageSquareText,
  Paperclip,
  Plus,
  Search,
  Send,
  Trash2,
  Unlock,
  X,
} from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { chatApi } from '@/api/chat'
import { extractApiError, openProtectedFile } from '@/api/client'
import { doctorsApi, ownersApi } from '@/api/masterData'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { ConfirmDialog } from '@/components/ui/ConfirmDialog'
import { EmptyState } from '@/components/ui/EmptyState'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { PageHeader } from '@/components/ui/PageHeader'
import { Pagination } from '@/components/ui/Pagination'
import { QueryErrorState } from '@/components/ui/QueryErrorState'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { Textarea } from '@/components/ui/Textarea'
import { useAuth } from '@/hooks/useAuth'
import { useToast } from '@/hooks/useToast'
import { getEchoClient } from '@/lib/echo'
import { formatDateTime, validateAttachmentFile } from '@/lib/format'

const createConvSchema = z.object({
  owner_id: z.string().min(1, 'Pemilik hewan wajib dipilih.'),
  doctor_id: z.string().optional(),
  subject: z.string().max(255).optional(),
  initial_message: z.string().max(5000).optional(),
})

function CreateConversationModal({ isOpen, onClose, owners, doctors, isDoctor, currentUser, onCreated }) {
  const queryClient = useQueryClient()
  const toast = useToast()

  const {
    register,
    handleSubmit,
    reset,
    setError,
    formState: { errors },
  } = useForm({
    resolver: zodResolver(createConvSchema),
    defaultValues: { owner_id: '', doctor_id: '', subject: '', initial_message: '' },
  })

  useEffect(() => {
    if (isOpen) {
      reset({
        owner_id: '',
        doctor_id: isDoctor ? String(currentUser?.id || '') : '',
        subject: '',
        initial_message: '',
      })
    }
  }, [isOpen, isDoctor, currentUser, reset])

  const mutation = useMutation({
    mutationFn: (payload) => chatApi.createConversation(payload),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['conversations'] })
      toast.success(res?.message || 'Percakapan dibuat.')
      onCreated?.(res?.data?.id)
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal membuat percakapan', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        setError(field, { type: 'server', message: msg })
      }
    },
  })

  function onSubmit(values) {
    mutation.mutate({
      owner_id: Number(values.owner_id),
      doctor_id: values.doctor_id ? Number(values.doctor_id) : null,
      subject: values.subject?.trim() ? values.subject.trim() : null,
      initial_message: values.initial_message?.trim() ? values.initial_message.trim() : undefined,
    })
  }

  return (
    <Modal isOpen={isOpen} onClose={onClose} preventClose={mutation.isPending} title="Mulai Percakapan Konsultasi">
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        <Select label="Pemilik Hewan" error={errors.owner_id?.message} {...register('owner_id')}>
          <option value="">-- Pilih Pemilik --</option>
          {owners.map((o) => (
            <option key={o.id} value={o.id}>
              {o.name} ({o.phone})
            </option>
          ))}
        </Select>

        {isDoctor ? (
          <div className="space-y-1.5">
            <label className="block text-sm font-semibold text-slate-700">Dokter Penanggung Jawab</label>
            <input type="hidden" {...register('doctor_id')} />
            <div className="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-700">
              {currentUser?.name || 'Dokter Aktif'}
            </div>
          </div>
        ) : (
          <Select
            label="Dokter Penanggung Jawab (Opsional)"
            error={errors.doctor_id?.message}
            {...register('doctor_id')}
          >
            <option value="">-- Belum Ditugaskan --</option>
            {doctors.map((d) => (
              <option key={d.id} value={d.id}>
                {d.name}
              </option>
            ))}
          </Select>
        )}

        <Input label="Subjek / Topik" placeholder="Mis. Konsultasi pasca vaksin" error={errors.subject?.message} {...register('subject')} />
        <Textarea label="Pesan Awal (Opsional)" rows={3} error={errors.initial_message?.message} {...register('initial_message')} />

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            Buat Percakapan
          </Button>
        </div>
      </form>
    </Modal>
  )
}

export function ChatPage() {
  const { user, token, isAdmin, isDoctor } = useAuth()
  const toast = useToast()
  const queryClient = useQueryClient()

  const [search, setSearch] = useState('')
  const [statusFilter, setStatusFilter] = useState('')
  const [page, setPage] = useState(1)
  const [selectedId, setSelectedId] = useState(null)
  const [messageText, setMessageText] = useState('')
  const [attachment, setAttachment] = useState(null)
  const fileInputRef = useRef(null)
  const [createOpen, setCreateOpen] = useState(false)
  const [deleteOpen, setDeleteOpen] = useState(false)

  const resetAttachmentInput = () => {
    setAttachment(null)
    if (fileInputRef.current) {
      fileInputRef.current.value = ''
    }
  }

  const conversationsQuery = useQuery({
    queryKey: ['conversations', { search, status: statusFilter, page }],
    queryFn: () =>
      chatApi.listConversations({
        search: search || undefined,
        status: statusFilter || undefined,
        page,
        per_page: 20,
      }),
  })

  const detailQuery = useQuery({
    queryKey: ['conversation-detail', selectedId],
    queryFn: () => chatApi.getConversation(selectedId),
    enabled: Boolean(selectedId),
  })

  const ownersQuery = useQuery({
    queryKey: ['owners', 'dropdown'],
    queryFn: () => ownersApi.list({ per_page: 100 }),
  })

  const doctorsQuery = useQuery({
    queryKey: ['doctors', 'active'],
    queryFn: () => doctorsApi.list({ is_active: 1, per_page: 100 }),
    enabled: isAdmin,
  })

  const selectedIdRef = useRef(selectedId)
  const messagesEndRef = useRef(null)

  useEffect(() => {
    selectedIdRef.current = selectedId
  }, [selectedId])

  const handleSelectConversation = (id) => {
    setSelectedId(id)
    setMessageText('')
    resetAttachmentInput()
  }

  // Subscribe actor-scoped inbox channels (drives both inbox & active thread without eavesdropping)
  useEffect(() => {
    if (!token || !user?.id) return undefined

    let echo = null
    const inboxChannels = isAdmin
      ? ['clinic.conversations']
      : [`doctors.${user.id}.conversations`, 'clinic.conversations.unassigned']

    try {
      echo = getEchoClient(token)
      inboxChannels.forEach((channelName) => {
        const ch = echo?.private(channelName)
        ch?.listen('.message.sent', (event) => {
          queryClient.invalidateQueries({ queryKey: ['conversations'] })
          const activeId = selectedIdRef.current
          if (activeId && Number(event?.conversation_id) === Number(activeId)) {
            queryClient.invalidateQueries({ queryKey: ['conversation-detail', activeId] })
          }
        })
        ch?.listen('.conversation.updated', (event) => {
          queryClient.invalidateQueries({ queryKey: ['conversations'] })
          const activeId = selectedIdRef.current
          const eventConvId = event?.conversation?.id ?? event?.conversation_id
          if (!activeId || Number(eventConvId) !== Number(activeId)) {
            return
          }

          if (event?.action === 'deleted') {
            setDeleteOpen(false)
            setSelectedId((prev) => (prev === activeId ? null : prev))
            setMessageText('')
            resetAttachmentInput()
            return
          }

          if (
            !isAdmin &&
            event?.action === 'doctor_assigned' &&
            event?.conversation?.doctor_id != null &&
            Number(event.conversation.doctor_id) !== Number(user.id)
          ) {
            setSelectedId((prev) => (prev === activeId ? null : prev))
            setMessageText('')
            resetAttachmentInput()
            toast.info('Percakapan dialihkan', 'Percakapan ini telah ditugaskan ke dokter lain.')
            return
          }

          queryClient.invalidateQueries({ queryKey: ['conversation-detail', activeId] })
        })
      })
    } catch {
      // Tetap bekerja normal via REST mutasi jika Reverb belum dijalankan
    }

    return () => {
      try {
        inboxChannels.forEach((channelName) => echo?.leave(channelName))
      } catch {
        // Abaikan error saat meninggalkan channel
      }
    }
  }, [token, user?.id, isAdmin, queryClient, toast])

  const sendMutation = useMutation({
    mutationFn: ({ id, body, file }) => chatApi.sendMessage(id, { body, attachment: file }),
    onSuccess: (_, vars) => {
      if (selectedIdRef.current === vars.id) {
        setMessageText('')
        resetAttachmentInput()
      }
      queryClient.invalidateQueries({ queryKey: ['conversation-detail', vars.id] })
      queryClient.invalidateQueries({ queryKey: ['conversations'] })
    },
    onError: (err) => toast.error('Gagal mengirim pesan', extractApiError(err).message),
  })

  const readMutation = useMutation({
    mutationFn: (id) => chatApi.markAsRead(id),
    onSuccess: (_, id) => {
      queryClient.invalidateQueries({ queryKey: ['conversation-detail', id] })
      queryClient.invalidateQueries({ queryKey: ['conversations'] })
      toast.success('Pesan ditandai sudah dibaca.')
    },
    onError: (err) => toast.error('Gagal menandai pesan terbaca', extractApiError(err).message),
  })

  const statusMutation = useMutation({
    mutationFn: ({ id, status }) => chatApi.updateStatus(id, status),
    onSuccess: (_, vars) => {
      queryClient.invalidateQueries({ queryKey: ['conversation-detail', vars.id] })
      queryClient.invalidateQueries({ queryKey: ['conversations'] })
      toast.success('Status percakapan diperbarui.')
    },
    onError: (err) => toast.error('Gagal memperbarui status percakapan', extractApiError(err).message),
  })

  const assignMutation = useMutation({
    mutationFn: ({ id, doctorId }) => chatApi.assignDoctor(id, doctorId),
    onSuccess: (_, vars) => {
      queryClient.invalidateQueries({ queryKey: ['conversation-detail', vars.id] })
      queryClient.invalidateQueries({ queryKey: ['conversations'] })
      toast.success('Dokter penanggung jawab diperbarui.')
    },
    onError: (err) => toast.error('Gagal menugaskan dokter', extractApiError(err).message),
  })

  const deleteMutation = useMutation({
    mutationFn: (id) => chatApi.deleteConversation(id),
    onSuccess: () => {
      if (conversations.length <= 1 && page > 1) {
        setPage((p) => Math.max(1, p - 1))
      }
      setDeleteOpen(false)
      setSelectedId(null)
      setMessageText('')
      resetAttachmentInput()
      queryClient.invalidateQueries({ queryKey: ['conversations'] })
      toast.success('Percakapan dihapus.')
    },
    onError: (err) => toast.error('Gagal menghapus percakapan', extractApiError(err).message),
  })

  const conversations = conversationsQuery.data?.data ?? []
  const meta = conversationsQuery.data?.meta
  const activeConversation = detailQuery.data
  const doctors = doctorsQuery.data?.data ?? []
  const lastMessageId = activeConversation?.messages?.at(-1)?.id ?? null
  const canToggleStatus =
    isAdmin || (isDoctor && activeConversation?.doctor_id != null && Number(activeConversation.doctor_id) === Number(user?.id))
  const assignedDoctorMissingFromActiveList =
    !doctorsQuery.isLoading &&
    Boolean(activeConversation?.doctor?.id) &&
    !doctors.some((d) => Number(d.id) === Number(activeConversation.doctor.id))

  useEffect(() => {
    if (lastMessageId !== null) {
      messagesEndRef.current?.scrollIntoView?.({ behavior: 'smooth' })
    }
  }, [selectedId, lastMessageId])

  function handleAttachmentChange(event) {
    const file = event.target.files?.[0] || null
    if (!file) {
      setAttachment(null)
      return
    }
    const validationError = validateAttachmentFile(file)
    if (validationError) {
      toast.error('Lampiran tidak valid', validationError)
      event.target.value = ''
      setAttachment(null)
      return
    }
    setAttachment(file)
  }

  function handleSendSubmit(event) {
    event.preventDefault()
    if (!selectedId || sendMutation.isPending) return
    const trimmedBody = messageText.trim()
    if (!trimmedBody && !attachment) return
    if (trimmedBody.length > 5000) {
      toast.error('Pesan terlalu panjang', 'Pesan maksimal 5000 karakter.')
      return
    }

    sendMutation.mutate({
      id: selectedId,
      body: trimmedBody,
      file: attachment,
    })
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Chat Konsultasi Realtime"
        subtitle="Inbox konsultasi terisolasi sesuai peran staf/dokter, terhubung ke Laravel Reverb."
        actions={
          <Button size="sm" onClick={() => setCreateOpen(true)}>
            <Plus className="h-4 w-4" />
            Percakapan Baru
          </Button>
        }
      />

      <div className="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {/* Left Conversation List */}
        <Card className="flex flex-col overflow-hidden lg:col-span-4">
          <div className="space-y-2.5 border-b border-slate-100 p-3.5">
            <Input
              aria-label="Cari percakapan"
              placeholder="Cari pemilik, topik, isi pesan..."
              value={search}
              onChange={(e) => {
                setSearch(e.target.value)
                setPage(1)
              }}
              leftIcon={<Search className="h-4 w-4" />}
            />
            <Select
              aria-label="Filter status percakapan"
              value={statusFilter}
              onChange={(e) => {
                setStatusFilter(e.target.value)
                setPage(1)
              }}
            >
              <option value="">Semua Status</option>
              <option value="open">Open</option>
              <option value="closed">Closed</option>
            </Select>
          </div>

          <div className="max-h-[540px] flex-1 divide-y divide-slate-100 overflow-y-auto">
            {conversationsQuery.isLoading ? (
              <div className="flex justify-center py-10">
                <Spinner />
              </div>
            ) : conversationsQuery.isError ? (
              <div className="p-4">
                <QueryErrorState
                  compact
                  error={conversationsQuery.error}
                  title="Gagal memuat inbox"
                  onRetry={() => conversationsQuery.refetch()}
                />
              </div>
            ) : conversations.length === 0 ? (
              <p className="p-6 text-center text-xs text-slate-500">Belum ada percakapan.</p>
            ) : (
              conversations.map((conv) => {
                const isSelected = conv.id === selectedId
                return (
                  <button
                    key={conv.id}
                    type="button"
                    onClick={() => handleSelectConversation(conv.id)}
                    className={`w-full px-4 py-3.5 text-left transition ${
                      isSelected ? 'bg-teal-50/70' : 'hover:bg-slate-50'
                    }`}
                  >
                    <div className="flex items-center justify-between gap-2">
                      <p className="truncate text-sm font-bold text-slate-900">
                        {conv.owner?.name || `Owner #${conv.owner_id}`}
                      </p>
                      <div className="flex items-center gap-1.5">
                        {conv.unread_count > 0 ? <Badge variant="indigo">{conv.unread_count}</Badge> : null}
                        <Badge variant={conv.status === 'open' ? 'emerald' : 'slate'}>
                          {conv.status}
                        </Badge>
                      </div>
                    </div>
                    <p className="mt-0.5 truncate text-xs font-medium text-slate-700">
                      {conv.subject || 'Konsultasi Umum'}
                    </p>
                    <p className="mt-1 truncate text-xs text-slate-500">
                      {conv.latest_message?.body ||
                        (conv.latest_message?.attachment_url ? '[Lampiran]' : 'Belum ada pesan')}
                    </p>
                  </button>
                )
              })
            )}
          </div>
          <Pagination compact meta={meta} onPageChange={setPage} />
        </Card>

        {/* Right Conversation Detail */}
        <Card className="flex min-h-[540px] flex-col overflow-hidden lg:col-span-8">
          {!selectedId ? (
            <div className="flex flex-1 items-center justify-center p-6">
              <EmptyState
                icon={<MessageSquareText className="h-6 w-6" />}
                title="Pilih Percakapan"
                description="Pilih percakapan di daftar sebelah kiri atau buat percakapan konsultasi baru."
              />
            </div>
          ) : detailQuery.isLoading ? (
            <div className="flex flex-1 items-center justify-center">
              <Spinner />
            </div>
          ) : detailQuery.isError ? (
            <div className="flex flex-1 items-center justify-center p-6">
              <QueryErrorState
                error={detailQuery.error}
                title="Gagal memuat percakapan"
                onRetry={() => detailQuery.refetch()}
              />
            </div>
          ) : activeConversation ? (
            <>
              {/* Header */}
              <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5">
                <div>
                  <div className="flex items-center gap-2">
                    <h3 className="text-sm font-bold text-slate-900">
                      {activeConversation.owner?.name || '-'}
                    </h3>
                    <Badge variant={activeConversation.status === 'open' ? 'emerald' : 'slate'}>
                      {activeConversation.status}
                    </Badge>
                  </div>
                  <p className="text-xs text-slate-500">
                    {activeConversation.subject || 'Tanpa Subjek'} • Dokter:{' '}
                    {activeConversation.doctor?.name || 'Belum ditugaskan'}
                  </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                  {isAdmin ? (
                    <select
                      value={activeConversation.doctor_id ? String(activeConversation.doctor_id) : ''}
                      disabled={assignMutation.isPending}
                      onChange={(e) =>
                        assignMutation.mutate({
                          id: activeConversation.id,
                          doctorId: e.target.value ? Number(e.target.value) : null,
                        })
                      }
                      aria-label="Tetapkan dokter penanggung jawab"
                      className="h-8 rounded-lg border border-slate-200 bg-white px-2 text-xs text-slate-700 disabled:opacity-60"
                    >
                      <option value="">Unassigned</option>
                      {assignedDoctorMissingFromActiveList ? (
                        <option value={activeConversation.doctor.id} disabled>
                          {activeConversation.doctor.name} (Nonaktif)
                        </option>
                      ) : null}
                      {doctors.map((d) => (
                        <option key={d.id} value={d.id}>
                          {d.name}
                        </option>
                      ))}
                    </select>
                  ) : null}

                  {activeConversation.unread_count > 0 ? (
                    <Button
                      variant="outline"
                      size="sm"
                      loading={readMutation.isPending}
                      onClick={() => readMutation.mutate(activeConversation.id)}
                    >
                      <CheckCheck className="h-3.5 w-3.5" />
                      Tandai Dibaca
                    </Button>
                  ) : null}

                  {canToggleStatus ? (
                    <Button
                      variant="outline"
                      size="sm"
                      loading={statusMutation.isPending}
                      onClick={() =>
                        statusMutation.mutate({
                          id: activeConversation.id,
                          status: activeConversation.status === 'open' ? 'closed' : 'open',
                        })
                      }
                    >
                      {activeConversation.status === 'open' ? (
                        <>
                          <Lock className="h-3.5 w-3.5" /> Tutup
                        </>
                      ) : (
                        <>
                          <Unlock className="h-3.5 w-3.5" /> Buka Lagi
                        </>
                      )}
                    </Button>
                  ) : null}

                  {isAdmin ? (
                    <Button
                      variant="ghost"
                      size="sm"
                      aria-label="Hapus percakapan"
                      className="text-rose-600 hover:bg-rose-50"
                      onClick={() => setDeleteOpen(true)}
                    >
                      <Trash2 className="h-3.5 w-3.5" />
                    </Button>
                  ) : null}
                </div>
              </div>

              {/* Messages */}
              <div className="flex-1 space-y-3 overflow-y-auto bg-slate-50/50 p-5">
                {(activeConversation.messages ?? []).length === 0 ? (
                  <p className="py-10 text-center text-xs text-slate-400">Belum ada pesan di percakapan ini.</p>
                ) : (
                  (activeConversation.messages ?? []).map((msg) => {
                    const isStaff = msg.sender_type === 'staff'
                    return (
                      <div key={msg.id} className={`flex ${isStaff ? 'justify-end' : 'justify-start'}`}>
                        <div
                          className={`max-w-[78%] rounded-2xl px-4 py-2.5 text-sm shadow-xs ${
                            isStaff
                              ? 'teal-gradient text-white'
                              : 'border border-slate-200 bg-white text-slate-800'
                          }`}
                        >
                          <p
                            className={`mb-0.5 text-[11px] font-semibold ${
                              isStaff ? 'text-teal-100' : 'text-slate-500'
                            }`}
                          >
                            {isStaff ? msg.sender?.name || 'Staf Klinik' : activeConversation.owner?.name || 'Pemilik'}
                          </p>
                          {msg.body ? <p className="whitespace-pre-wrap leading-relaxed">{msg.body}</p> : null}
                          {msg.attachment_url ? (
                            <button
                              type="button"
                              onClick={async () => {
                                try {
                                  await openProtectedFile(msg.attachment_url)
                                } catch (err) {
                                  toast.error('Gagal membuka lampiran', extractApiError(err).message)
                                }
                              }}
                              className={`mt-1.5 inline-flex items-center gap-1 text-xs underline ${
                                isStaff ? 'text-white' : 'text-teal-700'
                              }`}
                            >
                              <Paperclip className="h-3 w-3" />
                              Lihat Lampiran
                            </button>
                          ) : null}
                          <p
                            className={`mt-1 text-[10px] ${
                              isStaff ? 'text-teal-100/80' : 'text-slate-400'
                            }`}
                          >
                            {formatDateTime(msg.created_at)}
                          </p>
                        </div>
                      </div>
                    )
                  })
                )}
                <div ref={messagesEndRef} />
              </div>

              {/* Composer */}
              <form onSubmit={handleSendSubmit} className="border-t border-slate-100 bg-white p-3.5">
                {activeConversation.status === 'closed' ? (
                  <p className="text-center text-xs font-medium text-slate-500">
                    Percakapan berstatus closed. Buka lagi untuk mengirim pesan baru.
                  </p>
                ) : (
                  <div className="space-y-2">
                    {attachment ? (
                      <div className="flex items-center justify-between rounded-xl border border-teal-100 bg-teal-50/70 px-3 py-1.5 text-xs text-teal-800">
                        <span className="truncate font-medium">Lampiran: {attachment.name}</span>
                        <button
                          type="button"
                          onClick={resetAttachmentInput}
                          aria-label="Hapus lampiran"
                          className="ml-2 rounded-lg p-0.5 text-teal-700 hover:bg-teal-100"
                        >
                          <X className="h-3.5 w-3.5" />
                        </button>
                      </div>
                    ) : null}
                    <div className="flex flex-wrap items-center gap-2">
                      <label className="cursor-pointer rounded-xl border border-slate-200 p-2.5 text-slate-500 hover:bg-slate-50 focus-within:ring-2 focus-within:ring-teal-500">
                        <Paperclip className="h-4 w-4" aria-hidden="true" />
                        <span className="sr-only">Lampirkan file</span>
                        <input
                          ref={fileInputRef}
                          type="file"
                          accept=".jpg,.jpeg,.png,.pdf"
                          className="sr-only"
                          onChange={handleAttachmentChange}
                        />
                      </label>
                      <input
                        type="text"
                        aria-label="Tulis balasan konsultasi"
                        maxLength={5000}
                        value={messageText}
                        onChange={(e) => setMessageText(e.target.value)}
                        placeholder={attachment ? `Lampiran: ${attachment.name}` : 'Tulis balasan konsultasi...'}
                        className="h-10 flex-1 rounded-xl border border-slate-200 px-3.5 text-sm focus:border-teal-500 focus:outline-none"
                      />
                      <Button type="submit" size="md" loading={sendMutation.isPending}>
                        <Send className="h-4 w-4" />
                        Kirim
                      </Button>
                    </div>
                  </div>
                )}
              </form>
            </>
          ) : null}
        </Card>
      </div>

      <CreateConversationModal
        isOpen={createOpen}
        onClose={() => setCreateOpen(false)}
        owners={ownersQuery.data?.data ?? []}
        doctors={doctors}
        isDoctor={isDoctor}
        currentUser={user}
        onCreated={(id) => id && handleSelectConversation(id)}
      />

      <ConfirmDialog
        isOpen={deleteOpen}
        onClose={() => setDeleteOpen(false)}
        loading={deleteMutation.isPending}
        title="Hapus Percakapan?"
        description="Seluruh riwayat pesan dan lampiran di dalam percakapan ini akan dihapus permanen."
        confirmText="Ya, Hapus"
        onConfirm={() => {
          if (activeConversation?.id) {
            deleteMutation.mutate(activeConversation.id)
          }
        }}
      />
    </div>
  )
}

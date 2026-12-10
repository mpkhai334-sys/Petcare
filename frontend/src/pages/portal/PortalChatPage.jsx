import { useEffect, useRef, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { MessageSquareText, Paperclip, Plus, Send } from 'lucide-react'
import { extractApiError, openProtectedFile } from '@/api/client'
import { portalApi } from '@/api/portal'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { PageHeader } from '@/components/ui/PageHeader'
import { QueryErrorState } from '@/components/ui/QueryErrorState'
import { Spinner } from '@/components/ui/Spinner'
import { Textarea } from '@/components/ui/Textarea'
import { useAuth } from '@/hooks/useAuth'
import { useToast } from '@/hooks/useToast'
import { getEchoClient } from '@/lib/echo'
import { formatDateTime } from '@/lib/format'

export function PortalChatPage() {
  const { user, token } = useAuth()
  const toast = useToast()
  const queryClient = useQueryClient()

  const [selectedId, setSelectedId] = useState(null)
  const [messageText, setMessageText] = useState('')
  const [attachment, setAttachment] = useState(null)
  const fileInputRef = useRef(null)

  const [createOpen, setCreateOpen] = useState(false)
  const [newSubject, setNewSubject] = useState('')
  const [newMessage, setNewMessage] = useState('')

  const conversationsQuery = useQuery({
    queryKey: ['portal-conversations'],
    queryFn: () => portalApi.listConversations({ per_page: 50 }),
  })

  const detailQuery = useQuery({
    queryKey: ['portal-conversation-detail', selectedId],
    queryFn: () => portalApi.getConversation(selectedId),
    enabled: Boolean(selectedId),
  })

  // Subscribe owner inbox channel
  useEffect(() => {
    if (!token || !user?.owner_id) return undefined

    let echo = null
    const channelName = `owners.${user.owner_id}.conversations`
    try {
      echo = getEchoClient(token)
      const ch = echo?.private(channelName)
      ch?.listen('.message.sent', () => {
        queryClient.invalidateQueries({ queryKey: ['portal-conversations'] })
      })
      ch?.listen('.conversation.updated', () => {
        queryClient.invalidateQueries({ queryKey: ['portal-conversations'] })
      })
    } catch {
      // Fallback via REST
    }

    return () => {
      try {
        echo?.leave(channelName)
      } catch {
        // Ignore
      }
    }
  }, [token, user?.owner_id, queryClient])

  // Subscribe active conversation channel
  useEffect(() => {
    if (!token || !selectedId) return undefined

    let echo = null
    const channelName = `conversations.${selectedId}`
    try {
      echo = getEchoClient(token)
      const ch = echo?.private(channelName)
      ch?.listen('.message.sent', () => {
        queryClient.invalidateQueries({ queryKey: ['portal-conversation-detail', selectedId] })
        queryClient.invalidateQueries({ queryKey: ['portal-conversations'] })
      })
      ch?.listen('.conversation.updated', (event) => {
        queryClient.invalidateQueries({ queryKey: ['portal-conversations'] })
        if (event?.action === 'deleted') {
          setSelectedId((prev) => (prev === selectedId ? null : prev))
          return
        }
        queryClient.invalidateQueries({ queryKey: ['portal-conversation-detail', selectedId] })
      })
    } catch {
      // Fallback via REST
    }

    return () => {
      try {
        echo?.leave(channelName)
      } catch {
        // Ignore
      }
    }
  }, [token, selectedId, queryClient])

  const createMutation = useMutation({
    mutationFn: (payload) => portalApi.createConversation(payload),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['portal-conversations'] })
      toast.success(res?.message || 'Percakapan dimulai.')
      setCreateOpen(false)
      setNewSubject('')
      setNewMessage('')
      if (res?.data?.id) {
        setSelectedId(res.data.id)
      }
    },
    onError: (err) => toast.error('Gagal memulai percakapan', extractApiError(err).message),
  })

  const sendMutation = useMutation({
    mutationFn: ({ id, body, file }) => portalApi.sendMessage(id, { body, attachment: file }),
    onSuccess: (_, vars) => {
      setMessageText('')
      setAttachment(null)
      if (fileInputRef.current) fileInputRef.current.value = ''
      queryClient.invalidateQueries({ queryKey: ['portal-conversation-detail', vars.id] })
      queryClient.invalidateQueries({ queryKey: ['portal-conversations'] })
    },
    onError: (err) => toast.error('Gagal mengirim pesan', extractApiError(err).message),
  })

  const conversations = conversationsQuery.data?.data ?? []
  const activeConversation = detailQuery.data

  function handleSend(e) {
    e.preventDefault()
    if (!selectedId) return
    if (!messageText.trim() && !attachment) return
    sendMutation.mutate({ id: selectedId, body: messageText.trim(), file: attachment })
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Chat Konsultasi Klinik"
        subtitle="Tanyakan kondisi hewan Anda langsung kepada dokter dan tim klinik secara realtime."
        actions={
          <Button size="sm" onClick={() => setCreateOpen(true)}>
            <Plus className="h-4 w-4" />
            Mulai Konsultasi
          </Button>
        }
      />

      <div className="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <Card className="flex flex-col overflow-hidden lg:col-span-4">
          <div className="border-b border-slate-100 px-4 py-3 text-xs font-bold uppercase tracking-wider text-slate-500">
            Daftar Percakapan
          </div>
          <div className="max-h-[500px] flex-1 divide-y divide-slate-100 overflow-y-auto">
            {conversationsQuery.isLoading ? (
              <div className="flex justify-center py-10">
                <Spinner />
              </div>
            ) : conversationsQuery.isError ? (
              <div className="p-4">
                <QueryErrorState
                  compact
                  error={conversationsQuery.error}
                  title="Gagal memuat percakapan"
                  onRetry={() => conversationsQuery.refetch()}
                />
              </div>
            ) : conversations.length === 0 ? (
              <p className="p-6 text-center text-xs text-slate-500">Belum ada percakapan.</p>
            ) : (
              conversations.map((conv) => (
                <button
                  key={conv.id}
                  type="button"
                  onClick={() => {
                    setSelectedId(conv.id)
                    setAttachment(null)
                    if (fileInputRef.current) fileInputRef.current.value = ''
                  }}
                  className={`w-full px-4 py-3.5 text-left transition ${
                    conv.id === selectedId ? 'bg-teal-50/70' : 'hover:bg-slate-50'
                  }`}
                >
                  <div className="flex items-center justify-between gap-2">
                    <p className="truncate text-sm font-bold text-slate-900">{conv.subject || 'Konsultasi Umum'}</p>
                    <Badge variant={conv.status === 'open' ? 'emerald' : 'slate'}>{conv.status}</Badge>
                  </div>
                  <p className="mt-0.5 text-[11px] text-slate-500">
                    {conv.doctor?.name ? `Ditangani ${conv.doctor.name}` : 'Menunggu respons klinik'}
                  </p>
                </button>
              ))
            )}
          </div>
        </Card>

        <Card className="flex min-h-[500px] flex-col overflow-hidden lg:col-span-8">
          {!selectedId ? (
            <div className="flex flex-1 items-center justify-center p-6">
              <EmptyState
                icon={<MessageSquareText className="h-6 w-6" />}
                title="Pilih Percakapan"
                description="Pilih percakapan di sebelah kiri atau mulai konsultasi baru."
              />
            </div>
          ) : detailQuery.isLoading ? (
            <div className="flex flex-1 items-center justify-center">
              <Spinner />
            </div>
          ) : detailQuery.isError ? (
            <div className="flex flex-1 items-center justify-center p-6">
              <QueryErrorState error={detailQuery.error} title="Gagal memuat pesan" onRetry={() => detailQuery.refetch()} />
            </div>
          ) : activeConversation ? (
            <>
              <div className="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
                <div>
                  <h3 className="text-sm font-bold text-slate-900">
                    {activeConversation.subject || 'Konsultasi Umum'}
                  </h3>
                  <p className="text-xs text-slate-500">
                    {activeConversation.doctor?.name || 'Tim Klinik PetCare'}
                  </p>
                </div>
                <Badge variant={activeConversation.status === 'open' ? 'emerald' : 'slate'}>
                  {activeConversation.status}
                </Badge>
              </div>

              <div className="flex-1 space-y-3 overflow-y-auto bg-slate-50/50 p-5">
                {(activeConversation.messages ?? []).map((msg) => {
                  const isMine = msg.sender_type === 'owner'
                  return (
                    <div key={msg.id} className={`flex ${isMine ? 'justify-end' : 'justify-start'}`}>
                      <div
                        className={`max-w-[78%] rounded-2xl px-4 py-2.5 text-sm shadow-xs ${
                          isMine
                            ? 'teal-gradient text-white'
                            : 'border border-slate-200 bg-white text-slate-800'
                        }`}
                      >
                        <p className={`mb-0.5 text-[11px] font-semibold ${isMine ? 'text-teal-100' : 'text-slate-500'}`}>
                          {isMine ? 'Anda' : msg.sender?.name || 'Klinik PetCare'}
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
                              isMine ? 'text-white' : 'text-teal-700'
                            }`}
                          >
                            <Paperclip className="h-3 w-3" />
                            Lihat Lampiran
                          </button>
                        ) : null}
                        <p className={`mt-1 text-[10px] ${isMine ? 'text-teal-100/80' : 'text-slate-400'}`}>
                          {formatDateTime(msg.created_at)}
                        </p>
                      </div>
                    </div>
                  )
                })}
              </div>

              <form onSubmit={handleSend} className="border-t border-slate-100 bg-white p-3.5">
                {activeConversation.status === 'closed' ? (
                  <p className="text-center text-xs font-medium text-slate-500">
                    Percakapan ini telah ditutup oleh klinik. Mulai konsultasi baru jika perlu bantuan lagi.
                  </p>
                ) : (
                  <div className="flex flex-wrap items-center gap-2">
                    <label className="cursor-pointer rounded-xl border border-slate-200 p-2.5 text-slate-500 hover:bg-slate-50">
                      <Paperclip className="h-4 w-4" />
                      <input
                        ref={fileInputRef}
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf"
                        className="hidden"
                        onChange={(e) => setAttachment(e.target.files?.[0] || null)}
                      />
                    </label>
                    <input
                      type="text"
                      value={messageText}
                      onChange={(e) => setMessageText(e.target.value)}
                      placeholder={attachment ? `Lampiran: ${attachment.name}` : 'Tulis pesan ke klinik...'}
                      className="h-10 flex-1 rounded-xl border border-slate-200 px-3.5 text-sm focus:border-teal-500 focus:outline-none"
                    />
                    <Button type="submit" size="md" loading={sendMutation.isPending}>
                      <Send className="h-4 w-4" />
                      Kirim
                    </Button>
                  </div>
                )}
              </form>
            </>
          ) : null}
        </Card>
      </div>

      <Modal isOpen={createOpen} onClose={() => setCreateOpen(false)} title="Mulai Konsultasi Baru">
        <form
          onSubmit={(e) => {
            e.preventDefault()
            if (!newMessage.trim()) return
            createMutation.mutate({
              subject: newSubject.trim() || null,
              initial_message: newMessage.trim(),
            })
          }}
          className="space-y-4"
        >
          <Input
            label="Topik / Subjek (Opsional)"
            placeholder="Mis. Kucing tidak mau makan"
            value={newSubject}
            onChange={(e) => setNewSubject(e.target.value)}
          />
          <Textarea
            label="Pesan Pertama"
            rows={3}
            placeholder="Ceritakan keluhan hewan peliharaan Anda..."
            value={newMessage}
            onChange={(e) => setNewMessage(e.target.value)}
            required
          />
          <div className="flex justify-end gap-2 pt-2">
            <Button variant="outline" onClick={() => setCreateOpen(false)}>
              Batal
            </Button>
            <Button type="submit" loading={createMutation.isPending}>
              Kirim & Mulai Chat
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  )
}

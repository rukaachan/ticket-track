<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import AdminSidebar from '@/layouts/AdminSidebar.vue'
import NotificationBell from '@/components/NotificationBell.vue'
import SlaBadge from '@/components/SlaBadge.vue'
import { fetchAgents } from '@/api/users'
import { useAuthStore } from '@/stores/auth'
import { assignTicket, createReply, fetchTicket } from '@/api/tickets'
import type { TicketDto, TicketStatus, UserDto } from '@/types/api'
import { formatDate, priorityLabel, statusLabel, ticketEventLabel } from '@/utils'

const route = useRoute()
const auth = useAuthStore()
const loading = ref(false)
const sending = ref(false)
const error = ref('')
const composerNotice = ref('')
const ticket = ref<TicketDto | null>(null)
const agents = ref<UserDto[]>([])
const selectedAssigneeId = ref<number | null>(null)
const message = ref('')
const nextStatus = ref<TicketStatus | ''>('')
const replyTextarea = ref<HTMLTextAreaElement | null>(null)
const assigning = ref(false)

const code = computed(() => String(route.params.code ?? ''))
const replies = computed(() => ticket.value?.ticket_replies ?? [])
const events = computed(() => ticket.value?.events ?? [])
const adminName = computed(() => auth.user?.name ?? 'Admin')
const adminInitials = computed(() => {
  const source = adminName.value.trim()
  if (!source) {
    return 'AD'
  }
  const words = source.split(/\s+/)
  return words
    .slice(0, 2)
    .map((word) => word[0]?.toUpperCase() ?? '')
    .join('')
})

const statusTextClass = computed(() => {
  switch (ticket.value?.status) {
    case 'resolved':
      return 'text-green-700'
    case 'onprogress':
      return 'text-yellow-700'
    case 'rejected':
      return 'text-red-700'
    case 'open':
      return 'text-blue-700'
    default:
      return 'text-gray-700'
  }
})

const priorityTextClass = computed(() => {
  switch (ticket.value?.priority) {
    case 'high':
      return 'text-red-700'
    case 'medium':
      return 'text-yellow-700'
    case 'low':
      return 'text-green-700'
    default:
      return 'text-gray-700'
  }
})

const categoryLabel = computed(() => {
  const rawKategori = (ticket.value as (TicketDto & { category?: string }) | null)?.category
  if (rawKategori && rawKategori.trim()) {
    return rawKategori
  }

  const title = ticket.value?.title?.toLowerCase() ?? ''
  const description = ticket.value?.description?.toLowerCase() ?? ''
  const combined = `${title} ${description}`
  if (
    combined.includes('wifi') ||
    combined.includes('network') ||
    combined.includes('internet') ||
    combined.includes('kabel')
  ) {
    return 'Jaringan'
  }
  return 'Umum'
})

const attachmentsCount = computed(() => {
  const value = (ticket.value as (TicketDto & { attachments_count?: number }) | null)
    ?.attachments_count
  return Number.isFinite(value) ? Number(value) : 0
})

const latestReplyAt = computed(() => {
  const lastReply = replies.value[replies.value.length - 1]
  return lastReply?.created_at ?? null
})

function clearComposerNotice() {
  composerNotice.value = ''
}

function applyInlineFormat(prefix: string, suffix = prefix) {
  const textarea = replyTextarea.value
  if (!textarea) {
    message.value = `${message.value}${prefix}${suffix}`
    return
  }

  const start = textarea.selectionStart ?? 0
  const end = textarea.selectionEnd ?? 0
  const selected = message.value.slice(start, end)
  const inserted = `${prefix}${selected}${suffix}`
  message.value = `${message.value.slice(0, start)}${inserted}${message.value.slice(end)}`

  requestAnimationFrame(() => {
    textarea.focus()
    const cursorStart = start + prefix.length
    const cursorEnd = cursorStart + selected.length
    textarea.setSelectionRange(cursorStart, cursorEnd)
  })
}

function applyListFormat() {
  const textarea = replyTextarea.value
  const start = textarea?.selectionStart ?? 0
  const end = textarea?.selectionEnd ?? 0
  const selected = message.value.slice(start, end).trim()
  const listBody = selected || 'Item daftar'
  const normalized = listBody
    .split('\n')
    .map((line) => `- ${line.replace(/^- /, '')}`)
    .join('\n')

  message.value = `${message.value.slice(0, start)}${normalized}${message.value.slice(end)}`
  requestAnimationFrame(() => {
    if (!replyTextarea.value) {
      return
    }
    const cursor = start + normalized.length
    replyTextarea.value.focus()
    replyTextarea.value.setSelectionRange(cursor, cursor)
  })
}

function onAttachFile() {
  composerNotice.value = 'Unggah lampiran belum tersedia di versi ini.'
}

async function handleComposerShortcut(event: KeyboardEvent) {
  if ((event.metaKey || event.ctrlKey) && event.key === 'Enter') {
    event.preventDefault()
    await sendReply()
  }
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const [ticketResponse, agentsResponse] = await Promise.all([
      fetchTicket(code.value),
      fetchAgents(),
    ])
    ticket.value = ticketResponse.data
    agents.value = agentsResponse.data
    selectedAssigneeId.value = ticketResponse.data.assigned_to?.id ?? null
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Gagal memuat detail tiket'
  } finally {
    loading.value = false
  }
}

async function updateAssignment() {
  if (!ticket.value) {
    return
  }

  assigning.value = true
  error.value = ''
  try {
    const response = await assignTicket(code.value, { assignee_id: selectedAssigneeId.value })
    ticket.value = {
      ...ticket.value,
      ...response.data,
      assigned_to: response.data.assigned_to,
    }
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Gagal memperbarui assignment'
  } finally {
    assigning.value = false
  }
}

async function sendReply() {
  if (!message.value.trim()) {
    return
  }

  sending.value = true
  clearComposerNotice()
  try {
    const payload: { content: string; status?: TicketStatus } = { content: message.value }
    if (nextStatus.value) {
      payload.status = nextStatus.value
    }

    await createReply(code.value, payload)
    message.value = ''
    nextStatus.value = ''
    await load()
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Gagal mengirim balasan'
  } finally {
    sending.value = false
  }
}

async function resolveTicket() {
  if (!ticket.value || sending.value || ticket.value.status === 'resolved') {
    return
  }

  sending.value = true
  error.value = ''
  clearComposerNotice()
  try {
    const content = message.value.trim() || 'Tiket ditandai selesai oleh admin.'
    await createReply(code.value, {
      content,
      status: 'resolved',
    })
    message.value = ''
    nextStatus.value = ''
    await load()
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Gagal menandai tiket sebagai resolved'
  } finally {
    sending.value = false
  }
}

onMounted(() => {
  void load()
})
</script>

<template>
  <div class="flex h-screen overflow-hidden bg-[#f3f4f6] text-[#111827]">
    <AdminSidebar />

    <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
      <header
        class="z-10 flex h-16 items-center justify-between border-b border-[#e5e7eb] bg-white px-6 sm:px-8"
      >
        <div class="flex items-center">
          <h1 class="text-xl font-bold">Tiket #{{ ticket?.code ?? code }}</h1>
        </div>
        <div class="flex items-center space-x-4">
          <NotificationBell />
          <div class="flex items-center gap-3 border-l border-[#e5e7eb] pl-4">
            <div
              class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-500 text-xs font-bold text-white"
            >
              {{ adminInitials }}
            </div>
            <div class="hidden sm:flex items-center gap-1">
              <span class="text-sm font-medium">{{ adminName }}</span>
              <span class="material-symbols-outlined text-base text-[#6b7280]">expand_more</span>
            </div>
          </div>
        </div>
      </header>

      <main class="flex-1 overflow-y-auto bg-gray-50">
        <div class="mx-auto flex h-full max-w-7xl flex-col gap-6 p-6 sm:p-8 lg:flex-row">
          <div class="order-2 flex min-h-0 flex-1 flex-col gap-6 lg:order-1">
            <div
              class="flex min-h-[600px] flex-1 flex-col overflow-hidden rounded-xl border border-[#e5e7eb] bg-white shadow-sm"
            >
              <div
                class="flex items-center justify-between border-b border-[#e5e7eb] bg-gray-50/70 p-4"
              >
                <h3 class="flex items-center gap-2 font-semibold">
                  <span class="material-symbols-outlined text-[#6b7280]">forum</span>
                  Diskusi
                </h3>
                <div class="text-xs text-[#6b7280]">
                  Aktivitas terakhir:
                  {{ latestReplyAt ? formatDate(latestReplyAt) : '-' }}
                </div>
              </div>

              <div class="flex-1 overflow-y-auto space-y-6 bg-white p-6">
                <div class="flex gap-4">
                  <div class="flex-shrink-0">
                    <div
                      class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-200 text-sm font-bold text-gray-600"
                    >
                      {{ ticket?.user.name.slice(0, 2).toUpperCase() }}
                    </div>
                  </div>
                  <div class="max-w-3xl flex-1">
                    <div class="mb-1 flex items-baseline gap-2">
                      <span class="font-semibold">{{ ticket?.user.name }}</span>
                      <span class="text-xs text-[#6b7280]"
                        >Pelapor • {{ formatDate(ticket?.created_at ?? null) }}</span
                      >
                    </div>
                    <div
                      class="rounded-lg rounded-tl-none bg-gray-100 p-4 text-sm leading-relaxed text-[#111827] shadow-sm"
                    >
                      <p>{{ ticket?.description }}</p>
                    </div>
                  </div>
                </div>

                <template v-if="replies.length">
                  <div class="my-4 flex items-center justify-center">
                    <div class="h-px w-full max-w-xs bg-[#e5e7eb]"></div>
                    <span class="px-3 text-xs font-medium tracking-wider text-[#6b7280] uppercase">
                      Riwayat Balasan
                    </span>
                    <div class="h-px w-full max-w-xs bg-[#e5e7eb]"></div>
                  </div>

                  <div
                    v-for="item in replies"
                    :key="item.id"
                    class="flex gap-4"
                    :class="item.user.role === 'admin' ? 'flex-row-reverse' : ''"
                  >
                    <div class="flex-shrink-0">
                      <div
                        class="flex h-10 w-10 items-center justify-center rounded-full text-sm font-bold"
                        :class="
                          item.user.role === 'admin'
                            ? 'bg-sky-600 text-white shadow-md'
                            : 'bg-gray-200 text-gray-600'
                        "
                      >
                        {{ item.user.name.slice(0, 2).toUpperCase() }}
                      </div>
                    </div>
                    <div
                      class="max-w-3xl flex-1"
                      :class="item.user.role === 'admin' ? 'flex flex-col items-end' : ''"
                    >
                      <div class="mb-1 flex items-baseline gap-2">
                        <span class="font-semibold">{{ item.user.name }}</span>
                        <span class="text-xs text-[#6b7280]">
                          {{ item.user.role === 'admin' ? 'Staf Dukungan' : 'Pelapor' }} •
                          {{ formatDate(item.created_at) }}
                        </span>
                      </div>
                      <div
                        class="rounded-lg p-4 text-sm leading-relaxed shadow-sm"
                        :class="
                          item.user.role === 'admin'
                            ? 'rounded-tr-none border border-blue-100 bg-blue-50'
                            : 'rounded-tl-none bg-gray-100'
                        "
                      >
                        <p>{{ item.content }}</p>
                      </div>
                    </div>
                  </div>
                </template>

                <p
                  v-else
                  class="rounded-lg border border-dashed border-[#e5e7eb] bg-gray-50 p-4 text-sm text-[#6b7280]"
                >
                  Belum ada balasan untuk tiket ini.
                </p>
              </div>

              <form class="border-t border-[#e5e7eb] bg-gray-50 p-4" @submit.prevent="sendReply">
                <div class="rounded-xl border border-[#e5e7eb] bg-white shadow-sm">
                  <div
                    class="flex items-center justify-between border-b border-[#e5e7eb] bg-gray-50/70 px-3 py-2"
                  >
                    <div class="flex items-center gap-1">
                      <button
                        class="rounded p-1.5 text-[#6b7280] transition-colors hover:bg-gray-200"
                        title="Bold"
                        type="button"
                        @click="applyInlineFormat('**')"
                      >
                        <span class="material-symbols-outlined text-lg">format_bold</span>
                      </button>
                      <button
                        class="rounded p-1.5 text-[#6b7280] transition-colors hover:bg-gray-200"
                        title="Italic"
                        type="button"
                        @click="applyInlineFormat('*')"
                      >
                        <span class="material-symbols-outlined text-lg">format_italic</span>
                      </button>
                      <button
                        class="rounded p-1.5 text-[#6b7280] transition-colors hover:bg-gray-200"
                        title="List"
                        type="button"
                        @click="applyListFormat"
                      >
                        <span class="material-symbols-outlined text-lg">format_list_bulleted</span>
                      </button>
                      <div class="mx-1 h-4 w-px bg-gray-300"></div>
                      <button
                        class="rounded p-1.5 text-[#6b7280] transition-colors hover:bg-gray-200"
                        title="Attach File"
                        type="button"
                        @click="onAttachFile"
                      >
                        <span class="material-symbols-outlined text-lg">attach_file</span>
                      </button>
                    </div>
                    <div class="flex items-center gap-2">
                      <select
                        class="rounded border border-[#e5e7eb] bg-white py-1 pl-2 pr-7 text-xs"
                      >
                        <option>Balasan Publik</option>
                      </select>
                    </div>
                  </div>
                  <textarea
                    ref="replyTextarea"
                    v-model="message"
                    class="block min-h-[120px] w-full resize-y border-0 bg-transparent p-4 text-sm focus:ring-0"
                    placeholder="Tulis balasan di sini..."
                    rows="4"
                    @keydown="handleComposerShortcut"
                  ></textarea>
                  <p v-if="composerNotice" class="px-4 pb-2 text-xs text-amber-600">
                    {{ composerNotice }}
                  </p>
                  <div class="flex items-center justify-between px-3 py-2">
                    <div class="flex items-center gap-2 text-xs text-[#6b7280]">
                      <span class="material-symbols-outlined text-sm">info</span>
                      <span>Tekan <strong>Ctrl/Cmd+Enter</strong> untuk kirim</span>
                    </div>
                    <div class="flex items-center gap-3">
                      <div class="flex items-center gap-2">
                        <label class="text-xs font-medium text-[#6b7280]">Ubah Status:</label>
                        <select
                          v-model="nextStatus"
                          class="rounded-md border border-[#e5e7eb] bg-white py-1.5 pl-2 pr-8 text-xs shadow-sm"
                        >
                          <option value="">Pertahankan status saat ini</option>
                          <option value="open">Terbuka</option>
                          <option value="onprogress">Diproses</option>
                          <option value="resolved">Selesai</option>
                          <option value="rejected">Ditolak</option>
                        </select>
                      </div>
                      <button
                        class="flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-70"
                        :disabled="sending || !message.trim()"
                        type="submit"
                      >
                        <span class="material-symbols-outlined text-lg">send</span>
                        {{ sending ? 'Mengirim...' : 'Kirim Balasan' }}
                      </button>
                    </div>
                  </div>
                </div>
              </form>
            </div>
          </div>

          <div class="order-1 w-full flex-shrink-0 space-y-6 lg:order-2 lg:w-80">
            <div class="rounded-xl border border-[#e5e7eb] bg-white p-5 shadow-sm">
              <div class="mb-4 flex items-start justify-between">
                <h2 class="leading-tight font-bold">{{ ticket?.title }}</h2>
                <button class="text-[#6b7280] transition-colors hover:text-primary" type="button">
                  <span class="material-symbols-outlined">edit</span>
                </button>
              </div>

              <div class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                  <div
                    class="flex flex-col items-center justify-center rounded-lg border border-red-100 bg-red-50 p-3 text-center"
                  >
                    <span class="mb-1 text-xs font-medium tracking-wider text-red-600 uppercase"
                      >Prioritas</span
                    >
                    <div class="flex items-center gap-1 font-bold" :class="priorityTextClass">
                      <span class="material-symbols-outlined text-base">flag</span>
                      {{ priorityLabel(ticket?.priority ?? '') }}
                    </div>
                  </div>
                  <div
                    class="flex flex-col items-center justify-center rounded-lg border border-yellow-100 bg-yellow-50 p-3 text-center"
                  >
                    <span class="mb-1 text-xs font-medium tracking-wider text-yellow-600 uppercase"
                      >Status</span
                    >
                    <div class="flex items-center gap-1 font-bold" :class="statusTextClass">
                      <span class="material-symbols-outlined text-base">hourglass_top</span>
                      {{ statusLabel(ticket?.status ?? '') }}
                    </div>
                  </div>
                </div>

                <div class="pt-1">
                  <SlaBadge
                    :remaining-hours="ticket?.sla_remaining_hours ?? 0"
                    :state="ticket?.sla_health ?? 'on_track'"
                  />
                  <p
                    v-if="ticket?.is_escalated"
                    class="mt-2 rounded-md border border-red-200 bg-red-50 px-2 py-1 text-xs text-red-700"
                  >
                    Ticket sudah diekskalasi
                  </p>
                </div>

                <div class="space-y-3 border-t border-[#e5e7eb] pt-4">
                  <div class="flex items-center justify-between text-sm">
                    <span class="text-[#6b7280]">Pelapor</span>
                    <div class="flex items-center gap-2">
                      <div
                        class="flex h-6 w-6 items-center justify-center rounded-full bg-gray-200 text-xs font-bold text-gray-600"
                      >
                        {{ ticket?.user.name.slice(0, 2).toUpperCase() }}
                      </div>
                      <span class="font-medium">{{ ticket?.user.name }}</span>
                    </div>
                  </div>
                  <div class="flex items-center justify-between text-sm">
                    <span class="text-[#6b7280]">Penanggung Jawab</span>
                    <div class="flex items-center gap-2">
                      <div
                        class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-blue-700"
                      >
                        {{ adminInitials }}
                      </div>
                      <span class="font-medium">{{
                        ticket?.assigned_to?.name ?? 'Belum ditentukan'
                      }}</span>
                    </div>
                  </div>
                  <div class="space-y-2 rounded-lg border border-[#e5e7eb] p-3">
                    <label class="text-xs font-medium text-[#6b7280]">Ubah Penanggung Jawab</label>
                    <div class="flex items-center gap-2">
                      <select
                        v-model="selectedAssigneeId"
                        class="w-full rounded-md border border-[#e5e7eb] bg-white py-1.5 pl-2 pr-8 text-xs shadow-sm"
                      >
                        <option :value="null">Unassigned</option>
                        <option v-for="agent in agents" :key="agent.id" :value="agent.id">
                          {{ agent.name }}
                        </option>
                      </select>
                      <button
                        class="rounded-md border border-primary px-2 py-1.5 text-xs font-medium text-primary"
                        :disabled="assigning"
                        type="button"
                        @click="updateAssignment"
                      >
                        {{ assigning ? 'Menyimpan...' : 'Simpan' }}
                      </button>
                    </div>
                  </div>
                  <div class="flex items-center justify-between text-sm">
                    <span class="text-[#6b7280]">Dibuat</span>
                    <span class="font-medium">{{ formatDate(ticket?.created_at ?? null) }}</span>
                  </div>
                  <div class="flex items-center justify-between text-sm">
                    <span class="text-[#6b7280]">Kategori</span>
                    <span class="font-medium">{{ categoryLabel }}</span>
                  </div>
                </div>

                <div class="flex flex-col gap-2 pt-4">
                  <button
                    class="flex w-full items-center justify-center gap-2 rounded-lg border border-[#e5e7eb] px-4 py-2 text-sm font-medium transition-colors hover:bg-gray-50"
                    :disabled="attachmentsCount === 0"
                    type="button"
                  >
                    <span class="material-symbols-outlined text-lg">description</span>
                    Lihat Lampiran ({{ attachmentsCount }})
                  </button>
                  <button
                    class="flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium shadow-sm transition-colors disabled:cursor-not-allowed"
                    :class="
                      ticket?.status === 'resolved'
                        ? 'border border-green-200 bg-green-50 text-green-700'
                        : 'bg-green-600 text-white hover:bg-green-700'
                    "
                    :disabled="sending || ticket?.status === 'resolved'"
                    type="button"
                    @click="resolveTicket"
                  >
                    <span class="material-symbols-outlined text-lg">check_circle</span>
                    {{ ticket?.status === 'resolved' ? 'Sudah Selesai' : 'Selesaikan Tiket' }}
                  </button>
                </div>
              </div>
            </div>

            <div class="rounded-xl border border-[#e5e7eb] bg-white p-5 shadow-sm">
              <h3 class="mb-4 text-sm font-semibold tracking-wide text-[#111827] uppercase">
                Linimasa Aktivitas
              </h3>
              <div class="relative space-y-6 border-l border-[#e5e7eb] pl-4">
                <div v-for="item in events" :key="item.id" class="relative">
                  <div
                    class="absolute top-1 -left-[21px] h-3 w-3 rounded-full border-2 border-white"
                    :class="
                      item.type === 'status_changed'
                        ? 'bg-yellow-400'
                        : item.type === 'reply_added'
                          ? 'bg-blue-500'
                          : 'bg-gray-300'
                    "
                  ></div>
                  <div class="flex flex-col">
                    <span class="text-sm font-medium">{{ ticketEventLabel(item.type) }}</span>
                    <span class="mt-0.5 text-xs text-[#6b7280]">
                      {{ item.user?.name ?? 'System' }} • {{ formatDate(item.created_at) }}
                    </span>
                  </div>
                </div>
                <p v-if="events.length === 0" class="text-xs text-[#6b7280]">
                  Belum ada aktivitas.
                </p>
              </div>
            </div>
          </div>
        </div>
      </main>

      <p
        v-if="error"
        class="absolute right-6 bottom-4 left-6 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
      >
        {{ error }}
      </p>
      <p
        v-if="loading"
        class="absolute right-6 top-20 rounded-md bg-white px-3 py-2 text-sm text-gray-600 shadow-sm"
      >
        Loading...
      </p>
    </div>
  </div>
</template>

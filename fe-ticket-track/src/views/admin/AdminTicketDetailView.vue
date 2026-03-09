<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import AdminSidebar from '@/layouts/AdminSidebar.vue'
import NotificationBell from '@/components/NotificationBell.vue'
import SlaBadge from '@/components/SlaBadge.vue'
import { fetchAgents } from '@/api/users'
import { useAuthStore } from '@/stores/auth'
import { assignTicket, createReply, downloadTicketAttachment, fetchTicket, uploadTicketAttachment } from '@/api/tickets'
import { extractApiErrorMessage } from '@/security/apiError'
import type { TicketAttachmentDto, TicketDto, TicketStatus, UserDto } from '@/types/api'
import { formatDate, priorityLabel, statusLabel, ticketEventLabel } from '@/utils'
import {
  allowedAttachmentAccept,
  allowedAttachmentExtensions,
  maxAttachmentBytes,
} from '@/constants/attachments'
import { useAdminTicketDetailMeta } from './useAdminTicketDetailMeta'
import { useReplyComposer } from './useReplyComposer'

const route = useRoute()
const auth = useAuthStore()
const loading = ref(false)
const sending = ref(false)
const error = ref('')
const ticket = ref<TicketDto | null>(null)
const agents = ref<UserDto[]>([])
const selectedAssigneeId = ref<number | null>(null)
const message = ref('')
const nextStatus = ref<TicketStatus | ''>('')
const replyTextarea = ref<HTMLTextAreaElement | null>(null)
const attachmentInput = ref<HTMLInputElement | null>(null)
const assigning = ref(false)
const attachmentBusy = ref(false)

const code = computed(() => String(route.params.code ?? ''))
const replies = computed(() => ticket.value?.ticket_replies ?? [])
const attachments = computed(() => ticket.value?.attachments ?? [])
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

const { statusTextClass, priorityTextClass, categoryLabel, attachmentsCount, latestReplyAt } =
  useAdminTicketDetailMeta(ticket, replies)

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
  } catch (caughtError: unknown) {
    error.value = extractApiErrorMessage(caughtError)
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
  } catch (caughtError: unknown) {
    error.value = extractApiErrorMessage(caughtError)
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
  } catch (caughtError: unknown) {
    error.value = extractApiErrorMessage(caughtError)
  } finally {
    sending.value = false
  }
}

function openAttachmentPicker() {
  attachmentInput.value?.click()
}

async function uploadAttachment(event: Event) {
  if (!ticket.value) {
    return
  }

  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) {
    return
  }

  const extension = file.name.split('.').pop()?.toLowerCase() ?? ''
  if (!allowedAttachmentExtensions.includes(extension as (typeof allowedAttachmentExtensions)[number])) {
    error.value = 'Format file tidak didukung'
    input.value = ''
    return
  }

  if (file.size > maxAttachmentBytes) {
    error.value = 'Ukuran file maksimal 5 MB'
    input.value = ''
    return
  }

  attachmentBusy.value = true
  error.value = ''
  try {
    await uploadTicketAttachment(code.value, file)
    await load()
  } catch (caughtError: unknown) {
    error.value = extractApiErrorMessage(caughtError)
  } finally {
    attachmentBusy.value = false
    input.value = ''
  }
}

async function downloadAttachmentFile(attachment: TicketAttachmentDto) {
  try {
    const fileBlob = await downloadTicketAttachment(code.value, attachment.id)
    const fileUrl = URL.createObjectURL(fileBlob)
    const anchor = document.createElement('a')
    anchor.href = fileUrl
    anchor.download = attachment.original_name
    anchor.click()
    URL.revokeObjectURL(fileUrl)
  } catch (caughtError: unknown) {
    error.value = extractApiErrorMessage(caughtError)
  }
}

const {
  composerNotice,
  clearComposerNotice,
  applyInlineFormat,
  applyListFormat,
  onAttachFile,
  handleComposerShortcut,
} = useReplyComposer(message, replyTextarea, sendReply, openAttachmentPicker)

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
  } catch (caughtError: unknown) {
    error.value = extractApiErrorMessage(caughtError)
  } finally {
    sending.value = false
  }
}

onMounted(() => {
  void load()
})
</script>

<template>
  <div class="admin-shell">
    <AdminSidebar />

    <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
      <header
        class="z-10 flex h-20 items-center justify-between border-b border-slate-200 bg-white/80 px-6 backdrop-blur-sm sm:px-10"
      >
        <div class="flex items-center">
          <h1 class="text-2xl font-bold tracking-tight text-slate-800">Tiket #{{ ticket?.code ?? code }}</h1>
        </div>
        <div class="flex items-center space-x-4">
          <NotificationBell />
          <div class="flex items-center gap-3 border-l border-slate-200 pl-4">
            <div
              class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-500 text-xs font-bold text-white"
            >
              {{ adminInitials }}
            </div>
            <div class="hidden sm:flex items-center gap-1">
              <span class="text-sm font-medium text-slate-700">{{ adminName }}</span>
              <span class="material-symbols-outlined text-base text-slate-400">expand_more</span>
            </div>
          </div>
        </div>
      </header>

      <main class="admin-main">
        <div class="mx-auto flex h-full max-w-7xl flex-col gap-6 lg:flex-row">
          <div class="order-2 flex min-h-0 flex-1 flex-col gap-6 lg:order-1">
            <div class="admin-surface flex min-h-[600px] flex-1 flex-col overflow-hidden">
              <div
                class="flex items-center justify-between border-b border-slate-200 bg-slate-50/70 p-4"
              >
                <h3 class="flex items-center gap-2 font-semibold text-slate-800">
                  <span class="material-symbols-outlined text-slate-400">forum</span>
                  Diskusi
                </h3>
                <div class="text-xs text-slate-500">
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
                      <span class="text-xs text-slate-500"
                        >Pelapor • {{ formatDate(ticket?.created_at ?? null) }}</span
                      >
                    </div>
                    <div
                      class="rounded-lg rounded-tl-none bg-slate-100 p-4 text-sm leading-relaxed text-slate-800 shadow-sm"
                    >
                      <p>{{ ticket?.description }}</p>
                    </div>
                  </div>
                </div>

                <template v-if="replies.length">
                  <div class="my-4 flex items-center justify-center">
                    <div class="h-px w-full max-w-xs bg-slate-200"></div>
                    <span class="px-3 text-xs font-medium tracking-wider text-slate-500 uppercase">
                      Riwayat Balasan
                    </span>
                    <div class="h-px w-full max-w-xs bg-slate-200"></div>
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
                        <span class="text-xs text-slate-500">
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
                  class="rounded-lg border border-dashed border-slate-200 bg-slate-50 p-4 text-sm text-slate-500"
                >
                  Belum ada balasan untuk tiket ini.
                </p>
              </div>

              <form class="border-t border-slate-200 bg-slate-50 p-4" @submit.prevent="sendReply">
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                  <div
                    class="flex items-center justify-between border-b border-slate-200 bg-slate-50/70 px-3 py-2"
                  >
                    <div class="flex items-center gap-1">
                      <button
                        class="btn-icon h-9 w-9 rounded-lg border-transparent bg-transparent text-slate-500 shadow-none hover:bg-slate-200"
                        aria-label="Tebalkan teks"
                        title="Bold"
                        type="button"
                        @click="applyInlineFormat('**')"
                      >
                        <span class="material-symbols-outlined text-lg">format_bold</span>
                      </button>
                      <button
                        class="btn-icon h-9 w-9 rounded-lg border-transparent bg-transparent text-slate-500 shadow-none hover:bg-slate-200"
                        aria-label="Miringkan teks"
                        title="Italic"
                        type="button"
                        @click="applyInlineFormat('*')"
                      >
                        <span class="material-symbols-outlined text-lg">format_italic</span>
                      </button>
                      <button
                        class="btn-icon h-9 w-9 rounded-lg border-transparent bg-transparent text-slate-500 shadow-none hover:bg-slate-200"
                        aria-label="Buat daftar"
                        title="List"
                        type="button"
                        @click="applyListFormat"
                      >
                        <span class="material-symbols-outlined text-lg">format_list_bulleted</span>
                      </button>
                      <div class="mx-1 h-4 w-px bg-slate-300"></div>
                      <button
                        class="btn-icon h-9 w-9 rounded-lg border-transparent bg-transparent text-slate-500 shadow-none hover:bg-slate-200"
                        aria-label="Lampirkan file"
                        title="Attach File"
                        type="button"
                        @click="onAttachFile"
                      >
                        <span class="material-symbols-outlined text-lg">attach_file</span>
                      </button>
                    </div>
                    <div class="flex items-center gap-2">
                      <select
                        class="rounded border border-slate-200 bg-white py-1 pl-2 pr-7 text-xs"
                      >
                        <option>Balasan Publik</option>
                      </select>
                    </div>
                  </div>
                  <input
                    ref="attachmentInput"
                    class="hidden"
                    type="file"
                    :accept="allowedAttachmentAccept"
                    @change="uploadAttachment"
                  />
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
                    <div class="flex items-center gap-2 text-xs text-slate-500">
                      <span class="material-symbols-outlined text-sm">info</span>
                      <span>Tekan <strong>Ctrl/Cmd+Enter</strong> untuk kirim</span>
                    </div>
                    <div class="flex items-center gap-3">
                      <div class="flex items-center gap-2">
                        <label class="text-xs font-medium text-slate-500">Ubah Status:</label>
                        <select
                          v-model="nextStatus"
                          class="rounded-md border border-slate-200 bg-white py-1.5 pl-2 pr-8 text-xs shadow-sm"
                        >
                          <option value="">Pertahankan status saat ini</option>
                          <option value="open">Terbuka</option>
                          <option value="onprogress">Diproses</option>
                          <option value="resolved">Selesai</option>
                          <option value="rejected">Ditolak</option>
                        </select>
                      </div>
                      <button
                        class="btn btn-primary rounded-lg"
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
            <div class="admin-surface p-5">
              <div class="mb-4 flex items-start justify-between">
                <h2 class="leading-tight font-bold text-slate-800">{{ ticket?.title }}</h2>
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
                    Tiket termasuk kasus mendesak
                  </p>
                </div>

                <div class="space-y-3 border-t border-slate-200 pt-4">
                  <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">Pelapor</span>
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
                    <span class="text-slate-500">Penanggung Jawab</span>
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
                  <div class="space-y-2 rounded-lg border border-slate-200 p-3">
                    <label class="text-xs font-medium text-slate-500">Ubah Penanggung Jawab</label>
                    <div class="flex items-center gap-2">
                      <select
                        v-model="selectedAssigneeId"
                        class="w-full rounded-md border border-slate-200 bg-white py-1.5 pl-2 pr-8 text-xs shadow-sm"
                      >
                        <option :value="null">Belum ditugaskan</option>
                        <option v-for="agent in agents" :key="agent.id" :value="agent.id">
                          {{ agent.name }}
                        </option>
                      </select>
                      <button
                        class="btn btn-secondary btn-sm rounded-md border-primary text-primary hover:bg-blue-50"
                        :disabled="assigning"
                        type="button"
                        @click="updateAssignment"
                      >
                        {{ assigning ? 'Menyimpan...' : 'Simpan' }}
                      </button>
                    </div>
                  </div>
                  <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">Dibuat</span>
                    <span class="font-medium">{{ formatDate(ticket?.created_at ?? null) }}</span>
                  </div>
                  <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">Kategori</span>
                    <span class="font-medium">{{ categoryLabel }}</span>
                  </div>
                </div>

                <div class="flex flex-col gap-2 pt-4">
                  <button
                    class="btn btn-secondary w-full rounded-lg"
                    :disabled="attachmentBusy"
                    type="button"
                    @click="openAttachmentPicker"
                  >
                    <span class="material-symbols-outlined text-lg">description</span>
                    {{ attachmentBusy ? 'Mengunggah...' : `Unggah Lampiran (${attachmentsCount})` }}
                  </button>
                  <button
                    class="btn w-full rounded-lg"
                    :class="
                      ticket?.status === 'resolved'
                        ? 'btn-secondary border-green-200 bg-green-50 text-green-700 hover:border-green-300 hover:bg-green-100'
                        : 'btn-success'
                    "
                    :disabled="sending || ticket?.status === 'resolved'"
                    type="button"
                    @click="resolveTicket"
                  >
                    <span class="material-symbols-outlined text-lg">check_circle</span>
                    {{ ticket?.status === 'resolved' ? 'Sudah Selesai' : 'Selesaikan Tiket' }}
                  </button>
                </div>

                <div class="space-y-2 border-t border-slate-200 pt-4">
                  <h3 class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Lampiran</h3>
                  <button
                    v-for="attachment in attachments"
                    :key="attachment.id"
                    class="btn btn-secondary flex w-full justify-between rounded-lg bg-white px-3 text-left text-xs text-slate-700"
                    type="button"
                    @click="downloadAttachmentFile(attachment)"
                  >
                    <span class="truncate pr-2">{{ attachment.original_name }}</span>
                    <span class="material-symbols-outlined text-base text-slate-500">download</span>
                  </button>
                  <p v-if="attachments.length === 0" class="text-xs text-slate-500">Belum ada lampiran.</p>
                </div>
              </div>
            </div>

            <div class="admin-surface p-5">
              <h3 class="mb-4 text-sm font-semibold tracking-wide text-slate-800 uppercase">
                Riwayat Aktivitas
              </h3>
              <div class="relative space-y-6 border-l border-slate-200 pl-4">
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
                    <span class="mt-0.5 text-xs text-slate-500">
                      {{ item.user?.name ?? 'Sistem' }} • {{ formatDate(item.created_at) }}
                    </span>
                  </div>
                </div>
                <p v-if="events.length === 0" class="text-xs text-slate-500">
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
        class="absolute right-6 top-24 rounded-md bg-white/90 px-3 py-2 text-sm text-slate-500 shadow-sm"
      >
        Memuat...
      </p>
    </div>
  </div>
</template>

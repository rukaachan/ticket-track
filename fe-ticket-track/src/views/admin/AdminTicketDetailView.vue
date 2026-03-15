<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import AdminSidebar from '@/layouts/AdminSidebar.vue'
import AppIcon from '@/components/AppIcon.vue'
import AdminDetailHeader from '@/components/AdminDetailHeader.vue'
import NotificationBell from '@/components/NotificationBell.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import SlaBadge from '@/components/SlaBadge.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { fetchAgents } from '@/api/users'
import { useAuthStore } from '@/stores/auth'
import { assignTicket, createReply, downloadTicketAttachment, fetchTicket, uploadTicketAttachment } from '@/api/tickets'
import { extractApiErrorMessage } from '@/security/apiError'
import type { TicketAttachmentDto, TicketDto, TicketStatus, UserDto } from '@/types/api'
import { formatDate, ticketEventLabel } from '@/utils'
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

const { categoryLabel, attachmentsCount, latestReplyAt } = useAdminTicketDetailMeta(ticket, replies)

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
    await createReply(code.value, { content: message.value })
    message.value = ''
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
      <AdminDetailHeader :title="`Tiket #${ticket?.code ?? code}`">
        <template #actions>
          <div class="flex items-center gap-4">
            <NotificationBell />
            <div class="flex items-center gap-3 border-l border-slate-200 pl-4">
              <div
                class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-500 text-xs font-bold text-white"
              >
                {{ adminInitials }}
              </div>
              <div class="hidden items-center gap-1 sm:flex">
                <span class="text-sm font-medium text-slate-700">{{ adminName }}</span>
                <AppIcon class="text-xs text-slate-400" name="expand_more" />
              </div>
            </div>
          </div>
        </template>
      </AdminDetailHeader>

      <main class="admin-main">
        <div class="mx-auto max-w-7xl space-y-6">
          <section class="admin-surface overflow-hidden">
            <div class="admin-section-header bg-slate-50/70">
              <div class="flex w-full flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                  <p class="text-xs font-semibold uppercase tracking-[0.18em] text-primary">Ringkasan tiket</p>
                  <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                    {{ ticket?.title }}
                  </h2>
                  <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">
                    Kode #{{ ticket?.code ?? code }} · {{ categoryLabel }} · dibuat
                    {{ formatDate(ticket?.created_at ?? null) }}
                  </p>
                </div>
                <button
                  class="btn rounded-xl sm:self-start"
                  :class="
                    ticket?.status === 'resolved'
                      ? 'btn-secondary border-green-200 bg-green-50 text-green-700 hover:border-green-300 hover:bg-green-100'
                      : 'btn-success'
                  "
                  :disabled="sending || ticket?.status === 'resolved'"
                  type="button"
                  @click="resolveTicket"
                >
                  <AppIcon class="text-sm" name="check_circle" />
                  {{ ticket?.status === 'resolved' ? 'Sudah Selesai' : 'Selesaikan Tiket' }}
                </button>
              </div>
            </div>

            <div class="space-y-5 p-5 sm:p-6">
              <div class="admin-subcard-muted">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Status tiket</p>
                <div class="mt-3 flex flex-wrap gap-2.5">
                  <div class="admin-meta-chip">
                    <AppIcon class="text-xs text-slate-400" name="flag" />
                    <span class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-500">Prioritas</span>
                    <PriorityBadge :priority="ticket?.priority ?? 'low'" />
                  </div>

                  <div class="admin-meta-chip">
                    <AppIcon class="text-xs text-slate-400" name="hourglass_top" />
                    <span class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-500">Status</span>
                    <StatusBadge :status="ticket?.status ?? 'open'" />
                  </div>

                  <div class="admin-meta-chip">
                    <span class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-500">SLA</span>
                    <SlaBadge
                      :remaining-hours="ticket?.sla_remaining_hours ?? 0"
                      :state="ticket?.sla_health ?? 'on_track'"
                    />
                  </div>

                </div>
              </div>

              <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div class="admin-subcard">
                  <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Pelapor</p>
                  <div class="mt-3 flex items-center gap-3">
                    <div
                      class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-200 text-sm font-bold text-slate-600"
                    >
                      {{ ticket?.user.name.slice(0, 2).toUpperCase() }}
                    </div>
                    <div class="min-w-0">
                      <p class="truncate font-semibold text-slate-900">{{ ticket?.user.name }}</p>
                      <p class="text-sm text-slate-500">Pelapor tiket</p>
                    </div>
                  </div>
                </div>

                <div class="admin-subcard">
                  <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Penanggung jawab</p>
                  <div class="mt-3 flex items-center gap-3">
                    <div
                      class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-sm font-bold text-blue-700"
                    >
                      {{ adminInitials }}
                    </div>
                    <div class="min-w-0">
                      <p class="truncate font-semibold text-slate-900">
                        {{ ticket?.assigned_to?.name ?? 'Belum ditentukan' }}
                      </p>
                      <p class="text-sm text-slate-500">PIC aktif saat ini</p>
                    </div>
                  </div>
                </div>

                <div class="admin-subcard">
                  <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Dibuat</p>
                  <p class="mt-3 text-base font-semibold text-slate-900">
                    {{ formatDate(ticket?.created_at ?? null) }}
                  </p>
                </div>

                <div class="admin-subcard">
                  <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Kategori</p>
                  <p class="mt-3 text-base font-semibold text-slate-900">{{ categoryLabel }}</p>
                </div>
              </div>

              <div class="admin-subcard-muted bg-white">
                <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                    <div class="w-full max-w-[20rem]">
                      <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">
                        Ubah penanggung jawab
                      </label>
                      <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                        <select
                          v-model="selectedAssigneeId"
                          class="app-field min-w-0 flex-1"
                        >
                          <option :value="null">Belum ditugaskan</option>
                          <option v-for="agent in agents" :key="agent.id" :value="agent.id">
                            {{ agent.name }}
                          </option>
                        </select>
                        <button
                          class="btn btn-secondary rounded-xl sm:min-w-[8rem]"
                          :disabled="assigning"
                          type="button"
                          @click="updateAssignment"
                        >
                          {{ assigning ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                      </div>
                    </div>

                    <div class="min-w-0 flex-1 xl:max-w-[30rem]">
                      <div class="mb-3 flex items-center justify-between gap-3">
                        <h3 class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Lampiran</h3>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                          <span class="text-xs text-slate-400">{{ attachmentsCount }} file</span>
                          <button
                            class="btn btn-secondary rounded-xl"
                            :disabled="attachmentBusy"
                            type="button"
                            @click="openAttachmentPicker"
                          >
                            <AppIcon class="text-sm" name="upload_file" />
                            {{ attachmentBusy ? 'Mengunggah...' : 'Unggah Lampiran' }}
                          </button>
                        </div>
                      </div>
                      <div class="space-y-2">
                        <button
                          v-for="attachment in attachments"
                          :key="attachment.id"
                          class="btn btn-secondary flex w-full justify-between rounded-xl bg-white px-3 text-left text-sm text-slate-700"
                          type="button"
                          @click="downloadAttachmentFile(attachment)"
                        >
                          <span class="truncate pr-2">{{ attachment.original_name }}</span>
                          <AppIcon class="text-xs text-slate-500" name="download" />
                        </button>
                        <p v-if="attachments.length === 0" class="text-sm text-slate-500">
                          Belum ada lampiran.
                        </p>
                      </div>
                    </div>
                </div>
              </div>
            </div>
          </section>

          <section class="admin-surface flex min-h-[640px] flex-col overflow-hidden">
            <div class="admin-section-header bg-slate-50/70 sm:px-4">
              <h3 class="flex items-center gap-2 font-semibold text-slate-800">
                <AppIcon class="text-xs text-slate-400" name="forum" />
                Diskusi
              </h3>
              <div class="text-xs text-slate-500 sm:text-right">
                Aktivitas terakhir:
                {{ latestReplyAt ? formatDate(latestReplyAt) : '-' }}
              </div>
            </div>

            <div class="max-h-[42rem] flex-1 overflow-y-auto space-y-6 bg-white p-6">
              <div class="flex gap-4">
                <div class="flex-shrink-0">
                  <div
                    class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-200 text-sm font-bold text-gray-600"
                  >
                    {{ ticket?.user.name.slice(0, 2).toUpperCase() }}
                  </div>
                </div>
                <div class="max-w-4xl flex-1">
                  <div class="mb-1 flex flex-wrap items-baseline gap-2">
                    <span class="font-semibold">{{ ticket?.user.name }}</span>
                    <span class="text-xs text-slate-500">Pelapor • {{ formatDate(ticket?.created_at ?? null) }}</span>
                  </div>
                  <div
                    class="rounded-2xl rounded-tl-none bg-slate-100 p-4 text-sm leading-relaxed text-slate-800 shadow-sm"
                  >
                    <p>{{ ticket?.description }}</p>
                  </div>
                </div>
              </div>

              <template v-if="replies.length">
                <div class="my-4 flex items-center justify-center">
                  <div class="h-px w-full max-w-xs bg-slate-200"></div>
                  <span class="px-3 text-xs font-medium uppercase tracking-wider text-slate-500">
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
                    class="max-w-4xl flex-1"
                    :class="item.user.role === 'admin' ? 'flex flex-col items-end' : ''"
                  >
                    <div class="mb-1 flex flex-wrap items-baseline gap-2">
                      <span class="font-semibold">{{ item.user.name }}</span>
                      <span class="text-xs text-slate-500">
                        {{ item.user.role === 'admin' ? 'Staf Dukungan' : 'Pelapor' }} •
                        {{ formatDate(item.created_at) }}
                      </span>
                    </div>
                    <div
                      class="rounded-2xl p-4 text-sm leading-relaxed shadow-sm"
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
                class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-4 text-sm text-slate-500"
              >
                Belum ada balasan untuk tiket ini.
              </p>
            </div>

            <form class="border-t border-slate-200 bg-slate-50 p-4" @submit.prevent="sendReply">
              <div class="admin-subcard shadow-sm">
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
                  class="block min-h-[140px] w-full resize-y border-0 bg-transparent p-4 text-sm focus:ring-0"
                  placeholder="Tulis balasan di sini..."
                  rows="4"
                  @keydown="handleComposerShortcut"
                ></textarea>
                <p v-if="composerNotice" class="px-4 pb-2 text-xs text-amber-600">
                  {{ composerNotice }}
                </p>
                <div class="flex justify-end px-3 py-3">
                  <button
                    class="btn btn-primary rounded-xl"
                    :disabled="sending || !message.trim()"
                    type="submit"
                  >
                    <AppIcon class="text-sm" name="send" />
                    {{ sending ? 'Mengirim...' : 'Kirim Balasan' }}
                  </button>
                </div>
              </div>
            </form>
          </section>

          <section class="admin-surface overflow-hidden">
            <div class="admin-section-header bg-slate-50/70">
              <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-800">
                Riwayat Aktivitas
              </h3>
              <p class="mt-1 text-sm text-slate-500">
                Perubahan status, balasan, dan aktivitas penting pada tiket ini.
              </p>
            </div>
            <div class="max-h-[24rem] overflow-y-auto p-5 sm:p-6">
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
          </section>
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
        class="absolute top-24 right-6 rounded-md bg-white/90 px-3 py-2 text-sm text-slate-500 shadow-sm"
      >
        Memuat...
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import UserTopNav from '@/layouts/UserTopNav.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import SlaBadge from '@/components/SlaBadge.vue'
import { useUserTicketDetailActions } from '@/composables/useUserTicketDetailActions'
import { formatDate, ticketEventLabel } from '@/utils'
import { allowedAttachmentAccept } from '@/constants/attachments'

const route = useRoute()

const code = computed(() => String(route.params.code ?? ''))
const {
  loading,
  sending,
  sendingFeedback,
  error,
  reply,
  attachmentInput,
  attachmentBusy,
  rating,
  feedbackComment,
  ticket,
  isDone,
  hasFeedback,
  attachments,
  load,
  submitReply,
  submitFeedback,
  openAttachmentPicker,
  uploadAttachment,
  downloadAttachmentFile,
} = useUserTicketDetailActions(code)

onMounted(() => {
  void load()
})
</script>

<template>
  <div class="min-h-screen bg-background-light">
    <UserTopNav />

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <RouterLink
        class="mb-6 inline-flex items-center text-sm text-text-sub-light hover:text-primary"
        to="/user/tickets"
      >
        <AppIcon class="mr-1 text-xs" name="arrow_back" />
        Kembali ke Daftar Tiket
      </RouterLink>

      <p v-if="error" class="mb-4 text-sm text-red-600">{{ error }}</p>
      <p v-if="loading" class="mb-4 text-sm text-gray-600">Memuat...</p>

      <section v-if="ticket" class="space-y-6">
        <article class="rounded-2xl border border-gray-200 bg-white p-6">
          <div class="mb-2 flex items-center gap-3">
            <h1 class="text-2xl font-bold">{{ ticket.title }}</h1>
            <StatusBadge :status="ticket.status" />
            <PriorityBadge :priority="ticket.priority" />
          </div>
          <p class="text-sm text-text-sub-light">
            #{{ ticket.code }} • {{ formatDate(ticket.created_at) }}
          </p>
          <p class="mt-4 text-sm text-gray-700">{{ ticket.description }}</p>
          <div class="mt-4">
            <SlaBadge :remaining-hours="ticket.sla_remaining_hours" :state="ticket.sla_health" />
          </div>
        </article>

        <article class="rounded-2xl border border-gray-200 bg-white p-6">
          <h2 class="mb-4 text-lg font-semibold">Balasan</h2>

          <div class="max-h-[460px] space-y-4 overflow-y-auto pr-2">
            <div
              v-for="item in ticket.ticket_replies"
              :key="item.id"
              class="rounded-xl border border-gray-100 bg-gray-50 p-4"
            >
              <div class="mb-2 flex items-center justify-between">
                <p class="text-sm font-semibold">{{ item.user.name }}</p>
                <p class="text-xs text-text-sub-light">{{ formatDate(item.created_at) }}</p>
              </div>
              <p class="text-sm text-gray-700">{{ item.content }}</p>
            </div>
          </div>

          <form class="mt-6 space-y-4" @submit.prevent="submitReply">
            <input
              ref="attachmentInput"
              class="hidden"
              type="file"
              :accept="allowedAttachmentAccept"
              @change="uploadAttachment"
            />
            <textarea
              v-model="reply"
              class="min-h-28 w-full rounded-xl border border-gray-300 px-4 py-3"
              placeholder="Tambahkan balasan..."
            ></textarea>
            <div class="flex flex-wrap items-center gap-3 pt-1">
              <button
                class="btn btn-secondary"
                :disabled="attachmentBusy"
                type="button"
                @click="openAttachmentPicker"
              >
                {{ attachmentBusy ? 'Mengunggah...' : `Unggah Lampiran (${attachments.length})` }}
              </button>
              <button
                class="btn"
                :class="isDone ? 'btn-success' : 'btn-primary'"
                :disabled="sending || isDone"
                type="submit"
              >
                {{ isDone ? 'Tiket Sudah Selesai' : sending ? 'Mengirim...' : 'Kirim Balasan' }}
              </button>
            </div>
          </form>

          <div class="mt-4 space-y-2">
            <button
              v-for="attachment in attachments"
              :key="attachment.id"
              class="btn btn-secondary flex w-full justify-between rounded-xl bg-slate-50 px-3 text-left text-sm text-gray-700"
              type="button"
              @click="downloadAttachmentFile(attachment)"
            >
              <span class="truncate pr-2">{{ attachment.original_name }}</span>
              <AppIcon class="text-xs text-gray-500" name="download" />
            </button>
            <p v-if="attachments.length === 0" class="text-xs text-gray-500">Belum ada lampiran.</p>
          </div>
        </article>

        <article class="rounded-2xl border border-gray-200 bg-white p-6">
          <h2 class="mb-4 text-lg font-semibold">Riwayat Aktivitas</h2>
          <div class="space-y-3">
            <div
              v-for="item in ticket.events ?? []"
              :key="item.id"
              class="rounded-lg border border-gray-100 bg-gray-50 p-3"
            >
              <p class="text-sm font-medium">{{ ticketEventLabel(item.type) }}</p>
              <p class="text-xs text-text-sub-light">
                {{ item.user?.name ?? 'Sistem' }} • {{ formatDate(item.created_at) }}
              </p>
            </div>
            <p v-if="(ticket.events?.length ?? 0) === 0" class="text-sm text-text-sub-light">
              Belum ada aktivitas.
            </p>
          </div>
        </article>

        <article v-if="isDone" class="rounded-2xl border border-gray-200 bg-white p-6">
          <h2 class="mb-4 text-lg font-semibold">Penilaian Penyelesaian</h2>

          <div v-if="hasFeedback" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
            <p class="text-sm font-medium text-emerald-800">
              Terima kasih! Anda memberi nilai {{ ticket?.feedback?.rating }}/5.
            </p>
            <p v-if="ticket?.feedback?.comment" class="mt-1 text-sm text-emerald-700">
              {{ ticket.feedback.comment }}
            </p>
          </div>

          <form v-else class="space-y-3" @submit.prevent="submitFeedback">
            <label class="block text-sm font-medium">Nilai</label>
            <select
              v-model.number="rating"
              class="w-full rounded-xl border border-gray-300 px-4 py-3"
            >
              <option :value="5">5 - Sangat puas</option>
              <option :value="4">4 - Puas</option>
              <option :value="3">3 - Cukup</option>
              <option :value="2">2 - Kurang puas</option>
              <option :value="1">1 - Tidak puas</option>
            </select>
            <textarea
              v-model="feedbackComment"
              class="min-h-24 w-full rounded-xl border border-gray-300 px-4 py-3"
              placeholder="Komentar (opsional)..."
            ></textarea>
            <button
              class="btn btn-primary"
              :disabled="sendingFeedback"
              type="submit"
            >
              {{ sendingFeedback ? 'Mengirim...' : 'Kirim Penilaian' }}
            </button>
          </form>
        </article>
      </section>
    </main>
  </div>
</template>

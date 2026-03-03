<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import UserTopNav from '@/layouts/UserTopNav.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import SlaBadge from '@/components/SlaBadge.vue'
import { createReply, fetchTicket, submitTicketFeedback } from '@/api/tickets'
import type { TicketDto } from '@/types/api'
import { formatDate, ticketEventLabel } from '@/utils'

const route = useRoute()

const loading = ref(false)
const sending = ref(false)
const sendingFeedback = ref(false)
const error = ref('')
const reply = ref('')
const rating = ref<number>(5)
const feedbackComment = ref('')
const ticket = ref<TicketDto | null>(null)

const code = computed(() => String(route.params.code ?? ''))
const isDone = computed(() => ticket.value?.status === 'resolved')
const hasFeedback = computed(() => Boolean(ticket.value?.feedback))

async function load() {
  loading.value = true
  error.value = ''
  try {
    const response = await fetchTicket(code.value)
    ticket.value = response.data
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Gagal memuat tiket'
  } finally {
    loading.value = false
  }
}

async function submitReply() {
  if (isDone.value) {
    return
  }

  if (!reply.value.trim()) {
    return
  }

  sending.value = true
  try {
    await createReply(code.value, { content: reply.value })
    reply.value = ''
    await load()
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Gagal mengirim balasan'
  } finally {
    sending.value = false
  }
}

async function submitFeedback() {
  if (!ticket.value || !isDone.value || hasFeedback.value) {
    return
  }

  sendingFeedback.value = true
  try {
    await submitTicketFeedback(code.value, {
      rating: rating.value,
      comment: feedbackComment.value || undefined,
    })
    await load()
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Gagal mengirim feedback'
  } finally {
    sendingFeedback.value = false
  }
}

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
        <span class="material-symbols-outlined mr-1 text-lg">arrow_back</span>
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

          <div class="space-y-4">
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

          <form class="mt-6 space-y-3" @submit.prevent="submitReply">
            <textarea
              v-model="reply"
              class="min-h-28 w-full rounded-xl border border-gray-300 px-4 py-3"
              placeholder="Tambahkan balasan..."
            ></textarea>
            <button
              class="rounded-xl px-4 py-2.5 text-sm font-medium text-white"
              :class="isDone ? 'bg-green-600' : 'bg-primary'"
              :disabled="sending || isDone"
              type="submit"
            >
              {{ isDone ? 'Tiket Sudah Selesai' : sending ? 'Mengirim...' : 'Kirim Balasan' }}
            </button>
          </form>
        </article>

        <article class="rounded-2xl border border-gray-200 bg-white p-6">
          <h2 class="mb-4 text-lg font-semibold">Linimasa Aktivitas</h2>
          <div class="space-y-3">
            <div
              v-for="item in ticket.events ?? []"
              :key="item.id"
              class="rounded-lg border border-gray-100 bg-gray-50 p-3"
            >
              <p class="text-sm font-medium">{{ ticketEventLabel(item.type) }}</p>
              <p class="text-xs text-text-sub-light">
                {{ item.user?.name ?? 'System' }} • {{ formatDate(item.created_at) }}
              </p>
            </div>
            <p v-if="(ticket.events?.length ?? 0) === 0" class="text-sm text-text-sub-light">
              Belum ada aktivitas.
            </p>
          </div>
        </article>

        <article v-if="isDone" class="rounded-2xl border border-gray-200 bg-white p-6">
          <h2 class="mb-4 text-lg font-semibold">Feedback Penyelesaian</h2>

          <div v-if="hasFeedback" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
            <p class="text-sm font-medium text-emerald-800">
              Terima kasih! Anda memberi rating {{ ticket?.feedback?.rating }}/5.
            </p>
            <p v-if="ticket?.feedback?.comment" class="mt-1 text-sm text-emerald-700">
              {{ ticket.feedback.comment }}
            </p>
          </div>

          <form v-else class="space-y-3" @submit.prevent="submitFeedback">
            <label class="block text-sm font-medium">Rating</label>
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
              class="rounded-xl bg-primary px-4 py-2.5 text-sm font-medium text-white"
              :disabled="sendingFeedback"
              type="submit"
            >
              {{ sendingFeedback ? 'Mengirim...' : 'Kirim Feedback' }}
            </button>
          </form>
        </article>
      </section>
    </main>
  </div>
</template>

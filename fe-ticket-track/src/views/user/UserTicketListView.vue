<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import UserTopNav from '@/layouts/UserTopNav.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import SlaBadge from '@/components/SlaBadge.vue'
import type { TicketDto, TicketViewDto } from '@/types/api'
import { deleteView, fetchSavedViews, fetchTickets, saveView } from '@/api/tickets'
import { extractApiErrorMessage } from '@/security/apiError'
import { formatDate } from '@/utils'

const tickets = ref<TicketDto[]>([])
const savedViews = ref<TicketViewDto[]>([])
const selectedViewId = ref('')
const loading = ref(false)
const error = ref('')

type TicketFilters = {
  search: string
  status: '' | 'open' | 'onprogress' | 'resolved' | 'rejected'
  priority: '' | 'low' | 'medium' | 'high'
  created_from: string
  created_to: string
  sort_by: '' | 'created_at' | 'updated_at' | 'priority' | 'status'
  sort_direction: '' | 'asc' | 'desc'
}

const filters = reactive<TicketFilters>({
  search: '',
  status: '',
  priority: '',
  created_from: '',
  created_to: '',
  sort_by: 'created_at',
  sort_direction: 'desc',
})

function asString(value: unknown, fallback = ''): string {
  return typeof value === 'string' ? value : fallback
}

async function loadSavedViews() {
  try {
    const response = await fetchSavedViews()
    savedViews.value = response.data
  } catch {
    savedViews.value = []
  }
}

async function load(page = 1) {
  loading.value = true
  error.value = ''
  try {
    const response = await fetchTickets({ ...filters, page, per_page: 10 })
    tickets.value = response.data
  } catch (caughtError: unknown) {
    error.value = extractApiErrorMessage(caughtError)
  } finally {
    loading.value = false
  }
}

function ticketCardClass(status: TicketDto['status']) {
  if (status === 'resolved') {
    return 'border-green-200 bg-green-50/40 hover:shadow-md'
  }

  if (status === 'rejected') {
    return 'border-red-200 bg-red-50/30 hover:shadow-md'
  }

  return 'border-transparent bg-white hover:shadow-lg'
}

async function onSaveView() {
  const name = window.prompt('Nama tampilan filter:')?.trim()
  if (!name) {
    return
  }

  await saveView(name, { ...filters })
  await loadSavedViews()
}

async function onDeleteView() {
  const id = Number(selectedViewId.value)
  if (!id) {
    return
  }

  await deleteView(id)
  selectedViewId.value = ''
  await loadSavedViews()
}

function onApplySavedView() {
  const selected = savedViews.value.find((item) => item.id === Number(selectedViewId.value))
  if (!selected) {
    return
  }

  filters.search = asString(selected.filters.search)
  filters.status = asString(selected.filters.status) as TicketFilters['status']
  filters.priority = asString(selected.filters.priority) as TicketFilters['priority']
  filters.created_from = asString(selected.filters.created_from)
  filters.created_to = asString(selected.filters.created_to)
  filters.sort_by = asString(selected.filters.sort_by, 'created_at') as TicketFilters['sort_by']
  filters.sort_direction = asString(
    selected.filters.sort_direction,
    'desc',
  ) as TicketFilters['sort_direction']
  void load()
}

onMounted(() => {
  void loadSavedViews()
  void load()
})
</script>

<template>
  <div class="min-h-screen bg-background-light">
    <UserTopNav />

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
          <h2 class="text-2xl font-bold">Tiket Saya</h2>
          <p class="mt-1 text-sm text-text-sub-light">Kelola dan pantau status tiket Anda</p>
        </div>
        <RouterLink
          class="inline-flex items-center rounded-xl bg-primary px-5 py-3 text-sm font-medium text-white"
          to="/user/tickets/new"
        >
          <span class="material-symbols-outlined mr-2 text-xl">add</span>
          Buat Tiket
        </RouterLink>
      </div>

      <div class="mb-8 rounded-2xl bg-white p-6 shadow-card">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
          <input
            v-model="filters.search"
            class="md:col-span-3 rounded-xl border border-gray-200 px-4 py-3"
            placeholder="Cari tiket..."
            type="text"
          />

          <select
            v-model="filters.status"
            class="md:col-span-2 rounded-xl border border-gray-200 px-4 py-3"
          >
            <option value="">Semua Status</option>
            <option value="open">Terbuka</option>
            <option value="onprogress">Diproses</option>
            <option value="resolved">Selesai</option>
            <option value="rejected">Ditolak</option>
          </select>

          <select
            v-model="filters.priority"
            class="md:col-span-2 rounded-xl border border-gray-200 px-4 py-3"
          >
            <option value="">Semua Prioritas</option>
            <option value="low">Rendah</option>
            <option value="medium">Sedang</option>
            <option value="high">Tinggi</option>
          </select>

          <input
            v-model="filters.created_from"
            class="md:col-span-2 rounded-xl border border-gray-200 px-4 py-3"
            type="date"
          />

          <input
            v-model="filters.created_to"
            class="md:col-span-2 rounded-xl border border-gray-200 px-4 py-3"
            type="date"
          />

          <button
            class="md:col-span-1 rounded-xl bg-primary px-4 py-3 text-sm font-medium text-white"
            type="button"
            @click="load()"
          >
            Terapkan
          </button>

          <button
            class="md:col-span-2 rounded-xl border border-primary px-4 py-3 text-sm font-medium text-primary"
            type="button"
            @click="onSaveView"
          >
            Simpan View
          </button>
        </div>
      </div>

      <section class="mb-8 grid grid-cols-1 gap-3 md:grid-cols-12">
        <select
          v-model="selectedViewId"
          class="md:col-span-8 rounded-xl border border-gray-300 px-4 py-3"
          @change="onApplySavedView"
        >
          <option value="">Pilih Saved View</option>
          <option v-for="view in savedViews" :key="view.id" :value="String(view.id)">
            {{ view.name }}
          </option>
        </select>
        <button
          class="md:col-span-4 rounded-xl border border-red-300 px-4 py-3 text-sm font-medium text-red-700"
          type="button"
          @click="onDeleteView"
        >
          Hapus View Terpilih
        </button>
      </section>

      <p v-if="error" class="mb-4 text-sm text-red-600">{{ error }}</p>
      <p v-if="loading" class="mb-4 text-sm text-gray-600">Loading...</p>

      <div class="space-y-4">
        <RouterLink
          v-for="ticket in tickets"
          :key="ticket.id"
          :to="`/user/tickets/${ticket.code}`"
          class="block rounded-2xl border p-6 shadow-soft transition-shadow"
          :class="ticketCardClass(ticket.status)"
        >
          <div class="mb-3 flex flex-wrap items-center gap-3">
            <h3 class="text-lg font-semibold">{{ ticket.title }}</h3>
            <StatusBadge :status="ticket.status" />
            <PriorityBadge :priority="ticket.priority" />
          </div>

          <div class="mb-3 text-xs text-text-sub-light">
            <span class="font-medium">#{{ ticket.code }}</span>
            <span class="mx-2">•</span>
            <span>{{ formatDate(ticket.created_at) }}</span>
          </div>

          <p class="line-clamp-2 text-sm text-text-sub-light">{{ ticket.description }}</p>
          <div class="mt-3 text-xs text-text-sub-light">
            {{ ticket.ticket_replies_count ?? ticket.ticket_replies?.length ?? 0 }} balasan
          </div>
          <div class="mt-3">
            <SlaBadge :remaining-hours="ticket.sla_remaining_hours" :state="ticket.sla_health" />
          </div>
        </RouterLink>
      </div>
    </main>
  </div>
</template>

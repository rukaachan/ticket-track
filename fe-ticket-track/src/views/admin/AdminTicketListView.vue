<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import AdminSidebar from '@/layouts/AdminSidebar.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import SlaBadge from '@/components/SlaBadge.vue'
import { deleteView, fetchSavedViews, fetchTickets, saveView } from '@/api/tickets'
import { extractApiErrorMessage } from '@/security/apiError'
import type { TicketDto, TicketViewDto } from '@/types/api'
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
  assigned_to: '' | 'me'
  escalated: boolean
  sort_by: '' | 'created_at' | 'updated_at' | 'priority' | 'status'
  sort_direction: '' | 'asc' | 'desc'
}

const filters = reactive<TicketFilters>({
  search: '',
  status: '',
  priority: '',
  created_from: '',
  created_to: '',
  assigned_to: '',
  escalated: false,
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
    const response = await fetchTickets({ ...filters, per_page: 15, page })
    tickets.value = response.data
  } catch (caughtError: unknown) {
    error.value = extractApiErrorMessage(caughtError)
  } finally {
    loading.value = false
  }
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
  filters.assigned_to = asString(selected.filters.assigned_to) as TicketFilters['assigned_to']
  filters.escalated = String(selected.filters.escalated ?? 'false') === 'true'
  filters.sort_by = asString(selected.filters.sort_by, 'created_at') as TicketFilters['sort_by']
  filters.sort_direction = asString(
    selected.filters.sort_direction,
    'desc',
  ) as TicketFilters['sort_direction']
  void load()
}

function actionButtonClass(status: TicketDto['status']) {
  if (status === 'resolved') {
    return 'border border-green-200 bg-green-50 text-green-700'
  }

  if (status === 'rejected') {
    return 'border border-red-200 bg-red-50 text-red-700'
  }

  return 'border border-primary text-primary hover:bg-primary hover:text-white'
}

function actionLabel(status: TicketDto['status']) {
  if (status === 'resolved') {
    return 'Selesai'
  }

  if (status === 'rejected') {
    return 'Ditolak'
  }

  return 'Buka'
}

onMounted(() => {
  void loadSavedViews()
  void load()
})
</script>

<template>
  <div class="flex min-h-screen bg-background-light text-gray-900">
    <AdminSidebar />

    <main class="flex-1 p-8">
      <header class="mb-8 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Manajemen Tiket</h1>
      </header>

      <section
        class="mb-6 grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-6 md:grid-cols-12"
      >
        <input
          v-model="filters.search"
          class="md:col-span-3 rounded-xl border border-gray-300 px-4 py-3"
          placeholder="Cari tiket"
          type="text"
        />
        <select
          v-model="filters.status"
          class="md:col-span-2 rounded-xl border border-gray-300 px-4 py-3"
        >
          <option value="">Semua Status</option>
          <option value="open">Terbuka</option>
          <option value="onprogress">Diproses</option>
          <option value="resolved">Selesai</option>
          <option value="rejected">Ditolak</option>
        </select>
        <select
          v-model="filters.priority"
          class="md:col-span-2 rounded-xl border border-gray-300 px-4 py-3"
        >
          <option value="">Semua Prioritas</option>
          <option value="high">Tinggi</option>
          <option value="medium">Sedang</option>
          <option value="low">Rendah</option>
        </select>
        <input
          v-model="filters.created_from"
          class="md:col-span-2 rounded-xl border border-gray-300 px-4 py-3"
          type="date"
        />
        <input
          v-model="filters.created_to"
          class="md:col-span-2 rounded-xl border border-gray-300 px-4 py-3"
          type="date"
        />
        <select
          v-model="filters.assigned_to"
          class="md:col-span-2 rounded-xl border border-gray-300 px-4 py-3"
        >
          <option value="">Semua Assignment</option>
          <option value="me">Assigned ke Saya</option>
        </select>
        <label
          class="md:col-span-2 inline-flex items-center gap-2 rounded-xl border border-gray-300 px-4 py-3 text-sm"
        >
          <input v-model="filters.escalated" type="checkbox" />
          Hanya Eskalasi
        </label>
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
      </section>

      <section class="mb-6 grid grid-cols-1 gap-3 md:grid-cols-12">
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

      <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
        <table class="w-full border-collapse text-left">
          <thead>
            <tr class="border-b border-gray-200 bg-gray-50">
              <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-gray-500">
                ID Tiket
              </th>
              <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-gray-500">
                Judul
              </th>
              <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-gray-500">
                Pelapor
              </th>
              <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-gray-500">
                Status
              </th>
              <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-gray-500">
                Prioritas
              </th>
              <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-gray-500">
                SLA
              </th>
              <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-gray-500">
                Tanggal
              </th>
              <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-gray-500">
                Aksi
              </th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-for="ticket in tickets" :key="ticket.id" class="hover:bg-blue-50/50">
              <td class="px-6 py-5">
                <RouterLink
                  :to="`/admin/tickets/${ticket.code}`"
                  class="font-semibold text-primary hover:underline"
                  >#{{ ticket.code }}</RouterLink
                >
              </td>
              <td class="px-6 py-5">
                <div class="text-sm font-medium">{{ ticket.title }}</div>
                <div class="line-clamp-1 text-xs text-gray-500">{{ ticket.description }}</div>
              </td>
              <td class="px-6 py-5 text-sm">{{ ticket.user.name }}</td>
              <td class="px-6 py-5"><StatusBadge :status="ticket.status" /></td>
              <td class="px-6 py-5"><PriorityBadge :priority="ticket.priority" /></td>
              <td class="px-6 py-5">
                <SlaBadge
                  :remaining-hours="ticket.sla_remaining_hours"
                  :state="ticket.sla_health"
                />
              </td>
              <td class="px-6 py-5 text-sm">{{ formatDate(ticket.created_at) }}</td>
              <td class="px-6 py-5">
                <RouterLink
                  :to="`/admin/tickets/${ticket.code}`"
                  class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm transition-colors"
                  :class="actionButtonClass(ticket.status)"
                >
                  <span class="material-symbols-outlined text-[18px]">reply</span>
                  {{ actionLabel(ticket.status) }}
                </RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </section>
    </main>
  </div>
</template>

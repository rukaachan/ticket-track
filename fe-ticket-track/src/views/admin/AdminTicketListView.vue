<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AdminSidebar from '@/layouts/AdminSidebar.vue'
import PaginationControls from '@/components/PaginationControls.vue'
import SaveViewModal from '@/components/SaveViewModal.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import SlaBadge from '@/components/SlaBadge.vue'
import { useTicketListView } from '@/composables/useTicketListView'
import type { TicketDto } from '@/types/api'
import { formatDate } from '@/utils'

const showAdvancedFilters = ref(false)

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

function asString(value: unknown, fallback = ''): string {
  return typeof value === 'string' ? value : fallback
}

const {
  tickets,
  savedViews,
  selectedViewId,
  loading,
  error,
  currentPage,
  lastPage,
  total,
  showSaveViewModal,
  lastUpdatedAt,
  filters,
  loadSavedViews,
  load,
  onSaveView,
  onDeleteView,
  onApplySavedView,
} = useTicketListView<TicketFilters>({
  initialFilters: {
    search: '',
    status: '',
    priority: '',
    created_from: '',
    created_to: '',
    assigned_to: '',
    escalated: false,
    sort_by: 'created_at',
    sort_direction: 'desc',
  },
  perPage: 15,
  filterCoercers: {
    search: (value) => asString(value),
    status: (value) => asString(value) as TicketFilters['status'],
    priority: (value) => asString(value) as TicketFilters['priority'],
    created_from: (value) => asString(value),
    created_to: (value) => asString(value),
    assigned_to: (value) => asString(value) as TicketFilters['assigned_to'],
    escalated: (value) => String(value ?? 'false') === 'true',
    sort_by: (value) => asString(value, 'created_at') as TicketFilters['sort_by'],
    sort_direction: (value) => asString(value, 'desc') as TicketFilters['sort_direction'],
  },
})

function actionButtonClass(status: TicketDto['status']) {
  if (status === 'resolved') {
    return 'btn-secondary border-green-200 bg-green-50 text-green-700 hover:border-green-300 hover:bg-green-100'
  }

  if (status === 'rejected') {
    return 'btn-destructive'
  }

  return 'btn-primary'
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
  <div class="admin-shell">
    <AdminSidebar />

    <main class="admin-main">
      <header class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="admin-page-title">Manajemen Tiket</h1>
          <p class="admin-page-subtitle">Kelola tiket dengan filter, saved view, dan aksi cepat.</p>
        </div>
      </header>

      <section class="admin-surface mb-6 p-5 sm:p-6">
        <h2 class="mb-4 text-sm font-semibold text-slate-800">Filter Tiket</h2>

        <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
          <div class="md:col-span-4">
            <label class="sr-only" for="ticket-search">Cari tiket</label>
            <input
              id="ticket-search"
              v-model="filters.search"
              class="admin-input"
              placeholder="Cari tiket"
              type="text"
            />
          </div>

          <div class="md:col-span-2">
            <label class="sr-only" for="ticket-status">Status tiket</label>
            <select
              id="ticket-status"
              v-model="filters.status"
              class="admin-input"
            >
              <option value="">Semua Status</option>
              <option value="open">Terbuka</option>
              <option value="onprogress">Diproses</option>
              <option value="resolved">Selesai</option>
              <option value="rejected">Ditolak</option>
            </select>
          </div>

          <div class="md:col-span-2">
            <label class="sr-only" for="ticket-priority">Prioritas tiket</label>
            <select
              id="ticket-priority"
              v-model="filters.priority"
              class="admin-input"
            >
              <option value="">Semua Prioritas</option>
              <option value="high">Tinggi</option>
              <option value="medium">Sedang</option>
              <option value="low">Rendah</option>
            </select>
          </div>
          <div class="md:col-span-3 lg:col-span-2">
            <button
              class="btn btn-secondary w-full rounded-xl"
              type="button"
              :aria-expanded="showAdvancedFilters"
              aria-controls="advanced-ticket-filters"
              @click="showAdvancedFilters = !showAdvancedFilters"
            >
              {{ showAdvancedFilters ? 'Tutup Filter' : 'Filter Lanjutan' }}
            </button>
          </div>

          <div class="md:col-span-3 lg:col-span-2">
            <button
              class="btn btn-primary w-full rounded-xl"
              type="button"
              @click="load(1)"
            >
              Terapkan
            </button>
          </div>
        </div>

        <div
          v-show="showAdvancedFilters"
          id="advanced-ticket-filters"
          class="mt-4 space-y-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4"
        >
          <h3 class="text-sm font-semibold text-slate-700">Filter Lanjutan</h3>

          <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-3">
              <label class="mb-1 block text-xs font-medium text-slate-600" for="ticket-created-from"
                >Dari Tanggal</label
              >
              <input
                id="ticket-created-from"
                v-model="filters.created_from"
                class="admin-input"
                type="date"
              />
            </div>

            <div class="md:col-span-3">
              <label class="mb-1 block text-xs font-medium text-slate-600" for="ticket-created-to"
                >Sampai Tanggal</label
              >
              <input
                id="ticket-created-to"
                v-model="filters.created_to"
                class="admin-input"
                type="date"
              />
            </div>

            <div class="md:col-span-3">
              <label class="mb-1 block text-xs font-medium text-slate-600" for="ticket-assigned"
                >Penugasan</label
              >
              <select
                id="ticket-assigned"
                v-model="filters.assigned_to"
                class="admin-input"
              >
                <option value="">Semua Penugasan</option>
                <option value="me">Ditugaskan ke Saya</option>
              </select>
            </div>

            <div class="md:col-span-3">
              <span class="mb-1 block text-xs font-medium text-slate-600">Status</span>
              <label
                class="h-11 inline-flex w-full items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm whitespace-nowrap"
              >
                <input
                  v-model="filters.escalated"
                  class="h-4 w-4 rounded border-gray-300 text-primary focus-visible:ring-2 focus-visible:ring-primary/30"
                  type="checkbox"
                />
                Hanya yang Mendesak
              </label>
            </div>
          </div>

          <div class="border-t border-slate-200 pt-4">
            <h3 class="mb-3 text-sm font-semibold text-slate-700">Saved View</h3>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
              <button
                class="btn btn-secondary w-full md:col-span-3 rounded-xl whitespace-nowrap"
                type="button"
                @click="showSaveViewModal = true"
              >
                Simpan View
              </button>

              <div class="md:col-span-6">
                <label class="sr-only" for="saved-view-select">Pilih saved view</label>
                <select
                  id="saved-view-select"
                  v-model="selectedViewId"
                  class="admin-input"
                  @change="onApplySavedView"
                >
                  <option value="">Pilih Saved View</option>
                  <option v-for="view in savedViews" :key="view.id" :value="String(view.id)">
                    {{ view.name }}
                  </option>
                </select>
              </div>

              <button
                class="btn btn-destructive w-full md:col-span-3 rounded-xl whitespace-nowrap"
                :disabled="!selectedViewId"
                type="button"
                @click="onDeleteView"
              >
                Hapus View Terpilih
              </button>
            </div>
          </div>
        </div>
      </section>

      <section class="admin-surface overflow-hidden">
        <p v-if="lastUpdatedAt" class="px-4 pt-4 text-xs text-slate-500">
          Terakhir diperbarui: {{ formatDate(lastUpdatedAt) }}
        </p>
        <div v-if="error" class="mx-4 mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
          {{ error }}
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-[980px] w-full border-collapse text-left">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/80">
                <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500">ID Tiket</th>
                <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Judul</th>
                <th class="hidden px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500 xl:table-cell">
                  Pelapor
                </th>
                <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Prioritas</th>
                <th class="hidden px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500 xl:table-cell">
                  Batas Waktu
                </th>
                <th class="hidden px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500 lg:table-cell">
                  Tanggal
                </th>
                <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <template v-if="loading">
                <tr>
                  <td colspan="8" class="px-6 py-8 text-sm text-slate-500">Memuat data tiket...</td>
                </tr>
              </template>

              <template v-else-if="tickets.length === 0">
                <tr>
                  <td colspan="8" class="px-6 py-8 text-sm text-slate-500">
                    Belum ada tiket yang cocok dengan filter saat ini.
                    <RouterLink class="ml-2 text-primary hover:underline" to="/admin/dashboard">
                      Lihat ringkasan dashboard
                    </RouterLink>
                  </td>
                </tr>
              </template>

              <template v-else>
                <tr v-for="ticket in tickets" :key="ticket.id" class="hover:bg-blue-50/50">
                  <td class="px-6 py-5">
                    <RouterLink
                      :to="`/admin/tickets/${ticket.code}`"
                      class="font-semibold text-primary transition-colors duration-200 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                      >#{{ ticket.code }}</RouterLink
                    >
                  </td>
                  <td class="px-6 py-5">
                    <div class="text-sm font-medium">{{ ticket.title }}</div>
                    <div class="line-clamp-1 text-xs text-gray-500">{{ ticket.description }}</div>
                  </td>
                  <td class="hidden px-6 py-5 text-sm xl:table-cell">{{ ticket.user.name }}</td>
                  <td class="px-6 py-5"><StatusBadge :status="ticket.status" /></td>
                  <td class="px-6 py-5"><PriorityBadge :priority="ticket.priority" /></td>
                  <td class="hidden px-6 py-5 xl:table-cell">
                    <SlaBadge
                      :remaining-hours="ticket.sla_remaining_hours"
                      :state="ticket.sla_health"
                    />
                  </td>
                  <td class="hidden px-6 py-5 text-sm lg:table-cell">{{ formatDate(ticket.created_at) }}</td>
                  <td class="px-6 py-5">
                    <RouterLink
                      :to="`/admin/tickets/${ticket.code}`"
                      class="btn inline-flex items-center rounded-xl"
                      :class="actionButtonClass(ticket.status)"
                    >
                      <span class="material-symbols-outlined text-[18px]">reply</span>
                      {{ actionLabel(ticket.status) }}
                    </RouterLink>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </section>

      <PaginationControls
        :current-page="currentPage"
        :last-page="lastPage"
        :total="total"
        @change="load"
      />

      <SaveViewModal
        :open="showSaveViewModal"
        @close="showSaveViewModal = false"
        @submit="onSaveView"
      />
    </main>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import UserTopNav from '@/layouts/UserTopNav.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import SlaBadge from '@/components/SlaBadge.vue'
import PaginationControls from '@/components/PaginationControls.vue'
import SaveViewModal from '@/components/SaveViewModal.vue'
import { useTicketListView } from '@/composables/useTicketListView'
import type { TicketDto } from '@/types/api'
import { formatDate } from '@/utils'

type TicketFilters = {
  search: string
  status: '' | 'open' | 'onprogress' | 'resolved' | 'rejected'
  priority: '' | 'low' | 'medium' | 'high'
  created_from: string
  created_to: string
  sort_by: '' | 'created_at' | 'updated_at' | 'priority' | 'status'
  sort_direction: '' | 'asc' | 'desc'
}

function asString(value: unknown, fallback = ''): string {
  return typeof value === 'string' ? value : fallback
}

const initialFilters: TicketFilters = {
  search: '',
  status: '',
  priority: '',
  created_from: '',
  created_to: '',
  sort_by: 'created_at',
  sort_direction: 'desc',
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
  initialFilters,
  perPage: 10,
  filterCoercers: {
    search: (value) => asString(value),
    status: (value) => asString(value) as TicketFilters['status'],
    priority: (value) => asString(value) as TicketFilters['priority'],
    created_from: (value) => asString(value),
    created_to: (value) => asString(value),
    sort_by: (value) => asString(value, 'created_at') as TicketFilters['sort_by'],
    sort_direction: (value) => asString(value, 'desc') as TicketFilters['sort_direction'],
  },
})

const showAdvancedFilters = ref(false)

function ticketCardClass(status: TicketDto['status']) {
  if (status === 'resolved') {
    return 'border-green-200 bg-green-50/40 hover:shadow-md'
  }

  if (status === 'rejected') {
    return 'border-red-200 bg-red-50/30 hover:shadow-md'
  }

  return 'border-transparent bg-white hover:shadow-lg'
}

const hasAdvancedFilters = computed(
  () => Boolean(filters.created_from || filters.created_to || selectedViewId.value),
)

function applyFilters() {
  void load(1)
}

function toggleAdvancedFilters() {
  showAdvancedFilters.value = !showAdvancedFilters.value
}

function resetFilters() {
  Object.assign(filters, initialFilters)
  selectedViewId.value = ''
  showAdvancedFilters.value = false
  void load(1)
}

onMounted(() => {
  void loadSavedViews()
  void load()
  showAdvancedFilters.value = hasAdvancedFilters.value
})
</script>

<template>
  <div class="min-h-screen bg-background-light">
    <UserTopNav />

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
      <div class="mb-6 flex flex-col gap-4 lg:mb-8 lg:flex-row lg:items-end lg:justify-between">
        <div class="space-y-1">
          <p class="text-xs font-semibold uppercase tracking-[0.22em] text-primary">Workspace</p>
          <h2 class="text-3xl font-bold tracking-tight text-slate-900">Tiket Saya</h2>
          <p class="text-sm text-text-sub-light">Kelola dan pantau status tiket Anda</p>
        </div>
        <RouterLink
          class="btn btn-primary w-full sm:w-auto"
          to="/user/tickets/new"
        >
          <span class="material-symbols-outlined mr-2 text-xl">add</span>
          Buat Tiket
        </RouterLink>
      </div>

      <section class="mb-6 rounded-[1.75rem] border border-slate-200 bg-white p-4 shadow-soft sm:p-5 lg:mb-8 lg:p-6">
        <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1.5fr)_repeat(2,minmax(0,0.9fr))_auto]">
          <input
            v-model="filters.search"
            class="h-12 rounded-2xl border border-slate-200 bg-white px-4 text-sm text-slate-900 transition-colors duration-200 placeholder:text-slate-400 focus-visible:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20"
            placeholder="Cari tiket..."
            type="text"
          />

          <select
            v-model="filters.status"
            class="h-12 rounded-2xl border border-slate-200 bg-white px-4 text-sm text-slate-900 transition-colors duration-200 focus-visible:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20"
          >
            <option value="">Semua Status</option>
            <option value="open">Terbuka</option>
            <option value="onprogress">Diproses</option>
            <option value="resolved">Selesai</option>
            <option value="rejected">Ditolak</option>
          </select>

          <select
            v-model="filters.priority"
            class="h-12 rounded-2xl border border-slate-200 bg-white px-4 text-sm text-slate-900 transition-colors duration-200 focus-visible:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20"
          >
            <option value="">Semua Prioritas</option>
            <option value="low">Rendah</option>
            <option value="medium">Sedang</option>
            <option value="high">Tinggi</option>
          </select>

          <button
            class="btn btn-primary"
            type="button"
            @click="applyFilters"
          >
            Terapkan
          </button>
        </div>

        <div class="mt-3 flex flex-col gap-3 border-t border-slate-100 pt-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
          <div class="flex flex-wrap items-center gap-2">
            <button
              class="btn btn-secondary min-h-11 rounded-xl"
              type="button"
              @click="toggleAdvancedFilters"
            >
              <span class="material-symbols-outlined mr-2 text-lg">
                {{ showAdvancedFilters ? 'filter_list_off' : 'filter_alt' }}
              </span>
              Filter Lanjutan
            </button>
            <button
              class="btn btn-ghost min-h-11 rounded-xl"
              type="button"
              @click="resetFilters"
            >
              Reset
            </button>
          </div>
          <button
            class="btn btn-secondary min-h-11 rounded-xl border-blue-200 bg-blue-50 text-primary hover:bg-blue-100"
            type="button"
            @click="showSaveViewModal = true"
          >
            <span class="material-symbols-outlined mr-2 text-lg">bookmark_add</span>
            Simpan View
          </button>
        </div>

        <div v-if="showAdvancedFilters" class="mt-4 space-y-4 border-t border-slate-100 pt-4">
          <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
            <label class="space-y-2 text-sm font-medium text-slate-700">
              <span>Dari tanggal</span>
              <input
                v-model="filters.created_from"
                class="h-12 w-full rounded-2xl border border-slate-200 bg-white px-4 text-sm text-slate-900 transition-colors duration-200 focus-visible:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20"
                type="date"
              />
            </label>

            <label class="space-y-2 text-sm font-medium text-slate-700">
              <span>Sampai tanggal</span>
              <input
                v-model="filters.created_to"
                class="h-12 w-full rounded-2xl border border-slate-200 bg-white px-4 text-sm text-slate-900 transition-colors duration-200 focus-visible:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20"
                type="date"
              />
            </label>
          </div>

          <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
              <div>
                <h3 class="text-sm font-semibold text-slate-800">Saved View</h3>
                <p class="text-sm text-slate-500">Simpan kombinasi filter yang sering dipakai.</p>
              </div>
              <span
                v-if="hasAdvancedFilters"
                class="inline-flex w-fit rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-primary"
              >
                Filter aktif
              </span>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_auto]">
              <select
                v-model="selectedViewId"
                class="h-12 rounded-2xl border border-slate-200 bg-white px-4 text-sm text-slate-900 transition-colors duration-200 focus-visible:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20"
                @change="onApplySavedView"
              >
                <option value="">Pilih Saved View</option>
                <option v-for="view in savedViews" :key="view.id" :value="String(view.id)">
                  {{ view.name }}
                </option>
              </select>
              <button
                class="btn btn-destructive"
                :disabled="!selectedViewId"
                type="button"
                @click="onDeleteView"
              >
                Hapus View
              </button>
            </div>
          </div>
        </div>
      </section>

      <p v-if="error" class="mb-4 text-sm text-red-600">{{ error }}</p>
      <p v-if="loading" class="mb-4 text-sm text-gray-600">Memuat...</p>
      <p v-if="lastUpdatedAt" class="mb-4 text-xs text-gray-500">
        Terakhir diperbarui: {{ formatDate(lastUpdatedAt) }}
      </p>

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

        <div
          v-if="!loading && tickets.length === 0"
          class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center"
        >
          <p class="text-sm text-slate-600">Belum ada tiket sesuai filter Anda.</p>
          <RouterLink
            class="btn btn-primary mt-3"
            to="/user/tickets/new"
          >
            Buat Tiket Baru
          </RouterLink>
        </div>
      </div>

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

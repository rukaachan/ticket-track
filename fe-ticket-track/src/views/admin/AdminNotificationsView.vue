<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  fetchNotifications,
  markAllNotificationsAsRead,
  markNotificationAsRead,
} from '@/api/notifications'
import AdminSidebar from '@/layouts/AdminSidebar.vue'
import type { NotificationDto } from '@/types/api'
import { formatDate } from '@/utils'

const notifications = ref<NotificationDto[]>([])
const loading = ref(false)
const error = ref('')
const lastUpdatedAt = ref('')

async function load() {
  loading.value = true
  error.value = ''
  try {
    const response = await fetchNotifications(false)
    notifications.value = response.data
    lastUpdatedAt.value = new Date().toISOString()
  } catch {
    error.value = 'Gagal memuat notifikasi'
  } finally {
    loading.value = false
  }
}

async function readOne(item: NotificationDto) {
  if (item.read_at) {
    return
  }

  await markNotificationAsRead(item.id)
  await load()
}

async function readAll() {
  await markAllNotificationsAsRead()
  await load()
}

onMounted(() => {
  void load()
})
</script>

<template>
  <div class="admin-shell">
    <AdminSidebar />

    <main class="admin-main">
      <header class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="admin-page-title">Notifikasi</h1>
          <p class="admin-page-subtitle">Kelola notifikasi tiket dan update terbaru.</p>
        </div>
        <button
          class="btn btn-secondary"
          type="button"
          @click="readAll"
        >
          Tandai semua dibaca
        </button>
      </header>

      <p
        v-if="error"
        class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
      >
        {{ error }}
      </p>
      <p v-if="loading" class="mb-4 text-sm text-slate-500">Memuat...</p>
      <p v-if="lastUpdatedAt" class="mb-4 text-xs text-slate-500">
        Terakhir diperbarui: {{ formatDate(lastUpdatedAt) }}
      </p>

      <section class="space-y-3">
        <article
          v-for="item in notifications"
          :key="item.id"
          class="admin-surface p-4"
          :class="
            item.read_at
              ? 'border-slate-100 bg-white/80'
              : 'border-blue-100 bg-blue-50/50'
          "
        >
          <div class="flex items-start justify-between gap-4">
            <div>
              <h3 class="text-sm font-semibold text-slate-800">{{ item.title }}</h3>
              <p v-if="item.body" class="mt-1 text-sm text-slate-500">{{ item.body }}</p>
              <p class="mt-2 text-xs text-slate-500">{{ formatDate(item.created_at) }}</p>
              <RouterLink
                v-if="item.data.ticket_code"
                class="mt-2 inline-block text-xs font-medium text-primary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                :to="`/admin/tickets/${String(item.data.ticket_code)}`"
              >
                Buka tiket
              </RouterLink>
            </div>
            <button
              v-if="!item.read_at"
              class="btn btn-secondary btn-sm"
              type="button"
              @click="readOne(item)"
            >
              Tandai dibaca
            </button>
          </div>
        </article>

        <p v-if="!loading && notifications.length === 0" class="text-sm text-slate-500">
          Belum ada notifikasi. Cek
          <RouterLink class="font-medium text-primary hover:underline" to="/admin/tickets"
            >manajemen tiket</RouterLink
          >
          untuk aktivitas terbaru.
        </p>
      </section>
    </main>
  </div>
</template>

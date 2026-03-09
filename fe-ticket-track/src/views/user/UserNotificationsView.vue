<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  fetchNotifications,
  markAllNotificationsAsRead,
  markNotificationAsRead,
} from '@/api/notifications'
import UserTopNav from '@/layouts/UserTopNav.vue'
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
  <div class="min-h-screen bg-background-light">
    <UserTopNav />

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <header class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Notifikasi</h1>
        <button
          class="btn btn-secondary"
          type="button"
          @click="readAll"
        >
          Tandai semua dibaca
        </button>
      </header>

      <p v-if="error" class="mb-4 text-sm text-red-600">{{ error }}</p>
      <p v-if="loading" class="mb-4 text-sm text-gray-600">Memuat...</p>
      <p v-if="lastUpdatedAt" class="mb-4 text-xs text-gray-500">
        Terakhir diperbarui: {{ formatDate(lastUpdatedAt) }}
      </p>

      <section class="space-y-3">
        <article
          v-for="item in notifications"
          :key="item.id"
          class="rounded-xl border bg-white p-4"
          :class="item.read_at ? 'border-gray-200' : 'border-blue-200 bg-blue-50/40'"
        >
          <div class="flex items-start justify-between gap-4">
            <div>
              <h3 class="text-sm font-semibold">{{ item.title }}</h3>
              <p v-if="item.body" class="mt-1 text-sm text-gray-600">{{ item.body }}</p>
              <p class="mt-2 text-xs text-gray-500">{{ formatDate(item.created_at) }}</p>
              <RouterLink
                v-if="item.data.ticket_code"
                class="mt-2 inline-block text-xs font-medium text-primary hover:underline"
                :to="`/user/tickets/${String(item.data.ticket_code)}`"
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

        <p v-if="!loading && notifications.length === 0" class="text-sm text-gray-500">
          Belum ada notifikasi. Lihat
          <RouterLink class="font-medium text-primary hover:underline" to="/user/tickets"
            >daftar tiket</RouterLink
          >
          Anda untuk update terbaru.
        </p>
      </section>
    </main>
  </div>
</template>

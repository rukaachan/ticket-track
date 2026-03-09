<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { fetchUnreadNotificationCount } from '@/api/notifications'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const auth = useAuthStore()
const unreadCount = ref(0)
let pollingTimer: ReturnType<typeof setInterval> | null = null

const notificationsPath = computed(() => {
  if (auth.user?.role === 'admin') {
    return '/admin/notifications'
  }

  return '/user/notifications'
})

async function loadUnreadCount() {
  try {
    const response = await fetchUnreadNotificationCount()
    unreadCount.value = response.data.unread_count
  } catch {
    unreadCount.value = 0
  }
}

async function onClick() {
  await router.push(notificationsPath.value)
}

onMounted(() => {
  void loadUnreadCount()

  pollingTimer = setInterval(() => {
    void loadUnreadCount()
  }, 15000)
})

onUnmounted(() => {
  if (pollingTimer) {
    clearInterval(pollingTimer)
    pollingTimer = null
  }
})
</script>

<template>
  <button
    aria-label="Buka notifikasi"
    class="btn-icon relative"
    type="button"
    @click="onClick"
  >
    <span class="material-symbols-outlined relative top-[-2px] block text-[21px] leading-[1]"
      >notifications</span
    >
    <span
      v-if="unreadCount > 0"
      class="absolute right-[9px] top-[9px] block h-2.5 w-2.5 rounded-full bg-red-500 ring-2 ring-white"
    ></span>
  </button>
</template>

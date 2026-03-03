<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { fetchUnreadNotificationCount } from '@/api/notifications'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const auth = useAuthStore()
const unreadCount = ref(0)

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
})
</script>

<template>
  <button
    class="relative inline-flex h-10 w-10 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100"
    type="button"
    @click="onClick"
  >
    <span class="material-symbols-outlined relative top-[-2px] block text-[21px] leading-[1]"
      >notifications</span
    >
    <span
      v-if="unreadCount > 0"
      class="absolute top-[9px] right-[9px] block h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"
    ></span>
  </button>
</template>

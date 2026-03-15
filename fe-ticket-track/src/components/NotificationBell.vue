<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import { fetchUnreadNotificationCount } from '@/api/notifications'
import { useAuthStore } from '@/stores/auth'

const props = withDefaults(
  defineProps<{
    initialUnreadCount?: number | null
    deferInitialLoad?: boolean
    skipInitialLoad?: boolean
    pollingIntervalMs?: number
    startPollingOnMount?: boolean
  }>(),
  {
    initialUnreadCount: null,
    deferInitialLoad: false,
    skipInitialLoad: false,
    pollingIntervalMs: 30000,
    startPollingOnMount: true,
  },
)

const router = useRouter()
const auth = useAuthStore()
const unreadCount = ref(props.initialUnreadCount ?? 0)
let pollingTimer: ReturnType<typeof setInterval> | null = null
let initialLoadTimer: ReturnType<typeof setTimeout> | null = null
let visibilityHandler: (() => void) | null = null

const notificationsPath = computed(() => {
  if (auth.user?.role === 'admin') {
    return '/admin/notifications'
  }

  return '/user/notifications'
})

const accessibleLabel = computed(() => {
  if (unreadCount.value > 0) {
    return `Buka notifikasi, ${unreadCount.value} belum dibaca`
  }

  return 'Buka notifikasi'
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

function stopPolling() {
  if (pollingTimer) {
    clearInterval(pollingTimer)
    pollingTimer = null
  }
}

function startPolling() {
  stopPolling()

  pollingTimer = setInterval(() => {
    if (document.hidden) {
      return
    }

    void loadUnreadCount()
  }, props.pollingIntervalMs)
}

function scheduleInitialLoad() {
  if (!props.deferInitialLoad) {
    void loadUnreadCount()
    return
  }

  initialLoadTimer = setTimeout(() => {
    void loadUnreadCount()
    initialLoadTimer = null
  }, 1000)
}

watch(
  () => props.initialUnreadCount,
  (value) => {
    if (value === null) {
      return
    }

    unreadCount.value = value

    if (initialLoadTimer) {
      clearTimeout(initialLoadTimer)
      initialLoadTimer = null
    }
  },
)

onMounted(() => {
  if (!props.skipInitialLoad && props.initialUnreadCount === null) {
    scheduleInitialLoad()
  }

  visibilityHandler = () => {
    if (!document.hidden) {
      void loadUnreadCount()
    }
  }

  document.addEventListener('visibilitychange', visibilityHandler)

  if (props.startPollingOnMount) {
    startPolling()
  }
})

onUnmounted(() => {
  stopPolling()

  if (initialLoadTimer) {
    clearTimeout(initialLoadTimer)
    initialLoadTimer = null
  }

  if (visibilityHandler) {
    document.removeEventListener('visibilitychange', visibilityHandler)
    visibilityHandler = null
  }
})
</script>

<template>
  <button
    class="btn-icon relative"
    type="button"
    :aria-label="accessibleLabel"
    @click="onClick"
  >
    <AppIcon name="notifications" />
    <span
      v-if="unreadCount > 0"
      class="absolute right-[9px] top-[9px] block h-2.5 w-2.5 rounded-full bg-red-500 ring-2 ring-white"
    ></span>
  </button>
  <span class="sr-only" aria-live="polite">{{ accessibleLabel }}</span>
</template>

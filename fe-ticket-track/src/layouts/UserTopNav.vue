<script setup lang="ts">
import { useRouter } from 'vue-router'
import AppLogo from '@/components/AppLogo.vue'
import AvatarChip from '@/components/AvatarChip.vue'
import NotificationBell from '@/components/NotificationBell.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

async function onLogout() {
  await auth.logout()
  await router.push('/login')
}
</script>

<template>
  <header class="border-b border-border-light bg-card-light">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
      <AppLogo />

      <div class="flex items-center gap-4">
        <NotificationBell />
        <AvatarChip />
        <button
          class="rounded-lg border border-border-light px-3 py-1.5 text-sm"
          type="button"
          @click="onLogout"
        >
          Keluar
        </button>
      </div>
    </div>
  </header>
</template>

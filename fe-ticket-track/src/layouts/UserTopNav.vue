<script setup lang="ts">
import { useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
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

async function onOpenProfile() {
  await router.push('/user/profile')
}
</script>

<template>
  <header class="border-b border-slate-200/80 bg-white/90 backdrop-blur-sm">
    <div class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
      <AppLogo />

      <div class="flex items-center gap-2 sm:gap-3">
        <NotificationBell />
        <AvatarChip @click="onOpenProfile" />
        <button
          class="btn btn-destructive rounded-xl px-3.5"
          type="button"
          @click="onLogout"
        >
          <AppIcon name="logout" />
          Keluar
        </button>
      </div>
    </div>
  </header>
</template>

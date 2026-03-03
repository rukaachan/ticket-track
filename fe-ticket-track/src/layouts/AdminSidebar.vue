<script setup lang="ts">
import { useRouter } from 'vue-router'
import AppLogo from '@/components/AppLogo.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

async function onLogout() {
  await auth.logout()
  await router.push('/login')
}
</script>

<template>
  <aside
    class="hidden h-screen w-72 flex-col border-r border-border-light bg-surface-light md:flex"
  >
    <div class="h-20 flex items-center px-8">
      <AppLogo icon="dataset" />
    </div>

    <nav class="flex-1 space-y-2 px-4 py-8">
      <RouterLink
        class="flex items-center gap-3 rounded-xl px-4 py-3.5 text-gray-600 hover:bg-gray-50"
        active-class="border border-blue-100 bg-blue-50 text-primary"
        to="/admin/dashboard"
      >
        <span class="material-symbols-outlined text-[20px]">dashboard</span>
        <span class="font-medium">Dashboard</span>
      </RouterLink>
      <RouterLink
        class="flex items-center gap-3 rounded-xl px-4 py-3.5 text-gray-600 hover:bg-gray-50"
        active-class="border border-blue-100 bg-blue-50 text-primary"
        to="/admin/tickets"
      >
        <span class="material-symbols-outlined text-[20px]">confirmation_number</span>
        <span class="font-medium">Tiket</span>
      </RouterLink>
      <RouterLink
        class="flex items-center gap-3 rounded-xl px-4 py-3.5 text-gray-600 hover:bg-gray-50"
        active-class="border border-blue-100 bg-blue-50 text-primary"
        to="/admin/notifications"
      >
        <span class="material-symbols-outlined text-[20px]">notifications</span>
        <span class="font-medium">Notifikasi</span>
      </RouterLink>
    </nav>

    <div class="border-t border-border-light p-6">
      <button
        class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-gray-600 transition-colors hover:bg-red-50 hover:text-red-600"
        type="button"
        @click="onLogout"
      >
        <span class="material-symbols-outlined text-[20px]">logout</span>
        <span class="font-medium">Keluar</span>
      </button>
    </div>
  </aside>
</template>

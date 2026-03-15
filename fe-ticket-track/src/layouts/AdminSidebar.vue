<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue'
import { useRouter } from 'vue-router'
import AppLogo from '@/components/AppLogo.vue'
import { useAdminSidebarStore } from '@/stores/adminSidebar'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const sidebar = useAdminSidebarStore()

const navItems = [
  {
    to: '/admin/dashboard',
    icon: 'dashboard',
    label: 'Dashboard',
  },
  {
    to: '/admin/tickets',
    icon: 'confirmation_number',
    label: 'Tiket',
  },
  {
    to: '/admin/notifications',
    icon: 'notifications',
    label: 'Notifikasi',
  },
] as const

async function onLogout() {
  await auth.logout()
  await router.push('/login')
}
</script>

<template>
  <aside
    class="hidden h-screen shrink-0 flex-col border-r border-border-light bg-surface-light transition-[width] duration-300 ease-out md:flex"
    :class="sidebar.collapsed ? 'w-24' : 'w-56'"
  >
    <div class="flex h-20 items-center px-4" :class="sidebar.collapsed ? 'justify-center' : 'justify-start px-6'">
      <AppLogo icon="dataset" :compact="sidebar.collapsed" />
    </div>

    <nav class="flex-1 space-y-2 px-2.5 py-8">
      <RouterLink
        v-for="item in navItems"
        :key="item.to"
        class="flex items-center rounded-xl px-4 py-3.5 text-gray-600 transition-[padding,background-color] duration-300 ease-out hover:bg-gray-50"
        :class="sidebar.collapsed ? 'justify-center' : 'gap-3'"
        active-class="border border-blue-100 bg-blue-50 text-primary"
        :to="item.to"
        :aria-label="item.label"
        :title="sidebar.collapsed ? item.label : undefined"
      >
        <AppIcon :name="item.icon" />
        <span
          class="overflow-hidden whitespace-nowrap font-medium transition-[max-width,opacity,transform] duration-300 ease-out"
          :class="sidebar.collapsed ? 'max-w-0 translate-x-[-6px] opacity-0' : 'max-w-[8rem] translate-x-0 opacity-100'"
        >{{ item.label }}</span>
      </RouterLink>
    </nav>

    <div class="border-t border-border-light p-6">
      <button
        class="btn btn-destructive rounded-xl px-4 py-3 transition-[padding] duration-300 ease-out"
        :class="sidebar.collapsed ? 'w-auto justify-center px-3' : 'w-full justify-start'"
        type="button"
        :aria-label="sidebar.collapsed ? 'Keluar' : undefined"
        :title="sidebar.collapsed ? 'Keluar' : undefined"
        @click="onLogout"
      >
        <AppIcon name="logout" />
        <span
          class="overflow-hidden whitespace-nowrap font-medium transition-[max-width,opacity,transform] duration-300 ease-out"
          :class="sidebar.collapsed ? 'max-w-0 translate-x-[-6px] opacity-0' : 'max-w-[6rem] translate-x-0 opacity-100'"
        >Keluar</span>
      </button>
    </div>
  </aside>
</template>

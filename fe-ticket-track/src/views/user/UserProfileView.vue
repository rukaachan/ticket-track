<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import UserTopNav from '@/layouts/UserTopNav.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const profileFields = computed(() => [
  { label: 'Nama', value: auth.user?.name ?? '-' },
  { label: 'Email', value: auth.user?.email ?? '-' },
  { label: 'Peran', value: auth.user?.role === 'admin' ? 'Admin' : 'User' },
])

const initials = computed(() => {
  const name = auth.user?.name ?? 'User'
  const tokens = name.split(' ').filter(Boolean)

  return (
    tokens
      .slice(0, 2)
      .map((token) => token[0]?.toUpperCase())
      .join('') || 'U'
  )
})

async function onLogout() {
  await auth.logout()
  await router.push('/login')
}
</script>

<template>
  <div class="user-page-shell">
    <UserTopNav />

    <main class="user-page-main">
      <div class="mb-6 space-y-1 lg:mb-8">
        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-primary">Akun</p>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Profil Saya</h1>
        <p class="text-sm text-slate-500">Ringkasan akun untuk akses TicketTrack Anda.</p>
      </div>

      <div class="grid gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
        <section class="profile-summary-card min-h-[320px]">
          <div class="flex h-full flex-col items-center justify-center text-center">
            <div class="flex h-20 w-20 items-center justify-center rounded-[1.5rem] bg-primary text-xl font-bold text-white shadow-lg shadow-blue-200/60">
              {{ initials }}
            </div>
            <h2 class="mt-5 text-3xl font-bold tracking-tight text-slate-900">
              {{ auth.user?.name ?? 'Pengguna' }}
            </h2>
            <p class="mt-2 max-w-[220px] text-sm leading-6 text-slate-500">{{ auth.user?.email ?? '-' }}</p>
            <span class="mt-5 inline-flex rounded-full bg-blue-50 px-3.5 py-1.5 text-xs font-semibold text-primary">
              {{ auth.user?.role === 'admin' ? 'Admin workspace' : 'User workspace' }}
            </span>
          </div>
        </section>

        <section class="user-surface p-6">
          <div class="mb-5 flex items-start justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
              <p class="text-xs font-semibold uppercase tracking-[0.18em] text-primary">Detail akun</p>
              <h2 class="mt-2 text-xl font-bold text-slate-900">Informasi profil</h2>
            </div>
            <div class="hidden rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-primary sm:inline-flex">
              Hanya baca
            </div>
          </div>

          <div class="space-y-4">
            <div class="profile-field" v-for="field in profileFields" :key="field.label">
              <div class="profile-field-label">{{ field.label }}</div>
              <div class="profile-field-value">{{ field.value }}</div>
            </div>
          </div>

          <div class="mt-6 flex flex-col gap-3 border-t border-slate-100 pt-6 sm:flex-row">
            <RouterLink
              class="btn btn-primary"
              to="/user/tickets"
            >
              Kembali ke tiket
            </RouterLink>
            <RouterLink
              class="btn btn-secondary"
              to="/user/notifications"
            >
              Lihat notifikasi
            </RouterLink>
            <button
              class="btn btn-destructive"
              type="button"
              @click="onLogout"
            >
              Keluar
            </button>
          </div>
        </section>
      </div>
    </main>
  </div>
</template>

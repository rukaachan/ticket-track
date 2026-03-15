<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import AppLogo from '@/components/AppLogo.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const primaryPath = computed(() => {
  if (!auth.isAuthenticated) {
    return '/register'
  }

  if (auth.user?.role === 'admin') {
    return '/admin/dashboard'
  }

  return '/user/tickets'
})

const primaryLabel = computed(() => {
  if (!auth.isAuthenticated) {
    return 'Buat akun'
  }

  if (auth.user?.role === 'admin') {
    return 'Ke dashboard admin'
  }

  return 'Ke tiket saya'
})
</script>

<template>
  <div class="not-found-shell">
    <main class="not-found-main">
      <section class="not-found-card">
        <div class="flex justify-center">
          <AppLogo />
        </div>

        <span class="not-found-badge">Halaman tidak ditemukan</span>
        <div class="not-found-icon">
          <AppIcon class="text-lg" name="travel_explore" />
        </div>
        <h1 class="not-found-title">Rute yang Anda buka tidak tersedia.</h1>
        <p class="not-found-copy">
          Periksa kembali alamat halaman, atau kembali ke area utama TicketTrack untuk melanjutkan pekerjaan Anda.
        </p>

        <div class="not-found-actions">
          <RouterLink class="btn btn-primary" :to="primaryPath">
            {{ primaryLabel }}
          </RouterLink>
          <RouterLink
            v-if="!auth.isAuthenticated"
            class="btn btn-secondary"
            to="/login"
          >
            Ke halaman masuk
          </RouterLink>
        </div>
      </section>
    </main>
  </div>
</template>

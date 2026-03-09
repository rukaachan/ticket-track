<script setup lang="ts">
withDefaults(
  defineProps<{
    title: string
    subtitle: string
    eyebrow?: string
  }>(),
  {
    eyebrow: 'TicketTrack',
  },
)

const features = ['Tickets', 'SLA', 'Updates']
</script>

<template>
  <div class="auth-shell">
    <div class="auth-shell__glow auth-shell__glow--left"></div>
    <div class="auth-shell__glow auth-shell__glow--right"></div>

    <main class="auth-layout">
      <section class="auth-ticket">
        <aside class="auth-ticket__stub">
          <span class="auth-eyebrow">{{ eyebrow }}</span>
          <h1 class="auth-panel-title">TicketTrack</h1>
          <p class="auth-panel-copy">Manajemen tiket yang ringkas dan jelas.</p>

          <div class="auth-feature-list" aria-hidden="true">
            <span
              v-for="feature in features"
              :key="feature"
              class="auth-feature-pill"
            >
              {{ feature }}
            </span>
          </div>
        </aside>

        <div class="auth-ticket__divider" aria-hidden="true">
          <span class="auth-ticket__cutout auth-ticket__cutout--top"></span>
          <span class="auth-ticket__cutout auth-ticket__cutout--bottom"></span>
          <span class="auth-ticket__perforation"></span>
        </div>

        <section class="auth-card">
          <header class="auth-card-header">
            <span class="auth-card-eyebrow">{{ eyebrow }}</span>
            <h2 class="auth-card-title">{{ title }}</h2>
            <p class="auth-card-subtitle">{{ subtitle }}</p>
          </header>

          <slot />

          <footer v-if="$slots.footer" class="auth-card-footer">
            <slot name="footer" />
          </footer>
        </section>
      </section>
    </main>
  </div>
</template>

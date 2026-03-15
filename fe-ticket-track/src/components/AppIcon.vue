<script setup lang="ts">
import { computed, useAttrs } from 'vue'

defineOptions({
  inheritAttrs: false,
})

const props = defineProps<{
  name: string
  label?: string
}>()

const attrs = useAttrs()

const icons: Record<string, string> = {
  add: '<path d="M12 5v14M5 12h14" />',
  arrow_back: '<path d="M19 12H5" /><path d="m12 19-7-7 7-7" />',
  bookmark_add: '<path d="M7 4h10a1 1 0 0 1 1 1v15l-6-3-6 3V5a1 1 0 0 1 1-1Z" /><path d="M12 7v6M9 10h6" />',
  check_circle: '<path d="M9 12.5 11 14.5 15.5 10" /><circle cx="12" cy="12" r="9" />',
  chevron_right: '<path d="m9 6 6 6-6 6" />',
  confirmation_number: '<path d="M4 8a2 2 0 0 0 2-2h12a2 2 0 0 0 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 0-2 2H6a2 2 0 0 0-2-2v-3a2 2 0 0 0 0-4V8Z" /><path d="M12 8v8" /><path d="M12 16v0" />',
  dashboard: '<path d="M4 4h7v7H4zM13 4h7v5h-7zM13 11h7v9h-7zM4 13h7v7H4z" />',
  dataset: '<ellipse cx="12" cy="6" rx="7" ry="3" /><path d="M5 6v6c0 1.7 3.1 3 7 3s7-1.3 7-3V6" /><path d="M5 12v6c0 1.7 3.1 3 7 3s7-1.3 7-3v-6" />',
  download: '<path d="M12 4v10" /><path d="m8 10 4 4 4-4" /><path d="M5 19h14" />',
  expand_more: '<path d="m6 9 6 6 6-6" />',
  filter_alt: '<path d="M4 5h16l-6 7v5l-4 2v-7L4 5Z" />',
  filter_list_off: '<path d="M4 6h10" /><path d="M4 12h6" /><path d="M4 18h4" /><path d="m14 10 6 6" /><path d="m20 10-6 6" />',
  flag: '<path d="M5 21V5" /><path d="M5 5h10l-2 3 2 3H5" />',
  forum: '<path d="M5 7a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H9l-4 3v-3H7a2 2 0 0 1-2-2V7Z" />',
  hourglass_top: '<path d="M7 4h10" /><path d="M7 20h10" /><path d="M8 4v2a4 4 0 0 0 1.2 2.8L12 12l2.8-3.2A4 4 0 0 0 16 6V4" /><path d="M8 20v-2a4 4 0 0 1 1.2-2.8L12 12l2.8 3.2A4 4 0 0 1 16 18v2" />',
  logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" /><path d="M16 17l5-5-5-5" /><path d="M21 12H9" />',
  menu: '<path d="M4 7h16M4 12h16M4 17h16" />',
  navigate_next: '<path d="m10 6 6 6-6 6" />',
  notifications: '<path d="M15 18H9" /><path d="M18 16H6l1.5-2.5V10a4.5 4.5 0 1 1 9 0v3.5L18 16Z" /><path d="M10 18a2 2 0 0 0 4 0" />',
  pending_actions: '<rect x="4" y="5" width="10" height="14" rx="2" /><path d="M8 9h2" /><path d="M8 13h2" /><path d="m16 13 2 2 4-4" />',
  quickreply: '<path d="M7 8h10a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2H9l-4 3v-3H7a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2Z" /><path d="m11 12 2-2" /><path d="m11 12 2 2" /><path d="M13 12H9" />',
  reply: '<path d="m10 8-5 4 5 4" /><path d="M20 18v-2a4 4 0 0 0-4-4H5" />',
  schedule: '<circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" />',
  send: '<path d="m3 20 18-8L3 4l2 6 8 2-8 2-2 6Z" />',
  star: '<path d="m12 4 2.5 5.1 5.6.8-4 3.9.9 5.5L12 16.9 7 19.3l.9-5.5-4-3.9 5.6-.8L12 4Z" />',
  timelapse: '<circle cx="12" cy="12" r="9" /><path d="M12 12 16 9" /><path d="M12 12V7" />',
  travel_explore: '<circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /><path d="m10 8 4 2-2 4-4-2 2-4Z" />',
  trending_down: '<path d="M4 7h6v6" /><path d="m20 17-6-6-4 4-6-6" />',
  trending_up: '<path d="M4 17h6v-6" /><path d="m20 7-6 6-4-4-6 6" />',
  tune: '<path d="M4 6h8" /><path d="M16 6h4" /><circle cx="14" cy="6" r="2" /><path d="M4 12h4" /><path d="M12 12h8" /><circle cx="10" cy="12" r="2" /><path d="M4 18h10" /><path d="M18 18h2" /><circle cx="16" cy="18" r="2" />',
  upload_file: '<path d="M14 3H8a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V9Z" /><path d="M14 3v6h6" /><path d="m12 17 3-3" /><path d="m12 17-3-3" /><path d="M12 17v-7" />',
  warning: '<path d="M12 4 3.5 19h17L12 4Z" /><path d="M12 10v4" /><path d="M12 17h.01" />',
}

const markup = computed(() => icons[props.name] ?? icons.dataset)
</script>

<template>
  <svg
    v-bind="attrs"
    class="inline-block shrink-0 align-middle"
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 24 24"
    width="1.5em"
    height="1.5em"
    fill="none"
    stroke="currentColor"
    stroke-width="2"
    stroke-linecap="round"
    stroke-linejoin="round"
    :role="props.label ? 'img' : undefined"
    :aria-label="props.label"
    :aria-hidden="props.label ? undefined : 'true'"
    v-html="markup"
  />
</template>

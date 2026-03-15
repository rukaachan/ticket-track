<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue'
import { useAdminSidebarStore } from '@/stores/adminSidebar'

const sidebar = useAdminSidebarStore()

function toggleSidebar() {
  sidebar.toggle()
}
</script>

<template>
  <button
    class="admin-icon-button shrink-0"
    type="button"
    :aria-expanded="sidebar.expanded"
    :aria-label="sidebar.expanded ? 'Ciutkan sidebar' : 'Buka sidebar'"
    :title="sidebar.expanded ? 'Ciutkan sidebar' : 'Buka sidebar'"
    @click="toggleSidebar"
  >
    <AppIcon name="menu" />
  </button>
</template>

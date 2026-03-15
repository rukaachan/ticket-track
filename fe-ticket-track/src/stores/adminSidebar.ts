import { computed, ref } from 'vue'
import { defineStore } from 'pinia'

export const useAdminSidebarStore = defineStore('adminSidebar', () => {
  const collapsed = ref(false)

  const expanded = computed(() => !collapsed.value)

  function toggle() {
    collapsed.value = !collapsed.value
  }

  return {
    collapsed,
    expanded,
    toggle,
  }
})

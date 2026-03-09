import { reactive, ref } from 'vue'
import {
  deleteView,
  fetchSavedViews,
  fetchTickets,
  saveView,
  type TicketListQuery,
} from '@/api/tickets'
import { extractApiErrorMessage } from '@/security/apiError'
import type { TicketDto, TicketViewDto } from '@/types/api'

type FilterCoercers<TFilters extends TicketListQuery> = {
  [K in keyof TFilters]?: (value: unknown) => TFilters[K]
}

interface UseTicketListViewOptions<TFilters extends TicketListQuery> {
  initialFilters: TFilters
  perPage: number
  filterCoercers: FilterCoercers<TFilters>
}

export function useTicketListView<TFilters extends TicketListQuery>(
  options: UseTicketListViewOptions<TFilters>,
) {
  const tickets = ref<TicketDto[]>([])
  const savedViews = ref<TicketViewDto[]>([])
  const selectedViewId = ref('')
  const loading = ref(false)
  const error = ref('')
  const currentPage = ref(1)
  const lastPage = ref(1)
  const total = ref(0)
  const showSaveViewModal = ref(false)
  const lastUpdatedAt = ref('')
  const filters = reactive({ ...options.initialFilters }) as TFilters

  async function loadSavedViews() {
    try {
      const response = await fetchSavedViews()
      savedViews.value = response.data
    } catch {
      savedViews.value = []
    }
  }

  async function load(page = 1) {
    loading.value = true
    error.value = ''

    try {
      const response = await fetchTickets({
        ...filters,
        page,
        per_page: options.perPage,
      })

      tickets.value = response.data
      currentPage.value = response.meta.current_page
      lastPage.value = response.meta.last_page
      total.value = response.meta.total
      lastUpdatedAt.value = new Date().toISOString()
    } catch (caughtError: unknown) {
      error.value = extractApiErrorMessage(caughtError)
    } finally {
      loading.value = false
    }
  }

  async function onSaveView(name: string) {
    error.value = ''

    try {
      await saveView(name, { ...filters })
      showSaveViewModal.value = false
      await loadSavedViews()
    } catch (caughtError: unknown) {
      error.value = extractApiErrorMessage(caughtError)
    }
  }

  async function onDeleteView() {
    const id = Number(selectedViewId.value)
    if (!id) {
      return
    }

    error.value = ''

    try {
      await deleteView(id)
      selectedViewId.value = ''
      await loadSavedViews()
    } catch (caughtError: unknown) {
      error.value = extractApiErrorMessage(caughtError)
    }
  }

  function onApplySavedView() {
    const selected = savedViews.value.find((item) => item.id === Number(selectedViewId.value))
    if (!selected) {
      return
    }

    const savedFilters = selected.filters as Record<string, unknown>

    for (const key of Object.keys(options.filterCoercers) as Array<keyof TFilters>) {
      const coerceValue = options.filterCoercers[key]
      if (!coerceValue) {
        continue
      }

      filters[key] = coerceValue(savedFilters[String(key)])
    }

    void load(1)
  }

  return {
    tickets,
    savedViews,
    selectedViewId,
    loading,
    error,
    currentPage,
    lastPage,
    total,
    showSaveViewModal,
    lastUpdatedAt,
    filters,
    loadSavedViews,
    load,
    onSaveView,
    onDeleteView,
    onApplySavedView,
  }
}

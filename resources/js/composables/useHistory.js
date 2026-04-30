import { ref, computed, watch } from 'vue'
import { api } from '../services/api.js'

export function useHistory(selectedCompanyId) {
    const entries    = ref([])
    const loading    = ref(false)
    const fetchError = ref(null)

    const currentPage = ref(1)
    const lastPage    = ref(1)
    const total       = ref(0)

    const sortBy  = ref('date')
    const sortDir = ref('desc')

    const totalHours = computed(() =>
        entries.value.reduce((sum, e) => sum + (e.hours ?? 0), 0)
    )

    async function fetch() {
        loading.value    = true
        fetchError.value = null
        try {
            const params = {
                page:     currentPage.value,
                per_page: 50,
                sort_by:  sortBy.value,
                sort_dir: sortDir.value,
            }
            if (selectedCompanyId.value) {
                params.company_id = selectedCompanyId.value
            }
            const data = await api.getTimeEntries(params)
            entries.value  = data.data
            lastPage.value = data.meta.last_page
            total.value    = data.meta.total
        } catch {
            fetchError.value = 'Failed to load history. Please try again.'
        } finally {
            loading.value = false
        }
    }

    function toggleSort(field) {
        if (sortBy.value === field) {
            sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
        } else {
            sortBy.value  = field
            sortDir.value = 'desc'
        }
        currentPage.value = 1
        fetch()
    }

    function goToPage(p) {
        if (p < 1 || p > lastPage.value || p === currentPage.value) return
        currentPage.value = p
        fetch()
    }

    // Re-fetch whenever the company filter changes
    watch(selectedCompanyId, () => {
        currentPage.value = 1
        fetch()
    }, { immediate: true })

    return {
        entries,
        loading,
        fetchError,
        currentPage,
        lastPage,
        total,
        totalHours,
        sortBy,
        sortDir,
        toggleSort,
        goToPage,
        fetch,
    }
}

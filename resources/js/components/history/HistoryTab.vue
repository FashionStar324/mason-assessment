<script setup>
import { ref, computed } from 'vue'
import { useHistory } from '../../composables/useHistory.js'
import HistoryEditRow from './HistoryEditRow.vue'

const props = defineProps({
    selectedCompanyId: { type: Number, default: null },
})

const selectedCompanyIdRef = computed(() => props.selectedCompanyId)

const {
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
} = useHistory(selectedCompanyIdRef)

const editingId = ref(null)

function onSaved(updated) {
    const idx = entries.value.findIndex(e => e.id === updated.id)
    if (idx !== -1) entries.value[idx] = updated
    editingId.value = null
}

function onDeleted() {
    editingId.value = null
    fetch() // refresh to keep page counts consistent
}

// Compute page numbers to show, collapsing long runs with ellipsis
const visiblePages = computed(() => {
    const n = lastPage.value
    const c = currentPage.value
    if (n <= 7) return Array.from({ length: n }, (_, i) => i + 1)

    const set = new Set([1, n])
    for (let i = Math.max(2, c - 2); i <= Math.min(n - 1, c + 2); i++) set.add(i)

    const sorted = [...set].sort((a, b) => a - b)
    const result = []
    for (let i = 0; i < sorted.length; i++) {
        if (i > 0 && sorted[i] - sorted[i - 1] > 1) result.push('...')
        result.push(sorted[i])
    }
    return result
})

function sortIcon(field) {
    if (sortBy.value !== field) return null
    return sortDir.value === 'asc' ? 'up' : 'down'
}
</script>

<template>
  <div class="space-y-4">

    <!-- Fetch error -->
    <div
      v-if="fetchError"
      class="flex items-center gap-2 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
    >
      <svg class="h-4 w-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
      </svg>
      {{ fetchError }}
    </div>

    <!-- Table card -->
    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide">

            <!-- Company (non-sortable) -->
            <th class="px-3 py-2.5 text-gray-500">Company</th>

            <!-- Date (sortable) -->
            <th
              class="cursor-pointer select-none px-3 py-2.5 hover:bg-gray-100 transition-colors"
              :class="sortBy === 'date' ? 'text-indigo-600' : 'text-gray-500'"
              @click="toggleSort('date')"
            >
              <span class="inline-flex items-center gap-1">
                Date
                <span class="text-[10px]">
                  <template v-if="sortIcon('date') === 'up'">▲</template>
                  <template v-else-if="sortIcon('date') === 'down'">▼</template>
                  <template v-else class="opacity-30">↕</template>
                </span>
              </span>
            </th>

            <th class="px-3 py-2.5 text-gray-500">Employee</th>
            <th class="px-3 py-2.5 text-gray-500">Project</th>
            <th class="px-3 py-2.5 text-gray-500">Task</th>

            <!-- Hours (sortable) -->
            <th
              class="cursor-pointer select-none px-3 py-2.5 text-right hover:bg-gray-100 transition-colors"
              :class="sortBy === 'hours' ? 'text-indigo-600' : 'text-gray-500'"
              @click="toggleSort('hours')"
            >
              <span class="inline-flex items-center justify-end gap-1">
                Hours
                <span class="text-[10px]">
                  <template v-if="sortIcon('hours') === 'up'">▲</template>
                  <template v-else-if="sortIcon('hours') === 'down'">▼</template>
                  <template v-else class="opacity-30">↕</template>
                </span>
              </span>
            </th>

            <th class="w-36 px-3 py-2.5 text-gray-500"></th>
          </tr>
        </thead>

        <tbody class="divide-y divide-gray-100">

          <!-- Loading skeleton -->
          <template v-if="loading">
            <tr v-for="i in 6" :key="i" class="animate-pulse">
              <td v-for="j in 7" :key="j" class="px-3 py-3">
                <div
                  class="h-3.5 rounded bg-gray-200"
                  :style="{ width: j === 6 ? '3rem' : j === 7 ? '4rem' : '75%' }"
                />
              </td>
            </tr>
          </template>

          <!-- Empty state -->
          <tr v-else-if="!entries.length">
            <td colspan="7" class="px-3 py-16 text-center">
              <p class="text-sm text-gray-400">No time entries found.</p>
              <p v-if="selectedCompanyId" class="mt-1 text-xs text-gray-400">
                Try selecting "All" in the company filter.
              </p>
            </td>
          </tr>

          <!-- Data rows -->
          <template v-else>
            <template v-for="entry in entries" :key="entry.id">

              <!-- Edit mode -->
              <HistoryEditRow
                v-if="editingId === entry.id"
                :entry="entry"
                @saved="onSaved"
                @cancelled="editingId = null"
                @deleted="onDeleted"
              />

              <!-- Read-only mode -->
              <tr
                v-else
                class="group hover:bg-gray-50 transition-colors"
                :class="{ 'opacity-50': editingId !== null && editingId !== entry.id }"
              >
                <td class="px-3 py-2.5 text-gray-700">{{ entry.company.name }}</td>
                <td class="px-3 py-2.5 text-gray-700 whitespace-nowrap">{{ entry.date }}</td>
                <td class="px-3 py-2.5 text-gray-700">{{ entry.employee.name }}</td>
                <td class="px-3 py-2.5 text-gray-700">{{ entry.project.name }}</td>
                <td class="px-3 py-2.5 text-gray-700">{{ entry.task.name }}</td>
                <td class="px-3 py-2.5 text-right font-mono text-gray-700">
                  {{ entry.hours.toFixed(2) }}
                </td>
                <td class="px-3 py-2.5 whitespace-nowrap">
                  <button
                    type="button"
                    class="text-xs text-indigo-600 hover:text-indigo-800 hover:underline
                           opacity-0 group-hover:opacity-100 transition-opacity
                           focus:opacity-100 focus:outline-none"
                    :disabled="editingId !== null"
                    @click="editingId = entry.id"
                  >
                    Edit
                  </button>
                </td>
              </tr>

            </template>
          </template>
        </tbody>

        <!-- Footer: page total hours -->
        <tfoot v-if="!loading && entries.length">
          <tr class="border-t-2 border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600">
            <td colspan="5" class="px-3 py-2 text-right text-gray-400">
              Page total &nbsp;·&nbsp; {{ entries.length }} {{ entries.length === 1 ? 'entry' : 'entries' }}
            </td>
            <td class="px-3 py-2 text-right font-mono">{{ totalHours.toFixed(2) }}</td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>

    <!-- Pagination + record count -->
    <div
      v-if="!loading && total > 0"
      class="flex flex-wrap items-center justify-between gap-3 text-sm text-gray-500"
    >
      <span>{{ total }} total {{ total === 1 ? 'entry' : 'entries' }}</span>

      <nav v-if="lastPage > 1" class="flex items-center gap-1" aria-label="Pagination">
        <!-- Previous -->
        <button
          class="rounded border border-gray-300 px-2 py-1 text-gray-600 hover:bg-gray-50
                 disabled:cursor-not-allowed disabled:opacity-40 transition-colors"
          :disabled="currentPage === 1"
          @click="goToPage(currentPage - 1)"
          aria-label="Previous page"
        >‹</button>

        <!-- Page buttons -->
        <template v-for="p in visiblePages" :key="p">
          <span v-if="p === '...'" class="px-1 text-gray-400 select-none">…</span>
          <button
            v-else
            class="min-w-[2rem] rounded border px-2 py-1 transition-colors"
            :class="currentPage === p
              ? 'border-indigo-500 bg-indigo-50 font-semibold text-indigo-600'
              : 'border-gray-300 text-gray-600 hover:bg-gray-50'"
            @click="goToPage(p)"
          >{{ p }}</button>
        </template>

        <!-- Next -->
        <button
          class="rounded border border-gray-300 px-2 py-1 text-gray-600 hover:bg-gray-50
                 disabled:cursor-not-allowed disabled:opacity-40 transition-colors"
          :disabled="currentPage === lastPage"
          @click="goToPage(currentPage + 1)"
          aria-label="Next page"
        >›</button>
      </nav>
    </div>

  </div>
</template>

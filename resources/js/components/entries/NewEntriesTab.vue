<script setup>
import { ref, computed, watch, nextTick } from 'vue'
import EntryRow from './EntryRow.vue'
import AiEntryInput from './AiEntryInput.vue'
import { useEntryRows } from '../../composables/useEntryRows.js'
import { useReferenceDataStore } from '../../stores/referenceData.js'

const props = defineProps({
    selectedCompanyId: { type: Number, default: null },
})

const store = useReferenceDataStore()

// Wrap prop in a computed so the composable can watch it reactively
const selectedCompanyIdRef = computed(() => props.selectedCompanyId)
const isLocked = computed(() => props.selectedCompanyId !== null)

const {
    rows,
    submitting,
    successCount,
    submitError,
    handleFieldChange,
    addRow,
    removeRow,
    duplicateRow,
    populateRow,
    submitAll,
    clearSuccess,
    clearError,
} = useEntryRows(selectedCompanyIdRef)

// Array of EntryRow component instances for focus management
const rowRefs = ref([])

// Pre-load reference data whenever the locked company changes
watch(() => props.selectedCompanyId, async (newVal) => {
    if (newVal) {
        await store.fetchEmployeesForCompany(newVal)
        await store.fetchTasksForCompany(newVal)
    }
}, { immediate: true })

// Auto-dismiss success banner
watch(successCount, val => {
    if (val > 0) setTimeout(clearSuccess, 4000)
})

async function handleAddRowAndFocus() {
    await addRow()
    await nextTick()
    rowRefs.value[rows.value.length - 1]?.focusField('date')
}

async function handleFocusNextRow(index) {
    await nextTick()
    rowRefs.value[index + 1]?.focusField('date')
}

async function handleDuplicate(index) {
    await duplicateRow(index)
    await nextTick()
    rowRefs.value[index + 1]?.focusField('project')
}

async function handleAiParsed(data) {
    // If there's only one completely empty row, populate it directly instead of adding another
    const first = rows.value[0]
    const onlyEmpty = rows.value.length === 1
        && !first.company_id && !first.employee_id
        && !first.project_id && !first.task_id && !first.hours

    let targetIndex
    if (onlyEmpty) {
        targetIndex = 0
    } else {
        await addRow()
        await nextTick()
        targetIndex = rows.value.length - 1
    }

    await populateRow(targetIndex, data)
}

const hasErrors = computed(() =>
    rows.value.some(r => Object.keys(r.errors).length > 0)
)

const totalHours = computed(() =>
    rows.value.reduce((sum, r) => sum + (Number(r.hours) || 0), 0)
)
</script>

<template>
  <div class="space-y-4">

    <!-- Success banner -->
    <transition
      enter-active-class="transition ease-out duration-200"
      enter-from-class="opacity-0 -translate-y-1"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition ease-in duration-150"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="successCount > 0"
        class="flex items-center justify-between rounded-md border border-green-200 bg-green-50 px-4 py-3"
      >
        <div class="flex items-center gap-2">
          <svg class="h-4 w-4 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
          </svg>
          <p class="text-sm font-medium text-green-700">
            {{ successCount }} {{ successCount === 1 ? 'entry' : 'entries' }} submitted successfully.
          </p>
        </div>
        <button type="button" class="text-green-400 hover:text-green-600" @click="clearSuccess">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </button>
      </div>
    </transition>

    <!-- Validation error banner -->
    <div
      v-if="hasErrors"
      class="flex items-center gap-2 rounded-md border border-red-200 bg-red-50 px-4 py-3"
    >
      <svg class="h-4 w-4 text-red-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
      </svg>
      <p class="text-sm text-red-700">Some rows have errors. Please review and correct them below.</p>
    </div>

    <!-- API error banner -->
    <div
      v-if="submitError"
      class="flex items-center justify-between rounded-md border border-red-200 bg-red-50 px-4 py-3"
    >
      <p class="text-sm text-red-700">{{ submitError }}</p>
      <button type="button" class="text-red-400 hover:text-red-600" @click="clearError">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
        </svg>
      </button>
    </div>

    <!-- AI entry input -->
    <AiEntryInput
      :selected-company-id="selectedCompanyId"
      @parsed="handleAiParsed"
    />

    <!-- Locked company hint -->
    <div v-if="isLocked" class="flex items-center gap-1.5 text-xs text-indigo-600">
      <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
      </svg>
      All rows locked to the selected company. Change the company filter above to switch.
    </div>

    <!-- Entry table -->
    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-gray-200 bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
            <th class="w-8 px-2 py-2.5">#</th>
            <th v-if="!isLocked" class="px-2 py-2.5">Company</th>
            <th class="px-2 py-2.5">Date</th>
            <th class="px-2 py-2.5">Employee</th>
            <th class="px-2 py-2.5">Project</th>
            <th class="px-2 py-2.5">Task</th>
            <th class="px-2 py-2.5 text-right">Hours</th>
            <th class="w-20 px-2 py-2.5"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <EntryRow
            v-for="(row, index) in rows"
            :key="row._id"
            :ref="el => { if (el) rowRefs[index] = el }"
            :row="row"
            :row-index="index"
            :is-last-row="index === rows.length - 1"
            :is-locked="isLocked"
            @change="({ field, value }) => handleFieldChange(index, field, value)"
            @remove="removeRow"
            @duplicate="handleDuplicate"
            @add-row-and-focus="handleAddRowAndFocus"
            @focus-next-row="handleFocusNextRow"
          />
        </tbody>
        <!-- Total row -->
        <tfoot v-if="rows.length > 1">
          <tr class="border-t border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600">
            <td :colspan="isLocked ? 5 : 6" class="px-2 py-2 text-right">Total</td>
            <td class="px-2 py-2 text-right">{{ totalHours.toFixed(2) }}</td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>

    <!-- Footer: add row + submit -->
    <div class="flex items-center justify-between">
      <button type="button" class="btn-secondary" @click="handleAddRowAndFocus">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Add Row
      </button>

      <div class="flex items-center gap-3">
        <span class="text-xs text-gray-400">
          {{ rows.length }} {{ rows.length === 1 ? 'row' : 'rows' }}
          · Tab on last field to add a row · Enter to advance
        </span>
        <button
          type="button"
          class="btn-primary"
          :disabled="submitting"
          @click="submitAll"
        >
          <svg v-if="submitting" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
          </svg>
          {{ submitting ? 'Submitting…' : `Submit ${rows.length === 1 ? '1 Entry' : rows.length + ' Entries'}` }}
        </button>
      </div>
    </div>

  </div>
</template>

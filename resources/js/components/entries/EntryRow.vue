<script setup>
import { ref, computed } from 'vue'
import { useReferenceDataStore } from '../../stores/referenceData.js'

const props = defineProps({
    row:       { type: Object,  required: true },
    rowIndex:  { type: Number,  required: true },
    isLastRow: { type: Boolean, default: false },
    isLocked:  { type: Boolean, default: false }, // company col hidden + locked
})

const emit = defineEmits(['change', 'remove', 'duplicate', 'add-row-and-focus', 'focus-next-row'])

const store = useReferenceDataStore()

// Per-field refs for programmatic focus
const dateRef     = ref(null)
const employeeRef = ref(null)
const projectRef  = ref(null)
const taskRef     = ref(null)
const hoursRef    = ref(null)
const companyRef  = ref(null)

defineExpose({
    focusField(name) {
        const map = {
            company:  companyRef,
            date:     dateRef,
            employee: employeeRef,
            project:  projectRef,
            task:     taskRef,
            hours:    hoursRef,
        }
        map[name]?.value?.focus()
    },
})

const employees = computed(() => store.getEmployees(props.row.company_id))
const projects  = computed(() => store.getProjectsForEmployee(props.row.employee_id, props.row.company_id))
const tasks     = computed(() => store.getTasks(props.row.company_id))

function change(field, rawValue) {
    const isId = ['company_id', 'employee_id', 'project_id', 'task_id'].includes(field)
    const value = isId ? (rawValue ? Number(rawValue) : null) : rawValue
    emit('change', { field, value })
}

function onHoursKeydown(e) {
    if (e.key === 'Tab' && !e.shiftKey && props.isLastRow) {
        e.preventDefault()
        emit('add-row-and-focus')
    } else if (e.key === 'Enter') {
        e.preventDefault()
        if (props.isLastRow) {
            emit('add-row-and-focus')
        } else {
            emit('focus-next-row', props.rowIndex)
        }
    }
}

function fieldClass(field) {
    return props.row.errors[field] ? 'field field-error' : 'field'
}
</script>

<template>
  <tr class="group align-top hover:bg-gray-50 transition-colors">
    <!-- Row number -->
    <td class="w-8 px-2 pt-2.5 text-center text-xs text-gray-400 select-none">
      {{ rowIndex + 1 }}
    </td>

    <!-- Company (hidden when locked by global selector) -->
    <td v-if="!isLocked" class="px-1 py-1">
      <select
        ref="companyRef"
        :class="fieldClass('company_id')"
        class="w-40"
        :value="row.company_id"
        @change="change('company_id', $event.target.value)"
      >
        <option :value="null">— select —</option>
        <option v-for="c in store.companies" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
      <p v-if="row.errors.company_id" class="mt-0.5 text-xs text-red-500 leading-tight">
        {{ row.errors.company_id }}
      </p>
    </td>

    <!-- Date -->
    <td class="px-1 py-1">
      <input
        ref="dateRef"
        type="date"
        :class="fieldClass('date')"
        class="w-36"
        :value="row.date"
        @change="change('date', $event.target.value)"
      />
      <p v-if="row.errors.date" class="mt-0.5 text-xs text-red-500 leading-tight">
        {{ row.errors.date }}
      </p>
    </td>

    <!-- Employee -->
    <td class="px-1 py-1">
      <select
        ref="employeeRef"
        :class="fieldClass('employee_id')"
        class="w-40"
        :disabled="!row.company_id"
        :value="row.employee_id"
        @change="change('employee_id', $event.target.value)"
      >
        <option :value="null">— select —</option>
        <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
      </select>
      <p v-if="row.errors.employee_id" class="mt-0.5 text-xs text-red-500 leading-tight">
        {{ row.errors.employee_id }}
      </p>
    </td>

    <!-- Project -->
    <td class="px-1 py-1">
      <select
        ref="projectRef"
        :class="fieldClass('project_id')"
        class="w-44"
        :disabled="!row.employee_id"
        :value="row.project_id"
        @change="change('project_id', $event.target.value)"
      >
        <option :value="null">— select —</option>
        <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
      </select>
      <p v-if="row.errors.project_id" class="mt-0.5 text-xs text-red-500 leading-tight">
        {{ row.errors.project_id }}
      </p>
    </td>

    <!-- Task -->
    <td class="px-1 py-1">
      <select
        ref="taskRef"
        :class="fieldClass('task_id')"
        class="w-40"
        :disabled="!row.company_id"
        :value="row.task_id"
        @change="change('task_id', $event.target.value)"
      >
        <option :value="null">— select —</option>
        <option v-for="t in tasks" :key="t.id" :value="t.id">{{ t.name }}</option>
      </select>
      <p v-if="row.errors.task_id" class="mt-0.5 text-xs text-red-500 leading-tight">
        {{ row.errors.task_id }}
      </p>
    </td>

    <!-- Hours -->
    <td class="px-1 py-1">
      <input
        ref="hoursRef"
        type="number"
        step="0.25"
        min="0.25"
        max="24"
        placeholder="0"
        :class="fieldClass('hours')"
        class="w-20 text-right"
        :value="row.hours"
        @input="change('hours', $event.target.value)"
        @keydown="onHoursKeydown"
      />
      <p v-if="row.errors.hours" class="mt-0.5 text-xs text-red-500 leading-tight">
        {{ row.errors.hours }}
      </p>
    </td>

    <!-- Row actions (visible on hover) -->
    <td class="px-1 py-1 whitespace-nowrap">
      <div class="flex items-center gap-0.5 pt-0.5 opacity-0 group-hover:opacity-100 transition-opacity">
        <button
          type="button"
          title="Duplicate row (copies company, date, employee)"
          class="rounded p-1 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-400"
          @click="emit('duplicate', rowIndex)"
        >
          <!-- copy icon -->
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
          </svg>
        </button>
        <button
          type="button"
          title="Remove row"
          class="rounded p-1 text-gray-400 hover:text-red-600 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-400"
          @click="emit('remove', rowIndex)"
        >
          <!-- x icon -->
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </button>
      </div>
    </td>
  </tr>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useReferenceDataStore } from '../../stores/referenceData.js'
import { api } from '../../services/api.js'

const props = defineProps({
    entry: { type: Object, required: true },
})

const emit = defineEmits(['saved', 'cancelled', 'deleted'])

const store = useReferenceDataStore()

// Local mutable copy of the entry for editing
const local = reactive({
    company_id:  props.entry.company.id,
    employee_id: props.entry.employee.id,
    project_id:  props.entry.project.id,
    task_id:     props.entry.task.id,
    date:        props.entry.date,
    hours:       props.entry.hours,
})

const errors        = ref({})
const saving        = ref(false)
const deleting      = ref(false)
const confirmDelete = ref(false)

const employees = computed(() => store.getEmployees(local.company_id))
const projects  = computed(() => store.getProjectsForEmployee(local.employee_id, local.company_id))
const tasks     = computed(() => store.getTasks(local.company_id))

// Pre-load all reference data for the current entry's values
onMounted(async () => {
    await store.fetchCompanies()
    if (local.company_id) {
        await Promise.all([
            store.fetchEmployeesForCompany(local.company_id),
            store.fetchTasksForCompany(local.company_id),
        ])
    }
    if (local.employee_id && local.company_id) {
        await store.fetchProjectsForEmployee(local.employee_id, local.company_id)
    }
})

async function onCompanyChange(val) {
    local.company_id  = val ? Number(val) : null
    local.employee_id = null
    local.project_id  = null
    local.task_id     = null
    errors.value      = {}
    if (local.company_id) {
        await store.fetchEmployeesForCompany(local.company_id)
        await store.fetchTasksForCompany(local.company_id)
    }
}

async function onEmployeeChange(val) {
    local.employee_id = val ? Number(val) : null
    local.project_id  = null
    delete errors.value.project_id
    if (local.employee_id && local.company_id) {
        await store.fetchProjectsForEmployee(local.employee_id, local.company_id)
    }
}

async function save() {
    saving.value  = true
    errors.value  = {}
    try {
        const updated = await api.updateTimeEntry(props.entry.id, {
            company_id:  local.company_id,
            employee_id: local.employee_id,
            project_id:  local.project_id,
            task_id:     local.task_id,
            date:        local.date,
            hours:       Number(local.hours),
        })
        emit('saved', updated)
    } catch (err) {
        if (err.response?.status === 422) {
            const raw = err.response.data.errors ?? {}
            errors.value = Object.fromEntries(
                Object.entries(raw).map(([k, v]) => [k, Array.isArray(v) ? v[0] : v])
            )
        }
    } finally {
        saving.value = false
    }
}

async function deleteEntry() {
    deleting.value = true
    try {
        await api.deleteTimeEntry(props.entry.id)
        emit('deleted', props.entry.id)
    } catch {
        deleting.value = false
        confirmDelete.value = false
    }
}

function fieldClass(field) {
    return errors.value[field] ? 'field field-error' : 'field'
}
</script>

<template>
  <tr class="bg-indigo-50/60 align-top">
    <!-- Company -->
    <td class="px-2 py-1.5">
      <select
        :class="fieldClass('company_id')"
        class="w-36"
        :value="local.company_id"
        @change="onCompanyChange($event.target.value)"
      >
        <option :value="null">— select —</option>
        <option v-for="c in store.companies" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
      <p v-if="errors.company_id" class="mt-0.5 text-xs text-red-500 leading-tight">{{ errors.company_id }}</p>
    </td>

    <!-- Date -->
    <td class="px-2 py-1.5">
      <input
        type="date"
        :class="fieldClass('date')"
        class="w-32"
        v-model="local.date"
      />
      <p v-if="errors.date" class="mt-0.5 text-xs text-red-500 leading-tight">{{ errors.date }}</p>
    </td>

    <!-- Employee -->
    <td class="px-2 py-1.5">
      <select
        :class="fieldClass('employee_id')"
        class="w-36"
        :disabled="!local.company_id"
        :value="local.employee_id"
        @change="onEmployeeChange($event.target.value)"
      >
        <option :value="null">— select —</option>
        <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
      </select>
      <p v-if="errors.employee_id" class="mt-0.5 text-xs text-red-500 leading-tight">{{ errors.employee_id }}</p>
    </td>

    <!-- Project -->
    <td class="px-2 py-1.5">
      <select
        :class="fieldClass('project_id')"
        class="w-40"
        :disabled="!local.employee_id"
        :value="local.project_id"
        @change="local.project_id = $event.target.value ? Number($event.target.value) : null"
      >
        <option :value="null">— select —</option>
        <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
      </select>
      <p v-if="errors.project_id" class="mt-0.5 text-xs text-red-500 leading-tight">{{ errors.project_id }}</p>
    </td>

    <!-- Task -->
    <td class="px-2 py-1.5">
      <select
        :class="fieldClass('task_id')"
        class="w-36"
        :disabled="!local.company_id"
        :value="local.task_id"
        @change="local.task_id = $event.target.value ? Number($event.target.value) : null"
      >
        <option :value="null">— select —</option>
        <option v-for="t in tasks" :key="t.id" :value="t.id">{{ t.name }}</option>
      </select>
      <p v-if="errors.task_id" class="mt-0.5 text-xs text-red-500 leading-tight">{{ errors.task_id }}</p>
    </td>

    <!-- Hours -->
    <td class="px-2 py-1.5">
      <input
        type="number"
        step="0.25"
        min="0.25"
        max="24"
        :class="fieldClass('hours')"
        class="w-20 text-right"
        v-model="local.hours"
      />
      <p v-if="errors.hours" class="mt-0.5 text-xs text-red-500 leading-tight">{{ errors.hours }}</p>
    </td>

    <!-- Actions -->
    <td class="px-2 py-2 whitespace-nowrap">
      <!-- Normal actions -->
      <div v-if="!confirmDelete" class="flex items-center gap-1">
        <button
          type="button"
          class="btn-primary px-2 py-1 text-xs"
          :disabled="saving"
          @click="save"
        >
          {{ saving ? 'Saving…' : 'Save' }}
        </button>
        <button
          type="button"
          class="btn-secondary px-2 py-1 text-xs"
          @click="emit('cancelled')"
        >
          Cancel
        </button>
        <button
          type="button"
          class="btn-danger px-2 py-1 text-xs ml-1"
          @click="confirmDelete = true"
        >
          Delete
        </button>
      </div>

      <!-- Delete confirmation inline -->
      <div v-else class="flex items-center gap-1">
        <span class="mr-1 text-xs font-medium text-red-600">Delete?</span>
        <button
          type="button"
          class="btn-danger px-2 py-1 text-xs"
          :disabled="deleting"
          @click="deleteEntry"
        >
          {{ deleting ? '…' : 'Yes' }}
        </button>
        <button
          type="button"
          class="btn-secondary px-2 py-1 text-xs"
          @click="confirmDelete = false"
        >
          No
        </button>
      </div>
    </td>
  </tr>
</template>

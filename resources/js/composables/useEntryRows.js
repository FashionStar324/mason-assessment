import { ref, watch } from 'vue'
import { api } from '../services/api.js'
import { useReferenceDataStore } from '../stores/referenceData.js'

function today() {
    return new Date().toISOString().slice(0, 10)
}

function makeId() {
    return Math.random().toString(36).slice(2)
}

export function useEntryRows(selectedCompanyId) {
    const store = useReferenceDataStore()

    function makeRow(defaults = {}) {
        return {
            _id:         makeId(),
            company_id:  selectedCompanyId.value ?? null,
            date:        today(),
            employee_id: null,
            project_id:  null,
            task_id:     null,
            hours:       '',
            errors:      {},
            ...defaults,
        }
    }

    const rows        = ref([makeRow()])
    const submitting  = ref(false)
    const successCount = ref(0)
    const submitError = ref(null)

    // When global company filter changes, lock all rows to the new company.
    // When switching back to "All" (null), keep each row's existing company so
    // the employee/project/task dropdowns remain usable.
    watch(selectedCompanyId, async (newVal) => {
        if (newVal !== null) {
            for (const row of rows.value) {
                row.company_id  = newVal
                row.employee_id = null
                row.project_id  = null
                row.task_id     = null
                row.errors      = {}
            }
            await store.fetchEmployeesForCompany(newVal)
            await store.fetchTasksForCompany(newVal)
        }
    })

    async function handleFieldChange(index, field, value) {
        const row = rows.value[index]
        row[field] = value

        // Clear the error for that field on any change
        delete row.errors[field]

        if (field === 'company_id') {
            row.employee_id = null
            row.project_id  = null
            row.task_id     = null
            if (value) {
                await store.fetchEmployeesForCompany(value)
                await store.fetchTasksForCompany(value)
            }
        }

        if (field === 'employee_id') {
            row.project_id = null
            delete row.errors.project_id
            if (value && row.company_id) {
                await store.fetchProjectsForEmployee(value, row.company_id)
            }
        }
    }

    async function addRow() {
        const prev = rows.value[rows.value.length - 1]
        const newRow = makeRow({
            company_id: selectedCompanyId.value ?? prev?.company_id ?? null,
            date:       prev?.date ?? today(),
        })
        rows.value.push(newRow)
        if (newRow.company_id) {
            await store.fetchEmployeesForCompany(newRow.company_id)
            await store.fetchTasksForCompany(newRow.company_id)
        }
    }

    function removeRow(index) {
        if (rows.value.length === 1) {
            rows.value[0] = makeRow()
            return
        }
        rows.value.splice(index, 1)
    }

    async function duplicateRow(index) {
        const src = rows.value[index]
        const dup = makeRow({
            company_id:  src.company_id,
            date:        src.date,
            employee_id: src.employee_id,
            // project / task / hours intentionally blank — user fills them
        })
        rows.value.splice(index + 1, 0, dup)
        if (dup.employee_id && dup.company_id) {
            await store.fetchProjectsForEmployee(dup.employee_id, dup.company_id)
        }
    }

    async function populateRow(index, data) {
        const row = rows.value[index]

        row.company_id = data.company_id
        if (data.company_id) {
            await store.fetchEmployeesForCompany(data.company_id)
            await store.fetchTasksForCompany(data.company_id)
        }

        row.employee_id = data.employee_id
        if (data.employee_id && data.company_id) {
            await store.fetchProjectsForEmployee(data.employee_id, data.company_id)
        }

        row.project_id = data.project_id
        row.task_id    = data.task_id
        row.date       = data.date
        row.hours      = String(data.hours)
        row.errors     = {}
    }

    async function submitAll() {
        submitting.value  = true
        submitError.value = null
        successCount.value = 0
        rows.value.forEach(r => (r.errors = {}))

        const entries = rows.value.map(r => ({
            company_id:  r.company_id,
            employee_id: r.employee_id,
            project_id:  r.project_id,
            task_id:     r.task_id,
            date:        r.date,
            hours:       Number(r.hours),
        }))

        try {
            await api.createTimeEntries(entries)
            successCount.value = entries.length
            rows.value = [makeRow()]
        } catch (err) {
            if (err.response?.status === 422) {
                const errors = err.response.data.errors ?? {}
                for (const [key, messages] of Object.entries(errors)) {
                    const m = key.match(/^entries\.(\d+)\.(.+)$/)
                    if (m) {
                        const i     = parseInt(m[1])
                        const field = m[2]
                        if (rows.value[i]) {
                            rows.value[i].errors[field] = Array.isArray(messages) ? messages[0] : messages
                        }
                    }
                }
            } else {
                submitError.value = 'An unexpected error occurred. Please try again.'
            }
        } finally {
            submitting.value = false
        }
    }

    function clearSuccess() { successCount.value = 0 }
    function clearError()   { submitError.value  = null }

    return {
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
    }
}

import { mount } from '@vue/test-utils'
import { ref, defineComponent, h } from 'vue'
import { describe, it, expect, vi, beforeEach } from 'vitest'
import { createTestingPinia } from '@pinia/testing'
import { useEntryRows } from '../composables/useEntryRows.js'

vi.mock('../services/api.js', () => ({
    api: {
        createTimeEntries:      vi.fn().mockResolvedValue([]),
        getEmployees:           vi.fn().mockResolvedValue([]),
        getTasks:               vi.fn().mockResolvedValue([]),
        getProjectsForEmployee: vi.fn().mockResolvedValue([]),
    },
}))

function setup(initialCompanyId = null) {
    const selectedCompanyId = ref(initialCompanyId)
    let result

    mount(defineComponent({
        setup() {
            result = useEntryRows(selectedCompanyId)
            return () => h('div')
        },
    }), {
        global: { plugins: [createTestingPinia()] },
    })

    return { ...result, selectedCompanyId }
}

describe('useEntryRows — initial state', () => {
    it('starts with one empty row', () => {
        const { rows } = setup()
        expect(rows.value).toHaveLength(1)
    })

    it('initial row has null ids and empty hours', () => {
        const { rows } = setup()
        const row = rows.value[0]
        expect(row.company_id).toBeNull()
        expect(row.employee_id).toBeNull()
        expect(row.project_id).toBeNull()
        expect(row.task_id).toBeNull()
        expect(row.hours).toBe('')
    })

    it('initial row inherits selectedCompanyId if set', () => {
        const { rows } = setup(7)
        expect(rows.value[0].company_id).toBe(7)
    })
})

describe('useEntryRows — addRow', () => {
    it('adds a second row', async () => {
        const { rows, addRow } = setup()
        await addRow()
        expect(rows.value).toHaveLength(2)
    })

    it('new row copies date from previous row', async () => {
        const { rows, addRow, handleFieldChange } = setup()
        await handleFieldChange(0, 'date', '2026-03-15')
        await addRow()
        expect(rows.value[1].date).toBe('2026-03-15')
    })
})

describe('useEntryRows — removeRow', () => {
    it('resets to one empty row when removing the only row', () => {
        const { rows, removeRow } = setup()
        removeRow(0)
        expect(rows.value).toHaveLength(1)
        expect(rows.value[0].company_id).toBeNull()
    })

    it('removes the correct row when multiple rows exist', async () => {
        const { rows, addRow, handleFieldChange, removeRow } = setup()
        await addRow()
        await handleFieldChange(0, 'hours', '4')
        await handleFieldChange(1, 'hours', '8')
        removeRow(0)
        expect(rows.value).toHaveLength(1)
        expect(rows.value[0].hours).toBe('8')
    })
})

describe('useEntryRows — handleFieldChange cascade', () => {
    it('clears employee/project/task when company changes', async () => {
        const { rows, handleFieldChange } = setup()
        await handleFieldChange(0, 'employee_id', 5)
        await handleFieldChange(0, 'project_id', 10)
        await handleFieldChange(0, 'task_id', 15)
        await handleFieldChange(0, 'company_id', 2)
        expect(rows.value[0].employee_id).toBeNull()
        expect(rows.value[0].project_id).toBeNull()
        expect(rows.value[0].task_id).toBeNull()
    })

    it('clears project when employee changes', async () => {
        const { rows, handleFieldChange } = setup()
        await handleFieldChange(0, 'company_id', 1)
        await handleFieldChange(0, 'employee_id', 5)
        await handleFieldChange(0, 'project_id', 10)
        await handleFieldChange(0, 'employee_id', 6)
        expect(rows.value[0].project_id).toBeNull()
    })

    it('clears field error on change', async () => {
        const { rows, handleFieldChange } = setup()
        rows.value[0].errors = { hours: 'Required' }
        await handleFieldChange(0, 'hours', '4')
        expect(rows.value[0].errors.hours).toBeUndefined()
    })
})

describe('useEntryRows — duplicateRow', () => {
    it('duplicates company, date, and employee but not project/task/hours', async () => {
        const { rows, handleFieldChange, duplicateRow } = setup()
        await handleFieldChange(0, 'company_id', 1)
        await handleFieldChange(0, 'date', '2026-05-01')
        await handleFieldChange(0, 'employee_id', 3)
        await handleFieldChange(0, 'project_id', 7)
        await handleFieldChange(0, 'hours', '8')
        await duplicateRow(0)

        const dup = rows.value[1]
        expect(dup.company_id).toBe(1)
        expect(dup.date).toBe('2026-05-01')
        expect(dup.employee_id).toBe(3)
        expect(dup.project_id).toBeNull()
        expect(dup.hours).toBe('')
    })
})

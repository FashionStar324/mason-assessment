import { mount } from '@vue/test-utils'
import { describe, it, expect, beforeEach } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import EntryRow from '../components/entries/EntryRow.vue'
import { useReferenceDataStore } from '../stores/referenceData.js'

function makeRow(overrides = {}) {
    return {
        _id:         'r1',
        company_id:  null,
        employee_id: null,
        project_id:  null,
        task_id:     null,
        date:        '2026-05-01',
        hours:       '',
        errors:      {},
        ...overrides,
    }
}

function mountRow(row, props = {}) {
    return mount(EntryRow, {
        props: { row, rowIndex: 0, isLastRow: true, isLocked: false, ...props },
    })
}

describe('EntryRow — disabled states (unlocked mode)', () => {
    beforeEach(() => setActivePinia(createPinia()))

    it('Employee is disabled when company_id is null', () => {
        const wrapper = mountRow(makeRow({ company_id: null }))
        // selects: [0]=Company, [1]=Employee, [2]=Project, [3]=Task
        expect(wrapper.findAll('select')[1].element.disabled).toBe(true)
    })

    it('Task is disabled when company_id is null', () => {
        const wrapper = mountRow(makeRow({ company_id: null }))
        expect(wrapper.findAll('select')[3].element.disabled).toBe(true)
    })

    it('Employee is enabled when company_id is set', () => {
        const wrapper = mountRow(makeRow({ company_id: 1 }))
        expect(wrapper.findAll('select')[1].element.disabled).toBe(false)
    })

    it('Task is enabled when company_id is set', () => {
        const wrapper = mountRow(makeRow({ company_id: 1 }))
        expect(wrapper.findAll('select')[3].element.disabled).toBe(false)
    })

    it('Project is disabled when employee_id is null', () => {
        const wrapper = mountRow(makeRow({ company_id: 1, employee_id: null }))
        expect(wrapper.findAll('select')[2].element.disabled).toBe(true)
    })

    it('Project is enabled when employee_id is set', () => {
        const wrapper = mountRow(makeRow({ company_id: 1, employee_id: 5 }))
        expect(wrapper.findAll('select')[2].element.disabled).toBe(false)
    })

    it('Company column is visible when isLocked is false', () => {
        const wrapper = mountRow(makeRow())
        expect(wrapper.findAll('select')).toHaveLength(4)
    })
})

describe('EntryRow — disabled states (locked mode)', () => {
    beforeEach(() => setActivePinia(createPinia()))

    it('Company column is hidden when isLocked is true', () => {
        const wrapper = mountRow(makeRow(), { isLocked: true })
        // Only Employee, Project, Task selects
        expect(wrapper.findAll('select')).toHaveLength(3)
    })

    it('Employee is enabled when locked and company_id is set', () => {
        const wrapper = mountRow(makeRow({ company_id: 1 }), { isLocked: true })
        expect(wrapper.findAll('select')[0].element.disabled).toBe(false)
    })

    it('Task is enabled when locked and company_id is set', () => {
        const wrapper = mountRow(makeRow({ company_id: 1 }), { isLocked: true })
        expect(wrapper.findAll('select')[2].element.disabled).toBe(false)
    })
})

describe('EntryRow — change events', () => {
    beforeEach(() => setActivePinia(createPinia()))

    it('emits change with field and numeric value when company changes', async () => {
        const store = useReferenceDataStore()
        store.companies = [{ id: 3, name: 'Test Co' }]
        const wrapper = mountRow(makeRow())
        // Company select is index 0 in unlocked mode
        await wrapper.findAll('select')[0].setValue('3')
        const emitted = wrapper.emitted('change')?.[0]?.[0]
        expect(emitted).toEqual({ field: 'company_id', value: 3 })
    })

    it('emits change with null when blank option selected for company', async () => {
        const wrapper = mountRow(makeRow({ company_id: 1 }))
        await wrapper.findAll('select')[0].setValue('')
        const emitted = wrapper.emitted('change')?.[0]?.[0]
        expect(emitted).toEqual({ field: 'company_id', value: null })
    })

    it('applies field-error class when row has an error', () => {
        const wrapper = mountRow(makeRow({ errors: { company_id: 'Required' } }))
        expect(wrapper.findAll('select')[0].classes()).toContain('field-error')
    })
})

import { mount } from '@vue/test-utils'
import { describe, it, expect } from 'vitest'
import CompanySelector from '../components/layout/CompanySelector.vue'

const companies = [
    { id: 1, name: 'Acme Corp' },
    { id: 2, name: 'Globex' },
]

describe('CompanySelector', () => {
    it('renders All as the first option with empty value', () => {
        const wrapper = mount(CompanySelector, {
            props: { companies, modelValue: null },
        })
        const first = wrapper.findAll('option')[0]
        expect(first.text()).toBe('All')
        expect(first.element.value).toBe('')
    })

    it('renders one option per company', () => {
        const wrapper = mount(CompanySelector, {
            props: { companies, modelValue: null },
        })
        // All + 2 companies
        expect(wrapper.findAll('option')).toHaveLength(3)
        expect(wrapper.findAll('option')[1].text()).toBe('Acme Corp')
        expect(wrapper.findAll('option')[2].text()).toBe('Globex')
    })

    it('emits null when All (empty value) is selected', async () => {
        const wrapper = mount(CompanySelector, {
            props: { companies, modelValue: 1 },
        })
        await wrapper.find('select').setValue('')
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([null])
    })

    it('emits a number when a company option is selected', async () => {
        const wrapper = mount(CompanySelector, {
            props: { companies, modelValue: null },
        })
        await wrapper.find('select').setValue('2')
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([2])
    })

    it('does not emit NaN for any option value', async () => {
        const wrapper = mount(CompanySelector, {
            props: { companies, modelValue: null },
        })
        for (const option of wrapper.findAll('option')) {
            await wrapper.find('select').setValue(option.element.value)
            const emitted = wrapper.emitted('update:modelValue')?.at(-1)?.[0]
            expect(Number.isNaN(emitted)).toBe(false)
        }
    })
})

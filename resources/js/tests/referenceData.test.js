import { describe, it, expect, vi, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useReferenceDataStore } from '../stores/referenceData.js'

vi.mock('../services/api.js', () => ({
    api: {
        getCompanies:           vi.fn().mockResolvedValue([{ id: 1, name: 'Acme' }]),
        getEmployees:           vi.fn().mockResolvedValue([{ id: 10, name: 'Alice' }]),
        getTasks:               vi.fn().mockResolvedValue([{ id: 20, name: 'Dev' }]),
        getProjectsForEmployee: vi.fn().mockResolvedValue([{ id: 30, name: 'App' }]),
        getProjects:            vi.fn().mockResolvedValue([]),
    },
}))

describe('referenceData store', () => {
    beforeEach(() => {
        vi.clearAllMocks()
        setActivePinia(createPinia())
    })

    it('getEmployees returns empty array before fetch', () => {
        const store = useReferenceDataStore()
        expect(store.getEmployees(1)).toEqual([])
    })

    it('getEmployees returns data after fetchEmployeesForCompany', async () => {
        const store = useReferenceDataStore()
        await store.fetchEmployeesForCompany(1)
        expect(store.getEmployees(1)).toEqual([{ id: 10, name: 'Alice' }])
    })

    it('fetchEmployeesForCompany does not re-fetch if already cached', async () => {
        const { api } = await import('../services/api.js')
        const store   = useReferenceDataStore()

        await store.fetchEmployeesForCompany(1)
        await store.fetchEmployeesForCompany(1)

        expect(api.getEmployees).toHaveBeenCalledTimes(1)
    })

    it('getTasks returns empty array before fetch', () => {
        const store = useReferenceDataStore()
        expect(store.getTasks(1)).toEqual([])
    })

    it('getTasks returns data after fetchTasksForCompany', async () => {
        const store = useReferenceDataStore()
        await store.fetchTasksForCompany(1)
        expect(store.getTasks(1)).toEqual([{ id: 20, name: 'Dev' }])
    })

    it('getProjectsForEmployee returns empty array before fetch', () => {
        const store = useReferenceDataStore()
        expect(store.getProjectsForEmployee(10, 1)).toEqual([])
    })

    it('getProjectsForEmployee returns data after fetchProjectsForEmployee', async () => {
        const store = useReferenceDataStore()
        await store.fetchProjectsForEmployee(10, 1)
        expect(store.getProjectsForEmployee(10, 1)).toEqual([{ id: 30, name: 'App' }])
    })

    it('companies list is populated after fetchCompanies', async () => {
        const store = useReferenceDataStore()
        await store.fetchCompanies()
        expect(store.companies).toEqual([{ id: 1, name: 'Acme' }])
    })

    it('fetchCompanies does not re-fetch if already cached', async () => {
        const { api } = await import('../services/api.js')
        const store   = useReferenceDataStore()

        await store.fetchCompanies()
        await store.fetchCompanies()

        expect(api.getCompanies).toHaveBeenCalledTimes(1)
    })
})

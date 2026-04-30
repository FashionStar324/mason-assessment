import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '../services/api.js'

export const useReferenceDataStore = defineStore('referenceData', () => {
    const companies = ref([])

    // Keyed by companyId
    const employeesByCompany = ref({})
    const projectsByCompany  = ref({})
    const tasksByCompany     = ref({})

    // Keyed by `${employeeId}_${companyId}`
    const projectsByEmployeeCompany = ref({})

    async function fetchCompanies() {
        if (companies.value.length) return
        companies.value = await api.getCompanies()
    }

    async function fetchEmployeesForCompany(companyId) {
        if (employeesByCompany.value[companyId]) return
        employeesByCompany.value[companyId] = await api.getEmployees(companyId)
    }

    async function fetchProjectsForCompany(companyId) {
        if (projectsByCompany.value[companyId]) return
        projectsByCompany.value[companyId] = await api.getProjects(companyId)
    }

    async function fetchTasksForCompany(companyId) {
        if (tasksByCompany.value[companyId]) return
        tasksByCompany.value[companyId] = await api.getTasks(companyId)
    }

    async function fetchProjectsForEmployee(employeeId, companyId) {
        const key = `${employeeId}_${companyId}`
        if (projectsByEmployeeCompany.value[key]) return
        projectsByEmployeeCompany.value[key] = await api.getProjectsForEmployee(employeeId, companyId)
    }

    function getEmployees(companyId) {
        return employeesByCompany.value[companyId] ?? []
    }

    function getProjects(companyId) {
        return projectsByCompany.value[companyId] ?? []
    }

    function getTasks(companyId) {
        return tasksByCompany.value[companyId] ?? []
    }

    function getProjectsForEmployee(employeeId, companyId) {
        return projectsByEmployeeCompany.value[`${employeeId}_${companyId}`] ?? []
    }

    return {
        companies,
        fetchCompanies,
        fetchEmployeesForCompany,
        fetchProjectsForCompany,
        fetchTasksForCompany,
        fetchProjectsForEmployee,
        getEmployees,
        getProjects,
        getTasks,
        getProjectsForEmployee,
    }
})

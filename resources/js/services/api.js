import axios from 'axios'

const http = axios.create({
    baseURL: '/api',
    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
})

export const api = {
    // Reference data
    getCompanies: () =>
        http.get('/companies').then(r => r.data),

    getEmployees: (companyId) =>
        http.get(`/companies/${companyId}/employees`).then(r => r.data),

    getProjects: (companyId) =>
        http.get(`/companies/${companyId}/projects`).then(r => r.data),

    getTasks: (companyId) =>
        http.get(`/companies/${companyId}/tasks`).then(r => r.data),

    getProjectsForEmployee: (employeeId, companyId) =>
        http.get(`/employees/${employeeId}/companies/${companyId}/projects`).then(r => r.data),

    // Time entries
    getTimeEntries: (params = {}) =>
        http.get('/time-entries', { params }).then(r => r.data),

    createTimeEntries: (entries) =>
        http.post('/time-entries', { entries }).then(r => r.data),

    updateTimeEntry: (id, data) =>
        http.put(`/time-entries/${id}`, data).then(r => r.data),

    deleteTimeEntry: (id) =>
        http.delete(`/time-entries/${id}`),

    parseEntry: (text, companyId = null) =>
        http.post('/ai/parse-entry', { text, company_id: companyId }).then(r => r.data),
}

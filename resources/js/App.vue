<script setup>
import { ref, onMounted } from 'vue'
import { useReferenceDataStore } from './stores/referenceData.js'
import CompanySelector from './components/layout/CompanySelector.vue'
import NewEntriesTab from './components/entries/NewEntriesTab.vue'
import HistoryTab from './components/history/HistoryTab.vue'

const store = useReferenceDataStore()

const activeTab = ref('new')
const selectedCompanyId = ref(null) // null = All

onMounted(() => store.fetchCompanies())
</script>

<template>
  <div class="min-h-screen">
    <!-- Header -->
    <header class="bg-white border-b border-gray-200 shadow-sm">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-14 items-center justify-between">
          <h1 class="text-lg font-semibold text-gray-900">Time Tracker</h1>
          <CompanySelector
            v-model="selectedCompanyId"
            :companies="store.companies"
          />
        </div>
      </div>
    </header>

    <!-- Tab nav -->
    <div class="bg-white border-b border-gray-200">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav class="flex gap-6" aria-label="Tabs">
          <button
            v-for="tab in [{ id: 'new', label: 'New Entries' }, { id: 'history', label: 'History' }]"
            :key="tab.id"
            class="py-3 text-sm font-medium border-b-2 transition-colors focus:outline-none"
            :class="activeTab === tab.id
              ? 'border-indigo-600 text-indigo-600'
              : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
            @click="activeTab = tab.id"
          >
            {{ tab.label }}
          </button>
        </nav>
      </div>
    </div>

    <!-- Tab content -->
    <main class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-6">
      <NewEntriesTab
        v-if="activeTab === 'new'"
        :selected-company-id="selectedCompanyId"
      />
      <HistoryTab
        v-if="activeTab === 'history'"
        :selected-company-id="selectedCompanyId"
      />
    </main>
  </div>
</template>

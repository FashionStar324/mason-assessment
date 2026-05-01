<script setup>
import { ref } from 'vue'
import { api } from '../../services/api.js'

const props = defineProps({
    selectedCompanyId: { type: Number, default: null },
})

const emit = defineEmits(['parsed'])

const text         = ref('')
const loading      = ref(false)
const fieldErrors  = ref(null)
const generalError = ref(null)

async function parse() {
    if (!text.value.trim() || loading.value) return

    fieldErrors.value  = null
    generalError.value = null
    loading.value      = true

    try {
        const result = await api.parseEntry(text.value.trim(), props.selectedCompanyId)
        text.value = ''
        emit('parsed', result)
    } catch (err) {
        const data = err.response?.data
        if (err.response?.status === 422) {
            const parseFields = ['company', 'employee', 'project', 'task', 'date', 'hours']
            const errors = data?.errors ?? {}
            const hasParseErrors = Object.keys(errors).some(k => parseFields.includes(k))
            if (hasParseErrors) {
                fieldErrors.value = errors
            } else {
                const first = Object.values(errors)[0]
                generalError.value = Array.isArray(first) ? first[0] : (first ?? data?.message ?? 'Validation failed.')
            }
        } else {
            generalError.value = data?.message ?? 'An unexpected error occurred. Please try again.'
        }
    } finally {
        loading.value = false
    }
}
</script>

<template>
  <div class="rounded-lg border border-violet-100 bg-violet-50 px-4 py-3">
    <div class="flex items-center gap-1.5 mb-2">
      <svg class="h-3.5 w-3.5 text-violet-500" fill="currentColor" viewBox="0 0 20 20">
        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
      </svg>
      <span class="text-xs font-semibold text-violet-700 uppercase tracking-wide">AI Entry</span>
    </div>

    <div class="flex gap-2">
      <input
        v-model="text"
        type="text"
        placeholder='e.g. "John Smith worked on Website Redesign for Acme Corp on 01/01/2026 doing Development for 4 hours"'
        class="flex-1 rounded-md border border-violet-200 bg-white px-3 py-2 text-sm placeholder-gray-400 focus:border-violet-400 focus:outline-none focus:ring-1 focus:ring-violet-400 disabled:opacity-60"
        :disabled="loading"
        @keydown.enter.prevent="parse"
      />
      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-md bg-violet-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-violet-700 disabled:cursor-not-allowed disabled:opacity-50"
        :disabled="loading || !text.trim()"
        @click="parse"
      >
        <svg v-if="loading" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
        </svg>
        {{ loading ? 'Parsing…' : 'Parse' }}
      </button>
    </div>

    <!-- Field-level parse errors -->
    <div v-if="fieldErrors" class="mt-2 rounded-md border border-red-200 bg-red-50 px-3 py-2">
      <p class="text-xs font-medium text-red-700 mb-1">Could not parse the following fields:</p>
      <ul class="list-inside list-disc space-y-0.5 text-xs text-red-600">
        <li v-for="(msg, field) in fieldErrors" :key="field">
          <span class="capitalize">{{ field }}</span>: {{ msg }}
        </li>
      </ul>
    </div>

    <p v-else-if="generalError" class="mt-2 text-xs text-red-600">{{ generalError }}</p>
  </div>
</template>

<script setup>
defineProps({
  companies: { type: Array, default: () => [] },
  modelValue: { type: Number, default: null },
})
defineEmits(['update:modelValue'])
</script>

<template>
  <div class="flex items-center gap-2">
    <label for="global-company" class="text-sm text-gray-600 whitespace-nowrap">Company</label>
    <select
      id="global-company"
      class="field w-44"
      :value="modelValue"
      @change="$emit('update:modelValue', $event.target.value ? Number($event.target.value) : null)"
    >
      <option :value="null">All</option>
      <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
    </select>
  </div>
</template>

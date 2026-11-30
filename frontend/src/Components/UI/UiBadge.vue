<template>
  <span :class="badgeClass">
    <slot />
  </span>
</template>

<script setup>
import { computed } from 'vue'
const props = defineProps({
  color: { type: String, default: 'slate' }, // slate, indigo, emerald, amber, red, violet
  size: { type: String, default: 'md' } // sm, md
})
const badgeClass = computed(()=>{
  const base = 'inline-flex items-center font-[550] border rounded-full'
  const sizes = {
    sm: 'text-[9px] px-1.5 py-0.5',
    md: 'text-[10px] px-2 py-0.5'
  }
  const colors = {
    slate: 'bg-base-300/30 text-base-content border-base-300/50',
    indigo: 'bg-primary text-primary border-primary',
    emerald: 'bg-success text-success border-success',
    amber: 'bg-warning text-warning border-warning',
    red: 'bg-error text-error border-error',
    violet: 'bg-secondary text-secondary border-secondary',
  }
  return [base, sizes[props.size], colors[props.color] || colors.slate].join(' ')
})
</script>

<template>
  <span :class="badgeClass"><slot /></span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  color: { type: String, default: 'neutral' },
  size: { type: String, default: 'md' },
})

const colors = {
  neutral: 'badge-neutral',
  slate: 'badge-secondary',
  indigo: 'badge-primary',
  primary: 'badge-primary',
  secondary: 'badge-secondary',
  violet: 'badge-secondary',
  success: 'badge-success',
  emerald: 'badge-success',
  warning: 'badge-warning',
  amber: 'badge-warning',
  error: 'badge-error',
  red: 'badge-error',
}

const sizes = { xs: 'badge-xs', sm: 'badge-sm', md: '', lg: 'badge-lg' }

const badgeClass = computed(() =>
  ['badge', colors[props.color] ?? 'badge-neutral', sizes[props.size] ?? ''].filter(Boolean).join(' '))
</script>

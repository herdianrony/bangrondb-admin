<template>
  <span :class="badgeClass"><slot /></span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  color: { type: String, default: 'neutral' }, // neutral | primary | secondary | accent | info | success | warning | error
  size: { type: String, default: 'md' }, // xs | sm | md | lg
})
const colors = {
  slate: 'badge badge-ghost',
  neutral: 'badge-neutral',
  indigo: 'badge-primary',
  primary: 'badge-primary',
  secondary: 'badge-secondary',
  violet: 'badge-secondary',
  emerald: 'badge badge-success',
  success: 'badge badge-success',
  amber: 'badge badge-warning',
  warning: 'badge badge-warning',
  red: 'badge-error',
  error: 'badge-error',
}
const sizes = { sm: 'badge-sm', xs: 'badge-xs', md: '', lg: 'badge-lg' }
const badgeClass = computed(() => ['badge', colors[props.color] ?? 'badge badge-ghost', sizes[props.size] ?? ''].filter(Boolean).join(' '))
</script>

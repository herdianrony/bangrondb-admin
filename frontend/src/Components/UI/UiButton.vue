<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    :class="classes"
    @click="$emit('click', $event)"
  >
    <span v-if="loading" class="loading loading-spinner loading-sm"></span>
    <component v-if="icon && !loading" :is="icon" :size="iconSize" />
    <slot />
  </button>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  variant: { type: String, default: 'primary' },
  // primary | secondary | accent | info | success | warning | danger |
  // ghost | link | outline | soft | subtle (legacy alias of link)
  size: { type: String, default: 'md' }, // xs | sm | md | lg
  disabled: Boolean,
  loading: Boolean,
  type: { type: String, default: 'button' },
  icon: { type: [Object, Function], default: null },
  block: Boolean,
})
defineEmits(['click'])

const sizes = { xs: 'btn-xs', sm: 'btn-sm', md: '', lg: 'btn-lg' }
const variants = {
  primary: 'btn-primary',
  secondary: 'btn-secondary',
  accent: 'btn-accent',
  info: 'btn-info',
  success: 'btn-success',
  warning: 'btn-warning',
  danger: 'btn-error',
  ghost: 'btn-ghost',
  link: 'btn-link',
  outline: 'btn-outline',
  soft: 'btn-soft',
  subtle: 'btn-link',
}
const classes = computed(() => [
  'btn',
  sizes[props.size] ?? '',
  variants[props.variant] ?? variants.primary,
  props.block ? 'btn-block' : '',
  props.loading ? 'btn-disabled' : '',
].filter(Boolean).join(' '))

const iconSize = computed(() => props.size === 'xs' ? 12 : props.size === 'sm' ? 14 : props.size === 'lg' ? 18 : 15)
</script>

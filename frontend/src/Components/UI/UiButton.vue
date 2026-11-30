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
  variant: { type: String, default: 'primary' }, // primary | secondary | ghost | danger | subtle
  size: { type: String, default: 'md' }, // sm | md | lg
  disabled: Boolean,
  loading: Boolean,
  type: { type: String, default: 'button' },
  icon: { type: [Object, Function], default: null },
  block: Boolean,
})
defineEmits(['click'])

const sizes = { sm: 'btn btn-sm', md: '', lg: 'btn-lg' }
const variants = {
  primary: 'btn-primary',
  secondary: 'btn-secondary',
  ghost: 'btn btn-ghost',
  danger: 'btn-error',
  subtle: 'btn-link',
}
const classes = computed(() => [
  'btn',
  sizes[props.size] ?? '',
  variants[props.variant] ?? variants.primary,
  props.block ? 'btn-block' : '',
  props.loading ? 'btn-disabled' : '',
].filter(Boolean).join(' '))

const iconSize = computed(() => props.size === 'sm' ? 14 : props.size === 'lg' ? 18 : 15)
</script>

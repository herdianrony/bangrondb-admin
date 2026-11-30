<template>
  <div :class="cardClass">
    <div v-if="padding" class="card-body"><slot /></div>
    <slot v-else />
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  padding: { type: Boolean, default: true },
  hover: { type: Boolean, default: false },
  variant: { type: String, default: 'solid' }, // solid | outline | dashed
  shadow: { type: String, default: 'sm' }, // none | sm | md | lg
  className: { type: String, default: '' },
})

// Official DaisyUI 5 card patterns (card + bg-base-* + border + shadow)
const variants = {
  solid: 'bg-base-200 border-base-300/40',
  outline: 'bg-base-100 border-base-300/60',
  dashed: 'bg-base-100 border-base-300/60 border-dashed',
}
const shadows = { none: '', sm: 'shadow-sm', md: 'shadow-md', lg: 'shadow-lg' }

const cardClass = computed(() => [
  'card border',
  variants[props.variant] ?? variants.solid,
  shadows[props.shadow] ?? shadows.sm,
  props.hover ? 'hover:shadow-lg hover:border-primary/40 hover:-translate-y-0.5' : '',
  props.className,
].filter(Boolean).join(' '))
</script>

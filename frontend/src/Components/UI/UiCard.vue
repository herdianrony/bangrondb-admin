<script setup>
import { computed } from 'vue'
import { Card } from '@/components/ui/card'

const props = defineProps({
  padding: { type: Boolean, default: true },
  hover: { type: Boolean, default: false },
  variant: { type: String, default: 'solid' },
  shadow: { type: String, default: 'sm' },
  className: { type: String, default: '' },
})

const variants = {
  solid: 'bg-card',
  outline: 'bg-card',
  dashed: 'bg-card border-dashed',
}
const shadows = { none: 'shadow-none', sm: 'shadow-sm', md: 'shadow-md', lg: 'shadow-lg' }

const cardClass = computed(() => [
  variants[props.variant] ?? variants.solid,
  shadows[props.shadow] ?? shadows.sm,
  props.hover ? 'transition-all hover:shadow-md hover:-translate-y-0.5' : '',
  props.className,
].filter(Boolean).join(' '))
</script>

<template>
  <Card :class="cardClass">
    <div v-if="padding" class="p-6"><slot /></div>
    <slot v-else />
  </Card>
</template>

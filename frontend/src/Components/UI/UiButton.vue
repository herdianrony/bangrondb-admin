<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    :class="classes"
    @click="$emit('click', $event)"
  >
    <Loader2 v-if="loading" :size="iconSize" class="animate-spin" />
    <component v-if="icon && !loading" :is="icon" :size="iconSize" />
    <slot />
  </button>
</template>

<script setup>
import { computed } from 'vue'
import { Loader2 } from '@lucide/vue'

const props = defineProps({
  variant: { type: String, default: 'primary' }, // primary | ghost | danger | secondary | subtle
  size: { type: String, default: 'md' }, // sm | md | lg
  disabled: Boolean,
  loading: Boolean,
  type: { type: String, default: 'button' },
  icon: { type: [Object, Function], default: null },
  block: Boolean,
})

defineEmits(['click'])

const classes = computed(() => {
  const base = 'inline-flex items-center justify-center gap-2 font-[550] transition-all select-none focus:outline-none focus:ring-2 focus:ring-indigo-500/30 disabled:opacity-50 disabled:cursor-not-allowed active:scale-[0.97]'
  const sizes = {
    sm: 'px-3 py-1.5 text-[12px] rounded-xl',
    md: 'px-3.5 py-2 text-[13px] rounded-xl',
    lg: 'px-4 py-2.5 text-[14px] rounded-2xl'
  }
  const variants = {
    primary: 'bg-gradient-to-r from-primary to-secondary text-base-content shadow shadow-primary/20 hover:opacity-95',
    secondary: 'bg-base-300/30 text-base-content border border-base-300/50 hover:bg-base-300/30',
    ghost: 'border border-base-300/40 text-base-content hover:bg-base-300/20',
    danger: 'bg-error text-base-content hover:bg-error border border-error',
    subtle: 'text-base-content/70 hover:text-base-content hover:bg-base-300/20',
  }
  return [
    base,
    sizes[props.size] || sizes.md,
    variants[props.variant] || variants.primary,
    props.block ? 'w-full' : ''
  ].join(' ')
})

const iconSize = computed(()=> props.size==='sm' ? 14 : props.size==='lg' ? 18 : 15)
</script>

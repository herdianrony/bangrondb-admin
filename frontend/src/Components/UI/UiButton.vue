<script setup>
import { computed } from 'vue'
import { Button } from '@/components/ui/button'

const props = defineProps({
  variant: { type: String, default: 'primary' },
  size: { type: String, default: 'md' },
  disabled: Boolean,
  loading: Boolean,
  type: { type: String, default: 'button' },
  icon: { type: [Object, Function], default: null },
  block: Boolean,
})
defineEmits(['click'])

const variants = {
  primary: 'default',
  secondary: 'secondary',
  accent: 'secondary',
  info: 'info',
  success: 'success',
  warning: 'warning',
  danger: 'destructive',
  ghost: 'ghost',
  link: 'link',
  outline: 'outline',
  soft: 'secondary',
  subtle: 'link',
}
const sizes = { xs: 'xs', sm: 'sm', md: 'default', lg: 'lg' }
const shVariant = computed(() => variants[props.variant] ?? 'default')
const shSize = computed(() => sizes[props.size] ?? 'default')
const iconSize = computed(() => props.size === 'xs' ? 12 : props.size === 'sm' ? 14 : props.size === 'lg' ? 18 : 15)
</script>

<template>
  <Button
    :variant="shVariant"
    :size="shSize"
    :type="type"
    :disabled="disabled || loading"
    :class="block ? 'w-full' : ''"
    @click="$emit('click', $event)"
  >
    <span v-if="loading" class="size-3.5 animate-spin rounded-full border-2 border-current border-t-transparent" />
    <component v-if="icon && !loading" :is="icon" :size="iconSize" />
    <slot />
  </Button>
</template>

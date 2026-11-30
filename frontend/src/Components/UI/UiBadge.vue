<script setup>
import { Badge } from '@/components/ui/badge'
const props = defineProps({
  color: { type: String, default: 'neutral' },
  size: { type: String, default: 'md' },
})
const variants = {
  neutral: 'outline', slate: 'secondary', indigo: 'default', primary: 'default',
  secondary: 'secondary', violet: 'secondary', success: 'success', emerald: 'success',
  warning: 'warning', amber: 'warning', error: 'destructive', red: 'destructive',
}
const sizes = { xs: 'text-[10px] px-1.5 py-0', sm: 'text-xs px-2 py-0.5', md: '', lg: 'text-sm px-3 py-1' }
</script>
<template><Badge :variant="variants[color] ?? 'outline'" :class="sizes[size] ?? ''"><slot /></Badge></template>

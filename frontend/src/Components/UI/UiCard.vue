<template>
  <div :class="[
    'bg-base-200/90 backdrop-blur border border-base-300/40 rounded-2xl shadow-sm',
    padding ? 'p-5' : '',
    hover ? 'hover:border-base-300/40 hover:shadow-lg hover:shadow-black/20 transition-all duration-200' : '',
    className
  ]">
    <slot />
  </div>
</template>

<script setup>
defineProps({
  padding: { type: Boolean, default: true },
  hover: { type: Boolean, default: false },
  className: { type: String, default: '' }
})
</script>

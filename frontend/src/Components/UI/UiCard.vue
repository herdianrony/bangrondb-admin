<template>
  <div :class="[
    'card bg-base-200 border border-base-300 shadow-sm',
    hover ? 'hover:shadow-xl transition-shadow duration-200' : '',
    className
  ]">
    <div v-if="padding" class="card-body"><slot /></div>
    <slot v-else />
  </div>
</template>

<script setup>
defineProps({
  padding: { type: Boolean, default: true },
  hover: { type: Boolean, default: false },
  className: { type: String, default: '' },
})
</script>

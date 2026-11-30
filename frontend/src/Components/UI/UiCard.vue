<template>
  <div :class="['card', 'card-bordered', 'card-shadow', hover ? 'card-hover' : '', className]">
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

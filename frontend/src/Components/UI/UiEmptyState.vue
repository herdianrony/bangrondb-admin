<template>
  <div class="hero py-14 text-center rounded-box border border-base-300/40 border-dashed bg-base-200/50">
    <div class="hero-content flex-col max-w-sm">
      <div v-if="icon" class="grid size-12 place-items-center rounded-box bg-base-300 text-base-content/60">
        <component :is="icon" :size="22" />
      </div>
      <div class="font-semibold text-base-content">{{ title }}</div>
      <p v-if="description" class="text-sm text-base-content/60">{{ description }}</p>
      <div v-if="$slots.action"><slot name="action" /></div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  icon: [Object, Function],
  title: { type: String, default: 'No data' },
  description: String,
})
</script>

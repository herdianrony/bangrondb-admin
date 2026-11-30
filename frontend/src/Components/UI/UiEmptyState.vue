<script setup>
defineProps({ icon: [Object, Function], title: { type: String, default: 'No data' }, description: String })
</script>
<template>
  <div class="flex flex-col items-center justify-center rounded-lg border border-dashed border-border bg-muted/30 py-14 text-center">
    <div v-if="icon" class="grid size-12 place-items-center rounded-lg bg-muted text-muted-foreground mb-3">
      <component :is="icon" :size="22" />
    </div>
    <div class="font-semibold text-foreground">{{ title }}</div>
    <p v-if="description" class="text-sm text-muted-foreground mt-1 max-w-sm">{{ description }}</p>
    <div v-if="$slots.action" class="mt-4"><slot name="action" /></div>
  </div>
</template>

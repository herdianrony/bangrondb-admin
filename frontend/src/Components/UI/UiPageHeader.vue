<template>
  <div class="mb-6 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
    <div class="flex items-start gap-3 min-w-0">
      <div v-if="icon" class="grid size-10 shrink-0 place-items-center rounded-box bg-primary text-primary-content">
        <component :is="icon" :size="18" />
      </div>
      <div class="min-w-0">
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight flex items-center gap-2 flex-wrap">
          {{ title }}<slot name="badge" />
        </h1>
        <p v-if="description" class="text-sm text-base-content/65 mt-1 max-w-2xl">{{ description }}</p>
        <div v-if="$slots.breadcrumbs" class="mt-2"><slot name="breadcrumbs" /></div>
      </div>
    </div>
    <div v-if="$slots.actions" class="flex items-center gap-2 shrink-0"><slot name="actions" /></div>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, required: true },
  description: String,
  icon: [Object, Function, String],
})
</script>

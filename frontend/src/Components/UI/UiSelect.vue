<script setup>
import { Label } from '@/components/ui/label'
const props = defineProps({
  modelValue: [String, Number], label: String, options: { type: Array, default: () => [] },
  optionValue: { type: String, default: 'value' }, optionLabel: { type: String, default: 'label' },
  placeholder: String, hint: String, error: String, disabled: Boolean, required: Boolean,
})
defineEmits(['update:modelValue'])
const optValue = (o) => typeof o === 'object' ? (o[props.optionValue] ?? o.value ?? o.name ?? o._id) : o
const optLabel = (o) => typeof o === 'object' ? (o[props.optionLabel] ?? o.label ?? o.name ?? optValue(o)) : o
</script>
<template>
  <div class="space-y-2 w-full">
    <Label v-if="label">{{ label }}<span v-if="required" class="text-destructive"> *</span></Label>
    <select
      class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
      :class="error ? 'border-destructive focus-visible:ring-destructive' : ''"
      :value="modelValue" :disabled="disabled" :required="required"
      @change="$emit('update:modelValue', $event.target.value)"
    >
      <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
      <slot>
        <option v-for="opt in options" :key="optValue(opt)" :value="optValue(opt)">{{ optLabel(opt) }}</option>
      </slot>
    </select>
    <p v-if="hint" class="text-xs text-muted-foreground">{{ hint }}</p>
  </div>
</template>

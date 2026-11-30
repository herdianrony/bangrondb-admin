<script setup>
import { Textarea } from '@/components/ui/textarea'
import { Label } from '@/components/ui/label'
defineProps({
  modelValue: String, label: String, placeholder: String,
  rows: { type: [Number, String], default: 3 }, hint: String, error: String, disabled: Boolean, required: Boolean,
})
defineEmits(['update:modelValue'])
</script>
<template>
  <div class="space-y-2 w-full">
    <Label v-if="label">{{ label }}<span v-if="required" class="text-destructive"> *</span></Label>
    <Textarea
      :value="modelValue" :placeholder="placeholder" :rows="rows" :disabled="disabled" :required="required"
      :class="error ? 'border-destructive focus-visible:ring-destructive' : ''"
      @update:model-value="$emit('update:modelValue', $event)"
    />
    <p v-if="hint" class="text-xs text-muted-foreground">{{ hint }}</p>
  </div>
</template>

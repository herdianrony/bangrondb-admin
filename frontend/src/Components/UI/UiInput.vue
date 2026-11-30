<script setup>
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'

defineProps({
  modelValue: [String, Number],
  label: String,
  placeholder: String,
  type: { type: String, default: 'text' },
  hint: String,
  error: String,
  disabled: Boolean,
  readonly: Boolean,
  required: Boolean,
  leftIcon: [Object, Function],
  rightIcon: [Object, Function],
})
defineEmits(['update:modelValue'])
</script>

<template>
  <div class="space-y-2 w-full">
    <Label v-if="label">{{ label }}<span v-if="required" class="text-destructive"> *</span></Label>
    <div class="relative w-full">
      <component v-if="leftIcon" :is="leftIcon" :size="15" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground pointer-events-none" />
      <Input
        :type="type"
        :value="modelValue"
        :placeholder="placeholder"
        :disabled="disabled"
        :required="required"
        :readonly="readonly"
        :class="[
          error ? 'border-destructive focus-visible:ring-destructive' : '',
          leftIcon ? 'pl-10' : '',
          rightIcon ? 'pr-10' : '',
          $attrs.class || '',
        ]"
        @update:model-value="$emit('update:modelValue', $event)"
        v-bind="$attrs"
      />
      <component v-if="rightIcon" :is="rightIcon" :size="15" class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground pointer-events-none" />
    </div>
    <p v-if="hint && !error" class="text-xs text-muted-foreground">{{ hint }}</p>
    <p v-if="error" class="text-xs text-destructive">{{ error }}</p>
  </div>
</template>

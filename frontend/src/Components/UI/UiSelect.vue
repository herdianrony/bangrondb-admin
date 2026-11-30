<template>
  <fieldset class="fieldset w-full">
    <legend v-if="label" class="fieldset-legend text-xs uppercase tracking-wider">
      {{ label }}<span v-if="required" class="text-error"> *</span>
    </legend>
    <select
      class="select w-full"
      :class="error ? 'select-error' : ''"
      :value="modelValue"
      :disabled="disabled"
      :required="required"
      @change="$emit('update:modelValue', $event.target.value)"
    >
      <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
      <slot>
        <option v-for="opt in options" :key="optValue(opt)" :value="optValue(opt)">{{ optLabel(opt) }}</option>
      </slot>
    </select>
    <p v-if="hint" class="label text-xs text-base-content/60">{{ hint }}</p>
  </fieldset>
</template>

<script setup>
const props = defineProps({
  modelValue: [String, Number],
  label: String,
  options: { type: Array, default: () => [] },
  optionValue: { type: String, default: 'value' },
  optionLabel: { type: String, default: 'label' },
  placeholder: String,
  hint: String,
  error: String,
  disabled: Boolean,
  required: Boolean,
})
defineEmits(['update:modelValue'])
const optValue = (o) => typeof o === 'object' ? (o[props.optionValue] ?? o.value ?? o.name ?? o._id) : o
const optLabel = (o) => typeof o === 'object' ? (o[props.optionLabel] ?? o.label ?? o.name ?? optValue(o)) : o
</script>

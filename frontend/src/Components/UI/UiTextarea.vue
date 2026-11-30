<template>
  <fieldset class="fieldset w-full">
    <legend v-if="label" class="fieldset-legend text-xs uppercase tracking-wider">
      {{ label }}<span v-if="required" class="text-error"> *</span>
    </legend>
    <textarea
      class="textarea w-full"
      :class="error ? 'textarea-error' : ''"
      :value="modelValue"
      :placeholder="placeholder"
      :rows="rows"
      :disabled="disabled"
      :required="required"
      @input="$emit('update:modelValue', $event.target.value)"
    />
    <p v-if="hint" class="label text-xs text-base-content/60">{{ hint }}</p>
  </fieldset>
</template>

<script setup>
defineProps({
  modelValue: String,
  label: String,
  placeholder: String,
  rows: { type: [Number, String], default: 3 },
  hint: String,
  error: String,
  disabled: Boolean,
  required: Boolean,
})
defineEmits(['update:modelValue'])
</script>

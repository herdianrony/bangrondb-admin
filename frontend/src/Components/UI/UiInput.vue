<template>
  <fieldset class="fieldset w-full">
    <legend v-if="label" class="fieldset-legend text-xs uppercase tracking-wider">
      {{ label }}<span v-if="required" class="text-error"> *</span>
    </legend>
    <div class="relative w-full">
      <component v-if="leftIcon" :is="leftIcon" :size="15"
        class="absolute left-3 top-1/2 -translate-y-1/2 text-base-content/60 pointer-events-none" />
      <input
        :type="type"
        :value="modelValue"
        :placeholder="placeholder"
        :disabled="disabled"
        :required="required"
        :readonly="readonly"
        :class="[
          'input w-full',
          error ? 'input-error' : '',
          leftIcon ? 'pl-10' : '',
          rightIcon ? 'pr-10' : '',
          $attrs.class || ''
        ]"
        @input="$emit('update:modelValue', $event.target.value)"
        v-bind="$attrs"
      />
      <component v-if="rightIcon" :is="rightIcon" :size="15"
        class="absolute right-3 top-1/2 -translate-y-1/2 text-base-content/60 pointer-events-none" />
    </div>
    <p v-if="hint && !error" class="label text-xs text-base-content/60">{{ hint }}</p>
    <p v-if="error" class="label text-xs text-error">{{ error }}</p>
  </fieldset>
</template>

<script setup>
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

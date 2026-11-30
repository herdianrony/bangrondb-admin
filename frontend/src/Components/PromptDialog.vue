<template>
  <AppModal :model-value="visible" @update:model-value="$emit('update:visible', $event)" @close="$emit('cancel')">
    <h3 class="font-bold text-lg">{{ title }}</h3>
    <fieldset class="fieldset mt-4">
      <legend v-if="label" class="fieldset-legend">{{ label }}</legend>
      <input
        ref="inputRef"
        class="input w-full"
        :value="modelValue"
        :placeholder="placeholder"
        @input="$emit('update:modelValue', $event.target.value)"
        @keyup.enter="$emit('confirm')"
      />
    </fieldset>
    <div class="modal-action">
      <button class="btn btn-ghost" @click="$emit('cancel')">Batal</button>
      <button class="btn btn-primary" @click="$emit('confirm')">OK</button>
    </div>
  </AppModal>
</template>

<script setup>
import { watch, ref, nextTick } from 'vue'
import AppModal from '@/Components/AppModal.vue'

const props = defineProps({
  visible: { type: Boolean, default: false },
  modelValue: { type: String, default: '' },
  title: { type: String, default: 'Input' },
  label: { type: String, default: '' },
  placeholder: { type: String, default: '' },
})
defineEmits(['update:visible', 'update:modelValue', 'confirm', 'cancel'])
const inputRef = ref(null)
watch(() => props.visible, (v) => { if (v) nextTick(() => inputRef.value?.focus()) })
</script>

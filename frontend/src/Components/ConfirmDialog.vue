<template>
  <AppModal :model-value="modelValue" @update:model-value="$emit('update:modelValue', $event)" @close="$emit('cancel')">
    <div role="alert" class="alert" :class="danger ? 'alert-error' : 'alert-info'">
      <AlertTriangle class="size-5 shrink-0" />
      <div class="min-w-0">
        <h3 class="font-bold">{{ title }}</h3>
        <p v-if="message" class="text-sm opacity-80 whitespace-pre-line">{{ message }}</p>
      </div>
    </div>
    <div class="modal-action">
      <button class="btn btn-ghost" @click="$emit('cancel')">Batal</button>
      <button class="btn" :class="danger ? 'btn-error' : 'btn-primary'" @click="$emit('confirm')">{{ confirmText }}</button>
    </div>
  </AppModal>
</template>

<script setup>
import { AlertTriangle } from '@lucide/vue'
import AppModal from '@/Components/AppModal.vue'

defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, default: 'Konfirmasi' },
  message: { type: String, default: '' },
  confirmText: { type: String, default: 'OK' },
  danger: { type: Boolean, default: false },
})
defineEmits(['update:modelValue', 'confirm', 'cancel'])
</script>

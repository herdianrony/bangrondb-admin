<template>
  <Teleport to="body">
    <div v-if="modelValue" class="modal modal-open" role="dialog" aria-modal="true">
      <div class="modal-box w-full" :class="maxWidthClass">
        <slot :close="close" />
      </div>
      <div class="modal-backdrop" @click="closable && close()"></div>
    </div>
  </Teleport>
</template>

<script setup>
import { watch, onBeforeUnmount } from 'vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  closable: { type: Boolean, default: true },
  maxWidth: { type: String, default: 'max-w-sm' },
})
const emit = defineEmits(['update:modelValue', 'close'])
const maxWidthClass = props.maxWidth

function close() {
  if (!props.closable) return
  emit('update:modelValue', false)
  emit('close')
}
function onKey(e) { if (e.key === 'Escape') close() }

watch(() => props.modelValue, (open) => {
  if (open) window.addEventListener('keydown', onKey)
  else window.removeEventListener('keydown', onKey)
})
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))
</script>

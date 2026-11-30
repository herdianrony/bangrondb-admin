<template>
  <div class="toast toast-top toast-end z-[100]">
    <TransitionGroup name="toast">
      <div
        v-for="t in toasts"
        :key="t.id"
        role="alert"
        class="alert shadow-lg"
        :class="[alertClass[t.type] || 'alert-info', { 'opacity-0': t.leaving }]"
      >
        <component :is="iconMap[t.type]" class="size-4 shrink-0" />
        <span class="text-sm">{{ t.message }}</span>
        <button class="btn btn-ghost btn-xs" @click="dismiss(t.id)"><X class="size-3.5" /></button>
      </div>
    </TransitionGroup>
  </div>
</template>

<script setup>
import { X, CheckCircle2, AlertCircle, Info, AlertTriangle } from '@lucide/vue'
import { useToast } from '@/composables/useToast'

const { toasts, dismiss } = useToast()
const iconMap = { success: CheckCircle2, error: AlertCircle, info: Info, warning: AlertTriangle }
const alertClass = { success: 'alert-success', error: 'alert-error', info: 'alert-info', warning: 'alert-warning' }
</script>

<style scoped>
.toast-enter-active, .toast-leave-active { transition: all 0.25s ease; }
.toast-enter-from, .toast-leave-to { opacity: 0; transform: translateX(40px); }
</style>

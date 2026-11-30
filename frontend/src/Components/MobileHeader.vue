<template>
  <header class="sticky top-0 z-30 lg:hidden bg-base-200/90 backdrop-blur-2xl border-b border-base-300/40 px-4 py-3 flex items-center gap-3">
    <button class="p-2 -ml-1 rounded-xl hover:bg-base-300/20 text-base-content/70" @click="$emit('open')">
      <Menu class="w-5 h-5" />
    </button>
    <div class="flex items-center gap-2.5">
      <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-primary to-secondary grid place-items-center">
        <Box class="w-3.5 h-3.5 text-base-content" />
      </div>
      <span class="font-semibold text-sm text-base-content">{{ title }}</span>
    </div>
  </header>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { Menu, Box } from '@lucide/vue'

defineEmits(['open'])

const page = usePage()
const currentPath = computed(() => page.url || window.location.pathname)

const title = computed(() => {
  const path = currentPath.value
  const m = path.match(/^\/databases\/([^/]+)(?:\/collections\/([^/]+))?/)
  if (m) return m[2] ? m[2] : m[1]
  if (path === '/') return 'Overview'
  if (path.startsWith('/auth/')) return 'Auth'
  return 'Bangron Studio'
})
</script>

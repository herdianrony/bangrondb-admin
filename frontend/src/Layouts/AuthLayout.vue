<template>
  <div class="hero min-h-screen bg-base-200 relative overflow-hidden">
    <!-- Ambient glows (decorative only) -->
    <div class="absolute inset-0 pointer-events-none z-0">
      <div class="absolute w-[600px] h-[400px] top-[10%] left-[10%] rounded-full bg-primary/[0.07] blur-[120px]"></div>
      <div class="absolute w-[500px] h-[350px] bottom-[10%] right-[10%] rounded-full bg-secondary/[0.06] blur-[100px]"></div>
    </div>

    <div class="hero-content z-10 flex-col w-full">
      <!-- Brand header (official hero pattern) -->
      <div class="text-center mb-6">
        <div class="grid size-12 mx-auto place-items-center rounded-box bg-gradient-to-br from-primary to-secondary shadow-lg">
          <Box :size="22" class="text-primary-content" />
        </div>
        <h1 class="text-2xl font-bold tracking-tight mt-3">Bangron Studio</h1>
        <p class="text-sm text-base-content/60 mt-1">Database admin &amp; content platform</p>
      </div>

      <!-- Auth card (official card pattern) -->
      <div class="card bg-base-100 w-full max-w-sm shadow-xl border border-base-300/40">
        <div class="card-body">
          <slot />
        </div>
      </div>

      <p class="text-xs text-base-content/45 mt-6">Bangron Studio v2.3 Clarity • RBAC user→role→resource→action</p>
    </div>
  </div>
</template>

<script setup>
import { Box } from '@lucide/vue'
// AuthLayout — official DaisyUI hero pattern for login/register, no sidebar
</script>

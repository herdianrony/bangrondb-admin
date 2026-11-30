<template>
  <div class="flex min-h-screen items-center justify-center bg-background relative overflow-hidden px-4 py-10">
    <!-- Ambient glows (decorative only) -->
    <div class="pointer-events-none absolute inset-0 z-0">
      <div class="absolute left-[10%] top-[10%] size-[600px] rounded-full bg-primary/10 blur-[120px]"></div>
      <div class="absolute bottom-[10%] right-[10%] size-[500px] rounded-full bg-accent/10 blur-[100px]"></div>
    </div>

    <div class="relative z-10 w-full max-w-sm">
      <slot />
    </div>
  </div>
</template>

<script setup>
// AuthLayout — shadcn/vue: neutral container, brand & footer live in the page
</script>

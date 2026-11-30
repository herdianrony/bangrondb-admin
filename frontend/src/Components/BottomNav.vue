<template>
  <nav class="bottom-nav">
    <a href="/" :class="['btn btn-ghost btn-sm flex-col', isActive('/') ? 'active' : '']">
      <LayoutDashboard /><span>Home</span>
    </a>
    <a href="/users" :class="['btn btn-ghost btn-sm flex-col', isActive('/users') ? 'active' : '']">
      <Users /><span>Users</span>
    </a>
    <a href="/roles" :class="['btn btn-ghost btn-sm flex-col', isActive('/roles') ? 'active' : '']">
      <Shield /><span>Roles</span>
    </a>
    <a href="/permissions" :class="['btn btn-ghost btn-sm flex-col', isActive('/permissions') ? 'active' : '']">
      <KeyRound /><span>Perm</span>
    </a>
    <a href="/auth/login" :class="['btn btn-ghost btn-sm flex-col', isActive('/auth/') ? 'active' : '']">
      <LogIn /><span>Login</span>
    </a>
  </nav>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { LayoutDashboard, Users, Shield, KeyRound, LogIn } from '@lucide/vue'

const page = usePage()
const currentPath = computed(() => page.url || window.location.pathname)

const isActive = (href) => {
  if (href === '/') return currentPath.value === '/'
  return currentPath.value.startsWith(href)
}
</script>

<template>
  <div>
    <!-- Brand -->
    <div class="mb-8 text-center">
      <div class="mx-auto mb-4 grid size-14 place-items-center rounded-2xl bg-primary shadow-lg shadow-primary/20">
        <Box class="size-7 text-primary-foreground" />
      </div>
      <h1 class="text-2xl font-bold tracking-tight">Welcome Back</h1>
      <p class="mt-1 text-sm text-muted-foreground">Sign in to Bangron Studio</p>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <form @submit.prevent="login">
        <div class="space-y-4">
          <div class="space-y-2">
            <label class="text-sm font-medium" for="username">Username or Email</label>
            <div class="relative">
              <User class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
              <Input id="username" v-model="form.username" class="pl-10" placeholder="admin" autofocus />
            </div>
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium" for="password">Password</label>
            <div class="relative">
              <Lock class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
              <Input id="password" v-model="form.password" :type="showPass ? 'text' : 'password'" class="pl-10 pr-10" placeholder="Enter your password" />
              <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground transition-colors hover:text-foreground" @click="showPass = !showPass">
                <Eye v-if="!showPass" class="size-4" />
                <EyeOff v-else class="size-4" />
              </button>
            </div>
          </div>
        </div>

        <div v-if="error" class="mt-4 flex items-start gap-2 rounded-lg border border-destructive/50 bg-destructive/10 p-3 text-sm text-destructive">
          <AlertCircle class="mt-0.5 size-4 shrink-0" />
          <span>{{ error }}</span>
        </div>

        <Button type="submit" class="mt-6 w-full" :disabled="loading">
          <Loader2 v-if="loading" class="size-4 animate-spin" />
          <span v-else>Sign In</span>
        </Button>
      </form>

      <div class="mt-5 text-center text-sm text-muted-foreground">
        Don't have an account?
        <a href="/auth/register" class="font-medium text-primary hover:underline">Register</a>
      </div>
    </div>

    <p class="mt-6 text-center text-xs text-muted-foreground">Bangron Studio v2.3 Clarity • RBAC user→role→resource→action</p>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import axios from 'axios'
import AuthLayout from '@/Layouts/AuthLayout.vue'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Box, User, Lock, Eye, EyeOff, AlertCircle, Loader2 } from '@lucide/vue'

defineOptions({ layout: AuthLayout })

const form = reactive({ username: '', password: '' })
const showPass = ref(false)
const loading = ref(false)
const error = ref('')

async function login() {
  error.value = ''
  if (!form.username || !form.password) { error.value = 'Username dan password wajib diisi'; return }
  loading.value = true
  try {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const r = await axios.post('/login', {
      username: form.username,
      password: form.password,
      _token: csrf
    }, { withCredentials: true })
    if (r.data.ok) {
      window.location.href = r.data.redirect || '/'
      return
    } else {
      error.value = r.data.message || 'Login gagal'
    }
  } catch (e) {
    try {
      const r2 = await axios.post('/auth/login', { username: form.username, password: form.password })
      if (r2.data.ok || r2.data.access_token) {
        localStorage.setItem('token', r2.data.token || r2.data.access_token)
        localStorage.setItem('user', JSON.stringify(r2.data.user || {}))
        axios.defaults.headers.common['Authorization'] = 'Bearer ' + (r2.data.token || r2.data.access_token)
        window.location.href = '/'
        return
      }
    } catch (e2) {}
    error.value = e.response?.data?.message || e.message || 'Koneksi gagal'
  } finally {
    loading.value = false
  }
}
</script>

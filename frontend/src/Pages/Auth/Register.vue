<template>
  <div>
    <div class="mb-8 text-center">
      <div class="mx-auto mb-4 grid size-14 place-items-center rounded-2xl bg-primary shadow-lg shadow-primary/20">
        <Box class="size-7 text-primary-foreground" />
      </div>
      <h1 class="text-2xl font-bold tracking-tight">Create Account</h1>
      <p class="mt-1 text-sm text-muted-foreground">Register a new Bangron Studio account</p>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <form @submit.prevent="register">
        <div class="space-y-4">
          <div class="space-y-2">
            <label class="text-sm font-medium" for="reg-username">Username</label>
            <div class="relative">
              <User class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
              <Input id="reg-username" v-model="form.username" class="pl-10" placeholder="admin" />
            </div>
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium" for="reg-email">Email Address</label>
            <div class="relative">
              <Mail class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
              <Input id="reg-email" v-model="form.email" type="email" class="pl-10" placeholder="admin@example.com" />
            </div>
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium" for="reg-password">Password</label>
            <div class="relative">
              <Lock class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
              <Input id="reg-password" v-model="form.password" :type="showPass ? 'text' : 'password'" class="pl-10 pr-10" placeholder="Min. 8 characters" />
              <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground" @click="showPass = !showPass">
                <Eye v-if="!showPass" class="size-4" />
                <EyeOff v-else class="size-4" />
              </button>
            </div>
          </div>
        </div>

        <div v-if="error" class="mt-4 flex items-start gap-2 rounded-lg border border-destructive/50 bg-destructive/10 p-3 text-sm text-destructive">
          <AlertCircle class="mt-0.5 size-4 shrink-0" /><span>{{ error }}</span>
        </div>
        <div v-if="success" class="mt-4 flex items-start gap-2 rounded-lg border border-success/50 bg-success/10 p-3 text-sm text-success">
          <CheckCircle class="mt-0.5 size-4 shrink-0" /><span>Account created! Redirecting to login...</span>
        </div>

        <div class="mt-6 flex gap-2">
          <Button as="a" href="/auth/login" variant="ghost" class="flex-1">
            <ArrowLeft class="size-4" /> Back
          </Button>
          <Button type="submit" class="flex-1" :disabled="loading">
            <Loader2 v-if="loading" class="size-4 animate-spin" /><span v-else>Register</span>
          </Button>
        </div>
      </form>

      <div class="mt-5 text-center text-sm text-muted-foreground">
        Already have an account?
        <a href="/auth/login" class="font-medium text-primary hover:underline">Sign In</a>
      </div>
    </div>

    <p class="mt-6 text-center text-xs text-muted-foreground">Bangron Studio v2.3 Clarity</p>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import axios from 'axios'
import AuthLayout from '@/Layouts/AuthLayout.vue'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Box, User, Mail, Lock, Eye, EyeOff, ArrowLeft, AlertCircle, CheckCircle, Loader2 } from '@lucide/vue'

defineOptions({ layout: AuthLayout })

const form = reactive({ username: '', email: '', password: '' })
const showPass = ref(false)
const loading = ref(false)
const error = ref('')
const success = ref(false)

async function register() {
  error.value = ''
  success.value = false
  if (!form.username || !form.password) { error.value = 'Username dan password wajib diisi'; return }
  if (form.password.length < 8) { error.value = 'Password minimal 8 karakter'; return }
  loading.value = true
  try {
    const r = await axios.post('/auth/register', { username: form.username, email: form.email, password: form.password })
    if (r.data.ok) {
      success.value = true
      setTimeout(() => { window.location.href = '/auth/login' }, 1500)
    } else {
      error.value = r.data.message || 'Registrasi gagal'
    }
  } catch (e) {
    error.value = e.response?.data?.message || e.message || 'Koneksi gagal'
  } finally {
    loading.value = false
  }
}
</script>

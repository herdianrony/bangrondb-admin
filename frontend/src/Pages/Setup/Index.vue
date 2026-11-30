<template>
  <div class="min-h-screen bg-background flex items-center justify-center px-4">
    <div class="w-full max-w-[520px]">
      <!-- Brand -->
      <div class="text-center mb-8">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-br from-primary to-secondary grid place-items-center shadow-xl shadow-primary/20 mb-4">
          <Box class="w-7 h-7 text-foreground" />
        </div>
        <h1 class="text-2xl font-extrabold text-foreground tracking-tight">Bangron Studio</h1>
        <p class="text-muted-foreground text-sm mt-1">Setup your backend platform</p>
      </div>

      <!-- Step 0: Create Admin Account -->
      <Card v-if="step === 0" class="border-border bg-card shadow-sm">
        <CardHeader>
          <CardTitle class="text-lg font-bold">Create Admin Account</CardTitle>
          <CardDescription>This will be your primary administrator account for managing the platform.</CardDescription>
        </CardHeader>
        <CardContent class="space-y-4">
          <div class="space-y-2">
            <Label class="text-xs font-semibold uppercase tracking-wide">Username</Label>
            <div class="relative">
              <User class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
              <Input
                v-model="form.username"
                placeholder="admin"
                class="pl-10"
                @keydown.enter="launch"
              />
            </div>
            <p class="text-xs text-muted-foreground">Used to sign in to Bangron Studio</p>
          </div>

          <div class="space-y-2">
            <Label class="text-xs font-semibold uppercase tracking-wide">Email Address</Label>
            <div class="relative">
              <Mail class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
              <Input
                v-model="form.email"
                type="email"
                placeholder="admin@example.com"
                class="pl-10"
              />
            </div>
          </div>

          <div class="space-y-2">
            <Label class="text-xs font-semibold uppercase tracking-wide">Password</Label>
            <div class="relative">
              <Lock class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
              <Input
                v-model="form.password"
                :type="showPass ? 'text' : 'password'"
                placeholder="Min. 8 characters"
                class="pl-10 pr-10"
                @keydown.enter="launch"
              />
              <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors" @click="showPass = !showPass">
                <Eye v-if="!showPass" class="w-4 h-4" />
                <EyeOff v-else class="w-4 h-4" />
              </button>
            </div>
            <p class="text-xs text-muted-foreground">Minimum 8 characters with mixed case recommended</p>
          </div>

          <Alert v-if="error" variant="destructive" class="mt-2">
            <AlertCircle class="mt-0.5 size-4 shrink-0" />
            <AlertDescription>{{ error }}</AlertDescription>
          </Alert>
        </CardContent>
        <CardFooter class="flex gap-2.5 pt-6">
          <Button :disabled="launching" @click="launch" class="w-full">
            <Loader2 v-if="launching" class="w-4 h-4 animate-spin" />
            <Rocket v-else class="w-4 h-4" />
            {{ launching ? 'Creating...' : 'Create & Launch' }}
          </Button>
        </CardFooter>
      </Card>

      <!-- Step 1: Done -->
      <Card v-else-if="step === 1" class="border-border bg-card shadow-sm text-center">
        <CardHeader class="pb-4">
          <div class="w-16 h-16 mx-auto rounded-2xl bg-success/[0.08] border border-success grid place-items-center mb-4">
            <CheckCircle class="w-8 h-8 text-success" />
          </div>
          <CardTitle class="text-xl font-bold">You're All Set!</CardTitle>
          <CardDescription class="max-w-[340px] mx-auto">Bangron Studio is configured and ready. Your admin account and database have been created.</CardDescription>
        </CardHeader>
        <CardContent class="pt-0">
          <div class="grid grid-cols-2 gap-2 max-w-72 mx-auto mb-6">
            <div v-for="f in features" :key="f.label" class="flex items-center gap-2.5 p-2.5 rounded-xl bg-primary/[0.04] border border-primary">
              <component :is="f.icon" class="w-4 h-4 text-primary flex-shrink-0" />
              <span class="text-sm text-foreground font-semibold">{{ f.label }}</span>
            </div>
          </div>
        </CardContent>
        <CardFooter class="pt-6">
          <a href="/" class="btn w-full justify-center">
            Go to Dashboard
            <ArrowRight class="w-4 h-4" />
          </a>
        </CardFooter>
      </Card>

      <!-- Footer -->
      <p class="text-center mt-6 text-xs text-muted-foreground">Bangron Studio v2.0.0 — Flight PHP + Inertia.js</p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import SetupLayout from '@/Layouts/SetupLayout.vue'
import {
  Box, User, Mail, Lock, Rocket, Loader2, CheckCircle,
  ArrowRight, AlertCircle, Shield, Eye, EyeOff, HardDrive
} from '@lucide/vue'
import { Card, CardHeader, CardTitle, CardDescription, CardContent, CardFooter } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'

defineOptions({ layout: SetupLayout })

const step = ref(0)
const showPass = ref(false)
const launching = ref(false)
const error = ref('')

const form = reactive({
  username: 'admin',
  email: '',
  password: '',
})

onMounted(async () => {
  try {
    const r = await axios.get('/setup/status')
    if (r.data.admin_exists) {
      step.value = 1
      return
    }
  } catch (_) {}
})

async function launch() {
  error.value = ''
  const u = form.username.trim()
  const p = form.password
  if (!u || u.length < 3) { error.value = 'Username must be at least 3 characters'; return }
  if (p.length < 8) { error.value = 'Password must be at least 8 characters'; return }

  launching.value = true
  try {
    const r = await axios.post('/setup/initialize', {
      username: u,
      email: form.email.trim() || 'admin@bangron.studio',
      password: p,
      app_db: 'app',
      seed: ['blog', 'tasks'],
    })
    if (r.data.ok) {
      step.value = 1
    } else {
      error.value = r.data.message || 'Setup failed'
    }
  } catch (e) {
    error.value = e.response?.data?.message || e.message || 'Connection error'
  } finally {
    launching.value = false
  }
}

const features = [
  { label: 'JWT Auth', icon: Shield },
  { label: 'RBAC',     icon: Shield },
  { label: 'AES-256',  icon: Lock },
  { label: 'SQLite',   icon: HardDrive },
]
</script>

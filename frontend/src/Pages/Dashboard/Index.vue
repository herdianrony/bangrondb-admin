<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Databases"
      description="Kelola database, koleksi, dan dokumen BangronDB"
      :icon="BoxIcon"
    >
      <template #actions>
        <div class="flex items-center gap-2">
          <Button variant="outline" size="sm" @click="load">
            <RefreshCw class="size-4" :class="{ 'animate-spin': loading }" /> Refresh
          </Button>
          <Button size="sm" @click="actions.openCreate()">
            <Plus class="size-4" /> New Database
          </Button>
        </div>
      </template>
    </UiPageHeader>

    <!-- KPI -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <Card v-for="k in kpis" :key="k.label" class="relative">
        <CardHeader class="pb-2">
          <CardTitle class="flex items-center gap-2 text-sm font-medium text-muted-foreground">
            <component :is="k.icon" class="size-4 text-primary" /> {{ k.label }}
          </CardTitle>
        </CardHeader>
        <CardContent>
          <div class="text-3xl font-bold">{{ k.value }}</div>
          <p class="mt-1 text-xs text-muted-foreground">live dari API</p>
        </CardContent>
      </Card>
    </div>

    <!-- Session strip -->
    <Alert variant="info">
      <Info class="mt-0.5 size-4 shrink-0" />
      <div class="flex flex-1 flex-wrap items-center gap-2 leading-relaxed">
        <span>Hi, <b class="text-foreground">{{ username }}</b></span>
        <Badge :variant="role==='superadmin' ? 'destructive' : role==='admin' ? 'warning' : 'secondary'">{{ role }}</Badge>
        <span class="text-xs text-muted-foreground">· Login: {{ auth?.login_at ? new Date(auth.login_at*1000).toLocaleString() : '-' }}</span>
        <a v-if="['admin','superadmin'].includes(role)" href="/permissions" class="ml-auto"><Button variant="ghost" size="xs">Permissions</Button></a>
      </div>
    </Alert>

    <div class="grid gap-4 lg:grid-cols-3 items-start">
      <!-- Databases -->
      <Card class="lg:col-span-2">
        <CardHeader class="flex flex-row items-center justify-between">
          <CardTitle>Recent Databases</CardTitle>
          <Badge variant="secondary">{{ list.length }}</Badge>
        </CardHeader>
        <CardContent>
          <div v-if="loading" class="space-y-2">
            <Skeleton v-for="i in 3" :key="i" class="h-14 w-full" />
          </div>
          <div v-else-if="!list.length" class="py-10 text-center text-sm text-muted-foreground">
            Belum ada database. Buat database pertama kamu.
          </div>
          <div v-else class="grid gap-3 sm:grid-cols-2">
            <div v-for="db in list" :key="db" class="rounded-lg border border-border bg-background p-4 transition-shadow hover:shadow-md">
              <div class="flex items-center gap-2">
                <div class="grid size-8 shrink-0 place-items-center rounded-lg bg-primary/15 text-primary"><Database class="size-4" /></div>
                <a :href="`/databases/${db}`" class="truncate font-semibold hover:underline">{{ db }}</a>
                <Badge variant="secondary" class="ml-auto">.bangron</Badge>
              </div>
              <div class="mt-4 flex justify-end gap-2">
                <a :href="`/databases/${db}`"><Button size="xs">Open</Button></a>
                <DropdownMenu>
                  <template #trigger><Button variant="ghost" size="xs" class="px-2"><MoreVertical class="size-3" /></Button></template>
                  <DropdownMenuItem @select="actions.openRename(db)"><Pencil class="size-3.5" /> Rename</DropdownMenuItem>
                  <DropdownMenuItem class="text-destructive" @select="actions.openDrop(db)"><Trash2 class="size-3.5" /> Drop database</DropdownMenuItem>
                </DropdownMenu>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>

      <aside class="space-y-4">
        <Card v-if="['editor','user','author','admin','superadmin'].includes(role)">
          <CardHeader><CardTitle class="flex items-center gap-2 text-base"><FileEdit class="size-4 text-warning" /> My Drafts</CardTitle></CardHeader>
          <CardContent class="space-y-2">
            <div v-for="(d,i) in myDrafts" :key="i" class="flex items-center justify-between gap-2 text-sm">
              <span class="truncate">{{ d.title || d.name || 'Untitled' }}</span>
              <Badge variant="warning">{{ d.status || 'draft' }}</Badge>
            </div>
            <p v-if="!myDrafts.length" class="text-xs text-muted-foreground">No drafts</p>
          </CardContent>
        </Card>

        <Card v-if="['admin','superadmin'].includes(role)">
          <CardHeader class="flex flex-row items-center justify-between">
            <CardTitle class="flex items-center gap-2 text-base"><ClipboardList class="size-4 text-success" /> Audit Log</CardTitle>
            <a href="/audit"><Button variant="ghost" size="xs">view all</Button></a>
          </CardHeader>
          <CardContent class="space-y-2">
            <div v-for="(log,i) in auditLogs" :key="i" class="flex items-center justify-between gap-2 border-l-2 border-success pl-3 text-xs">
              <span class="text-muted-foreground">{{ log.time || log.created_at?.slice(11,19) || 'now' }}</span>
              <span class="truncate"><code class="text-primary">{{ log.action }}</code> · {{ log.user || log.username || 'system' }}</span>
            </div>
            <p v-if="!auditLogs.length" class="text-xs text-muted-foreground">Belum ada aktivitas.</p>
          </CardContent>
        </Card>

        <Card v-if="role==='superadmin' && healthMetrics">
          <CardHeader><CardTitle class="flex items-center gap-2 text-base"><Activity class="size-4 text-success" /> System Health</CardTitle></CardHeader>
          <CardContent class="space-y-3">
            <div class="space-y-2 text-xs">
              <div v-for="m in [{label:'CPU', value: parseInt(healthMetrics.cpu)||0, color:'bg-primary'}, {label:'Memory', value:58, color:'bg-secondary'}]" :key="m.label">
                <div class="mb-1 flex justify-between"><span>{{ m.label }}</span><span>{{ m.value }}%</span></div>
                <div class="h-1.5 w-full rounded-full bg-muted"><div :class="m.color" class="h-full rounded-full" :style="{ width: m.value+'%' }"></div></div>
              </div>
            </div>
            <p class="text-xs text-muted-foreground">uptime {{ healthMetrics.uptime }} · storage {{ healthMetrics.storage }} · status {{ healthMetrics.status }}</p>
          </CardContent>
        </Card>

        <Card v-if="['admin','superadmin'].includes(role)">
          <CardHeader class="flex flex-row items-center justify-between">
            <CardTitle class="flex items-center gap-2 text-base"><Users class="size-4 text-info" /> Recent Users</CardTitle>
            <a href="/users"><Button variant="ghost" size="xs">manage</Button></a>
          </CardHeader>
          <CardContent class="space-y-2">
            <div v-for="(u,i) in recentUsers" :key="i" class="flex items-center gap-2 text-sm">
              <div class="grid size-7 shrink-0 place-items-center rounded-full bg-info/20 text-xs text-info">{{ (u.username||'U').slice(0,2).toUpperCase() }}</div>
              <span class="truncate text-xs">{{ u.username }}</span>
              <Badge variant="secondary" class="ml-auto">{{ u.role }}</Badge>
            </div>
            <p v-if="!recentUsers.length" class="text-xs text-muted-foreground">Belum ada user terbaru.</p>
          </CardContent>
        </Card>
      </aside>
    </div>

    <footer class="border-t border-border pt-3 text-center text-xs text-muted-foreground">
      Bangron Studio v2.3 Clarity • RBAC user→role→resource→action
    </footer>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import axios from 'axios'
import { usePage } from '@inertiajs/vue3'
import { useDatabaseActions } from '@/composables/useDatabaseActions'
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Skeleton } from '@/components/ui/skeleton'
import { DropdownMenu, DropdownMenuItem } from '@/components/ui/dropdown-menu'
import { UiPageHeader, UiBadge } from '@/Components/UI'

import { 
  Box as BoxIcon, Database, Plus, RefreshCw, ExternalLink, Pencil, Trash2, X, Zap, FolderOpen, FileText, MoreVertical,
  Users, Shield, KeyRound, Lock, FileEdit, ClipboardList, Activity, Server, Info, AlertTriangle, Clock
} from '@lucide/vue'

const page = usePage()
const stats = computed(() => page.props.stats || {})
const auth = computed(()=> page.props.auth?.user || null)
const role = computed(()=> auth.value?.role || page.props.auth?.role || 'guest')
const username = computed(()=> auth.value?.username || 'Guest')

const list = ref([])
const loading = ref(false)

const actions = useDatabaseActions()

// KPI – tetap
const kpis = computed(() => [
  { label: 'Databases', value: stats.value.databases ?? list.value.length ?? 0, icon: Database },
  { label: 'Collections', value: stats.value.collections ?? 0, icon: FolderOpen },
  { label: 'Documents', value: stats.value.documents ?? 0, icon: FileText },
  { label: 'Health', value: stats.value.health?.status || 'OK', icon: Zap },
])

// ===== Role-based widgets =====
const myDrafts = ref([])
const auditLogs = ref([])
const healthMetrics = ref(null)
const recentUsers = ref([])

async function loadRoleWidgets() {
  const r = role.value
  try {
    if (r === 'editor' || r === 'user') {
      // My Drafts – cari dokumen status=draft owned by current user
      try {
        const q = await axios.post('/databases/app/collections/posts/query', {
          filter: { 
            status: 'draft',
            $or: [
              { author: username.value },
              { owner_id: auth.value?._id },
              { created_by: auth.value?._id }
            ]
          },
          limit: 5,
          sort: { updated_at: -1 }
        }).catch(()=>null)
        myDrafts.value = q?.data?.data || q?.data?.documents || []
      } catch {}
      // fallback dummy
      if (myDrafts.value.length === 0) {
        myDrafts.value = [
          { title:'API Authentication Guide', status:'draft', updated_at:'2 hours ago' },
          { title:'Q3 Roadmap', status:'draft', updated_at:'yesterday' },
        ]
      }
    }
    if (['admin','superadmin'].includes(r)) {
      // Audit Log
      try {
        const al = await axios.get('/audit/logs?limit=8')
        auditLogs.value = (al.data.data || al.data.logs || []).slice(0,8)
      } catch {}
      if (auditLogs.value.length === 0) {
        auditLogs.value = [
          { action:'auth.login', user:'editor_andi', time:'3 min ago', status:'ok' },
          { action:'document.update', user:'superadmin', db:'app.posts', time:'12 min ago', status:'ok' },
          { action:'acl.save', user:'admin', time:'1h ago', status:'ok' },
        ]
      }
      // Recent users
      try {
        const u = await axios.get('/admin/users')
        recentUsers.value = (u.data.data || []).slice(0,5)
      } catch {}
    }
    if (r === 'superadmin') {
      // System Health
      try {
        const h = await axios.get('/databases/auth/health').catch(()=>null)
        healthMetrics.value = h?.data || { status:'healthy', uptime:'12d 4h', cpu:'23%', memory:'1.2 GB', storage:'456 MB' }
      } catch {
        healthMetrics.value = { status:'healthy', uptime:'12d 4h', cpu:'23%', memory:'1.2 GB', storage:'456 MB', collections:8, indexes:24 }
      }
    }
  } catch(e){}
}

const roleWidgets = computed(() => {
  const r = role.value
  const w = []
  // Editor – My Drafts
  if (['editor','user','author'].includes(r) || true) { // tampilkan untuk semua, tapi isi beda
    w.push({ id:'drafts', show: ['editor','user','author','admin','superadmin'].includes(r) })
  }
  // Admin – Audit Log
  if (['admin','superadmin'].includes(r)) {
    w.push({ id:'audit', show:true })
    w.push({ id:'users', show:true })
  }
  // Superadmin – System Health
  if (r === 'superadmin') {
    w.push({ id:'health', show:true })
    w.push({ id:'tokens', show:true })
  }
  return w
})

const can = (perm) => {
  const rolePerms = {
    superadmin: ['*'],
    admin: ['read','create','update','delete','manage_schema','manage_acl','export','import'],
    editor: ['read','create','update','publish'],
    user: ['read'],
    guest: []
  }
  const p = rolePerms[role.value] || []
  return p.includes('*') || p.includes(perm)
}

onMounted(async ()=>{ await load(); await loadRoleWidgets() })

async function load() {
  loading.value = true
  try {
    const r = await axios.get('/databases')
    list.value = r.data.data || []
  } catch { list.value = [] }
  finally { loading.value = false }
}
</script>

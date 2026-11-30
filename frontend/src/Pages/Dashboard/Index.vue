<template>
  <div class="space-y-6">
    <!-- Header -->
    <section class="hero bg-base-200 rounded-box border border-base-300 py-8">
      <div class="hero-content flex-col lg:flex-row lg:justify-between w-full max-w-none px-6 gap-4">
        <div class="flex items-center gap-4">
          <div class="grid size-12 place-items-center rounded-box bg-primary text-primary-content">
            <Box class="size-6" />
          </div>
          <div>
            <h1 class="text-2xl font-bold tracking-tight">Databases</h1>
            <p class="text-base-content/60 text-sm">Kelola database, koleksi, dan dokumen BangronDB</p>
          </div>
        </div>
        <div class="join">
          <button class="btn btn-ghost join-item" @click="load">
            <RefreshCw class="size-4" :class="{ 'animate-spin': loading }" /> Refresh
          </button>
          <button class="btn btn-primary join-item" @click="actions.openCreate()">
            <Plus class="size-4" /> New Database
          </button>
        </div>
      </div>
    </section>

    <!-- KPI -->
    <div class="stats stats-vertical lg:stats-horizontal shadow w-full bg-base-200 border border-base-300">
      <div class="stat" v-for="k in kpis" :key="k.label">
        <div class="stat-figure text-primary"><component :is="k.icon" class="size-5" /></div>
        <div class="stat-title">{{ k.label }}</div>
        <div class="stat-value text-3xl">{{ k.value }}</div>
        <div class="stat-desc">live dari API</div>
      </div>
    </div>

    <!-- Session strip -->
    <div role="alert" class="alert alert-info alert-soft text-sm">
      <Info class="size-4" />
      <span>
        Hi, <b>{{ username }}</b>
        <span class="badge badge-sm ml-2" :class="{
          'badge-error': role==='superadmin', 'badge-warning': role==='admin',
          'badge-info': role==='editor', 'badge-ghost': !['superadmin','admin','editor'].includes(role)
        }">{{ role }}</span>
        <span class="text-base-content/60 ml-2">· Login: {{ auth?.login_at ? new Date(auth.login_at*1000).toLocaleString() : '-' }}</span>
      </span>
      <a v-if="['admin','superadmin'].includes(role)" href="/permissions" class="btn btn-ghost btn-sm ml-auto">Permissions</a>
    </div>

    <div class="grid lg:grid-cols-3 gap-4 items-start">
      <!-- Databases -->
      <section class="card card-bordered bg-base-200 lg:col-span-2">
        <div class="card-body">
          <div class="flex items-center justify-between">
            <h2 class="card-title text-base">Recent Databases</h2>
            <span class="badge badge-ghost">{{ list.length }}</span>
          </div>

          <div v-if="loading" class="space-y-2">
            <div v-for="i in 3" :key="i" class="skeleton h-14 w-full"></div>
          </div>
          <div v-else-if="!list.length" class="text-center py-10 text-base-content/60">
            Belum ada database. Buat database pertama kamu.
          </div>
          <div v-else class="grid sm:grid-cols-2 gap-3">
            <div v-for="db in list" :key="db" class="card card-bordered bg-base-100 shadow-sm hover:shadow-lg transition-shadow">
              <div class="card-body gap-3">
                <div class="flex items-center gap-2">
                  <div class="grid size-8 place-items-center rounded-field bg-primary/15 text-primary"><Database class="size-4" /></div>
                  <a :href="`/databases/${db}`" class="font-semibold hover:underline truncate">{{ db }}</a>
                  <span class="badge badge-ghost badge-sm ml-auto">.bangron</span>
                </div>
                <div class="card-actions justify-end items-center">
                  <a :href="`/databases/${db}`" class="btn btn-primary btn-xs">Open</a>
                  <div class="dropdown dropdown-end">
                    <div tabindex="0" role="button" class="btn btn-ghost btn-xs btn-square" aria-label="Aksi database">
                      <MoreVertical :size="12" />
                    </div>
                    <ul tabindex="0" class="dropdown-content menu bg-base-100 border border-base-300/50 rounded-box z-30 w-44 p-2 shadow-lg">
                      <li><button @click="actions.openRename(db)"><Pencil :size="12" /> Rename</button></li>
                      <li><button class="text-error" @click="actions.openDrop(db)"><Trash2 :size="12" /> Drop database</button></li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Activity / Drafts / Health / Users -->
      <aside class="space-y-4">
        <section v-if="['editor','user','author','admin','superadmin'].includes(role)" class="card card-bordered bg-base-200">
          <div class="card-body">
            <h2 class="card-title text-base"><FileEdit class="size-4 text-warning" /> My Drafts</h2>
            <ul class="menu w-full">
              <li v-for="(d,i) in myDrafts" :key="i">
                <div class="flex justify-between items-center">
                  <span class="truncate">{{ d.title || d.name || 'Untitled' }}</span>
                  <span class="badge badge-warning badge-xs">{{ d.status || 'draft' }}</span>
                </div>
              </li>
              <li v-if="!myDrafts.length"><span class="text-base-content/50 text-xs">No drafts</span></li>
            </ul>
          </div>
        </section>

        <section v-if="['admin','superadmin'].includes(role)" class="card card-bordered bg-base-200">
          <div class="card-body">
            <div class="flex items-center justify-between">
              <h2 class="card-title text-base"><ClipboardList class="size-4 text-success" /> Audit Log</h2>
              <a href="/audit" class="btn btn-ghost btn-xs">view all</a>
            </div>
            <ul class="timeline timeline-vertical timeline-compact">
              <li v-for="(log,i) in auditLogs" :key="i">
                <div class="timeline-start text-xs text-base-content/50">{{ log.time || log.created_at?.slice(11,19) || 'now' }}</div>
                <div class="timeline-middle"><span class="size-2 rounded-full bg-success"></span></div>
                <div class="timeline-end timeline-box text-xs">
                  <code class="text-primary">{{ log.action }}</code> · {{ log.user || log.username || 'system' }}
                </div>
                <hr v-if="i < auditLogs.length-1" />
              </li>
              <li v-if="!auditLogs.length"><span class="text-base-content/50 text-xs">Belum ada aktivitas.</span></li>
            </ul>
          </div>
        </section>

        <!-- System Health (superadmin) – radial-progress + progress -->
        <section v-if="role==='superadmin' && healthMetrics" class="card card-bordered bg-base-200">
          <div class="card-body">
            <h2 class="card-title text-base"><Activity class="size-4 text-success" /> System Health</h2>
            <div class="flex items-center gap-4">
              <div class="radial-progress text-success" :style="{ '--value': 82, '--size': '4.5rem', '--thickness': '0.35rem' }" role="progressbar" aria-label="Health score">
                <span class="text-xs">82%</span>
              </div>
              <ul class="w-full space-y-2 text-xs text-base-content/70">
                <li>
                  <div class="flex justify-between"><span>CPU</span><span>{{ healthMetrics.cpu }}</span></div>
                  <progress class="progress progress-primary w-full h-1.5" :value="parseInt(healthMetrics.cpu) || 0" max="100"></progress>
                </li>
                <li>
                  <div class="flex justify-between"><span>Memory</span><span>{{ healthMetrics.memory }}</span></div>
                  <progress class="progress progress-secondary w-full h-1.5" value="58" max="100"></progress>
                </li>
              </ul>
            </div>
            <div class="text-xs text-base-content/55">uptime {{ healthMetrics.uptime }} · storage {{ healthMetrics.storage }} · status {{ healthMetrics.status }}</div>
          </div>
        </section>

        <!-- Recent Users (admin+) – avatar + badge -->
        <section v-if="['admin','superadmin'].includes(role)" class="card card-bordered bg-base-200">
          <div class="card-body">
            <div class="flex items-center justify-between">
              <h2 class="card-title text-base"><Users class="size-4 text-info" /> Recent Users</h2>
              <a href="/users" class="btn btn-ghost btn-xs">manage</a>
            </div>
            <ul class="menu w-full">
              <li v-for="(u,i) in recentUsers" :key="i">
                <div class="flex items-center gap-2">
                  <div class="avatar placeholder">
                    <div class="w-7 h-7 rounded-full bg-info/20 text-info text-xs">{{ (u.username||'U').slice(0,2).toUpperCase() }}</div>
                  </div>
                  <span class="truncate text-xs">{{ u.username }}</span>
                  <span class="badge badge-ghost badge-xs ml-auto">{{ u.role }}</span>
                </div>
              </li>
              <li v-if="!recentUsers.length"><span class="text-base-content/50 text-xs">Belum ada user terbaru.</span></li>
            </ul>
          </div>
        </section>
      </aside>
    </div>

    <footer class="footer footer-center text-xs text-base-content/50 border-t border-base-300 pt-3">
      <aside>Bangron Studio v2.3 Clarity • RBAC user→role→resource→action</aside>
    </footer>
  </div>
</template>


<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import axios from 'axios'
import { usePage } from '@inertiajs/vue3'
import { useDatabaseActions } from '@/composables/useDatabaseActions'
import { 
  Box, Database, Plus, RefreshCw, ExternalLink, Pencil, Trash2, X, Zap, FolderOpen, FileText, MoreVertical,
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

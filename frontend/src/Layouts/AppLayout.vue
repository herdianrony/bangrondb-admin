<template>
  <div class="min-h-screen bg-background text-foreground antialiased">
    <!-- Mobile overlay -->
    <div v-if="drawerOpen" class="fixed inset-0 z-30 bg-black/60 lg:hidden" @click="drawerOpen = false"></div>

    <!-- Sidebar -->
    <aside
      :class="[
        'fixed left-0 top-0 z-40 flex h-screen flex-col border-r border-border bg-card transition-all duration-200',
        drawerOpen ? 'w-64 translate-x-0' : '-translate-x-full lg:translate-x-0 lg:w-16',
      ]"
    >
      <div class="flex h-14 shrink-0 items-center gap-3 border-b border-border px-4">
        <div class="grid size-8 shrink-0 place-items-center rounded-lg bg-primary text-primary-foreground">
          <Box :size="16" />
        </div>
        <div v-if="!collapsed" class="min-w-0">
          <div class="truncate text-sm font-semibold">Bangron Studio</div>
          <div class="text-xs text-muted-foreground">v2.3 • RBAC</div>
        </div>
      </div>

      <nav class="flex-1 space-y-1 overflow-y-auto px-2 py-3">
        <div v-if="!collapsed" class="px-2 pb-1 text-xs font-semibold uppercase tracking-wide text-muted-foreground">General</div>
        <a href="/" :class="navCls('/')" class="flex items-center gap-2 rounded-md px-2 py-2 text-sm transition-colors">
          <LayoutDashboard :size="16" class="shrink-0" />
          <span v-if="!collapsed" class="truncate">Dashboard</span>
        </a>

        <div v-if="!collapsed" class="flex items-center justify-between px-2 pt-4 pb-1 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
          <span>Content</span>
          <button v-if="can('create')" class="rounded-md p-1 hover:bg-accent" @click="openCreateDb"><Plus :size="12" /></button>
        </div>
        <div v-for="db in databases" :key="db.name">
          <a :href="`/databases/${db.name}`" :class="navCls(`/databases/${db.name}`)"
             class="flex items-center justify-between rounded-md px-2 py-2 text-sm transition-colors"
             @click.prevent="toggleDb(db.name)">
            <span class="flex items-center gap-2 truncate"><Database :size="14" class="shrink-0" /><span v-if="!collapsed" class="truncate">{{ db.name }}</span></span>
            <ChevronRight v-if="!collapsed" :size="12" :class="['transition', expandedDbs.has(db.name)?'rotate-90':'']" />
          </a>
          <div v-if="expandedDbs.has(db.name) && !collapsed" class="ml-4 border-l border-border pl-2">
            <a v-for="c in db.collections" :key="c" :href="`/databases/${db.name}/collections/${c}`"
               :class="isColActive(db.name,c)?'bg-primary/10 text-primary':'text-muted-foreground hover:bg-accent'"
               class="flex items-center gap-2 rounded-md px-2 py-1.5 text-xs">
              <FileText :size="13" /> <span class="truncate">{{ c }}</span>
            </a>
            <div v-if="!db.collections?.length" class="px-2 py-1 text-xs text-muted-foreground">empty</div>
          </div>
        </div>

        <template v-if="showAccess">
          <div v-if="!collapsed" class="px-2 pt-4 pb-1 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Access Control</div>
          <a v-for="n in accessNav" :key="n.href" :href="n.href" :class="navCls(n.href)"
             class="flex items-center gap-2 rounded-md px-2 py-2 text-sm transition-colors">
            <component :is="n.icon" :size="15" class="shrink-0" />
            <span v-if="!collapsed" class="truncate">{{ n.label }}</span>
          </a>
        </template>

        <template v-if="editorNav.length">
          <div v-if="!collapsed" class="px-2 pt-4 pb-1 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Workflow</div>
          <a v-for="n in editorNav" :key="n.href" :href="n.href" :class="navCls(n.href)"
             class="flex items-center gap-2 rounded-md px-2 py-2 text-sm transition-colors">
            <component :is="n.icon" :size="15" class="shrink-0" />
            <span v-if="!collapsed" class="truncate">{{ n.label }}</span>
          </a>
        </template>

        <template v-if="addonNav.length">
          <div v-if="!collapsed" class="px-2 pt-4 pb-1 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Addons</div>
          <a v-for="n in addonNav" :key="n.href" :href="n.href" :class="navCls(n.href)"
             class="flex items-center gap-2 rounded-md px-2 py-2 text-sm transition-colors">
            <component :is="addonIcon(n.icon)" :size="15" class="shrink-0" />
            <span v-if="!collapsed" class="truncate">{{ n.label }}</span>
          </a>
        </template>

        <template v-if="adminNav.length">
          <div v-if="!collapsed" class="px-2 pt-4 pb-1 text-xs font-semibold uppercase tracking-wide text-muted-foreground">System</div>
          <a v-for="n in adminNav" :key="n.href" :href="n.href" :class="navCls(n.href)"
             class="flex items-center gap-2 rounded-md px-2 py-2 text-sm transition-colors">
            <component :is="n.icon" :size="15" class="shrink-0" />
            <span v-if="!collapsed" class="truncate">{{ n.label }}</span>
          </a>
        </template>
      </nav>

      <div class="shrink-0 border-t border-border p-3">
        <div v-if="authUser && !collapsed" class="flex items-center gap-2">
          <div class="grid size-8 shrink-0 place-items-center rounded-full bg-primary text-xs font-bold text-primary-foreground">
            {{ (authUser.username||'U').slice(0,2).toUpperCase() }}
          </div>
          <div class="min-w-0 flex-1">
            <div class="truncate text-xs">{{ authUser.username }}</div>
            <div class="text-xs text-muted-foreground">{{ userRole }} • session</div>
          </div>
          <button class="rounded-md p-1 text-muted-foreground hover:bg-accent hover:text-destructive" @click="doLogout"><LogOut :size="14" /></button>
        </div>
        <a v-else-if="!authUser && !collapsed" href="/auth/login" class="flex w-full items-center justify-center rounded-md bg-primary px-3 py-2 text-xs font-medium text-primary-foreground">Sign in</a>
      </div>
    </aside>

    <!-- Main column -->
    <div :class="drawerOpen ? 'lg:pl-64' : 'lg:pl-16'" class="flex min-h-screen flex-col">
      <header class="sticky top-0 z-20 flex h-14 items-center gap-2 border-b border-border bg-background/95 px-4 backdrop-blur">
        <button class="rounded-md p-2 hover:bg-accent lg:hidden" @click="drawerOpen = true" aria-label="Buka sidebar"><Menu :size="18" /></button>
        <button class="hidden rounded-md p-2 hover:bg-accent lg:inline-flex" @click="drawerOpen = !drawerOpen" aria-label="Lipat sidebar"><PanelLeft :size="18" /></button>

        <div class="min-w-0 flex-1">
          <div class="hidden items-center gap-1.5 text-sm sm:flex">
            <a href="/" class="text-muted-foreground hover:text-foreground">Home</a>
            <span class="text-muted-foreground">/</span>
            <span class="truncate">{{ breadcrumb }}</span>
          </div>
          <div class="truncate text-sm font-semibold sm:hidden">Bangron Studio</div>
        </div>

        <button class="hidden items-center gap-2 rounded-md border border-border px-3 py-1.5 text-xs text-muted-foreground hover:bg-accent md:flex" @click="openCommand=true">
          <Search :size="14" /><span class="hidden xl:inline">Search collections, docs…</span>
          <kbd class="ml-2 rounded border border-border px-1 text-[10px]">⌘K</kbd>
        </button>

        <div v-if="authUser" class="relative">
          <button class="flex items-center gap-1 rounded-md px-2 py-1.5 hover:bg-accent" @click="userMenu = !userMenu">
            <span class="grid size-7 place-items-center rounded-full bg-secondary text-xs">{{ (authUser.username||'U').slice(0,1).toUpperCase() }}</span>
            <span class="hidden text-xs xl:inline">{{ authUser.username }}</span>
            <ChevronDown :size="12" />
          </button>
          <div v-if="userMenu" class="absolute right-0 top-full z-50 mt-2 w-56 rounded-lg border border-border bg-popover p-1 shadow-lg">
            <div class="border-b border-border px-2 py-2 text-xs text-muted-foreground">{{ authUser.name || authUser.username }} · {{ userRole }}</div>
            <a href="/tokens" class="block rounded-md px-2 py-2 text-sm hover:bg-accent" @click="userMenu=false">API Keys &amp; Tokens</a>
            <a v-if="['admin','superadmin'].includes(userRole)" href="/users" class="block rounded-md px-2 py-2 text-sm hover:bg-accent" @click="userMenu=false">User Management</a>
            <button class="block w-full rounded-md px-2 py-2 text-left text-sm text-destructive hover:bg-accent" @click="doLogout">Sign out</button>
          </div>
        </div>
        <a v-else href="/auth/login" class="rounded-md bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground">Sign in</a>
      </header>

      <main class="flex-1 w-full max-w-7xl mx-auto p-4 lg:p-8">
        <slot />
      </main>

      <footer class="border-t border-border py-3 text-center text-xs text-muted-foreground">
        Bangron Studio v2.3 Clarity • RBAC user→role→resource→action
      </footer>
    </div>

    <!-- Command palette -->
    <div v-if="openCommand" class="fixed inset-0 z-50 flex items-start justify-center bg-black/70 pt-24 backdrop-blur-sm" @click.self="openCommand=false">
      <div class="w-full max-w-lg overflow-hidden rounded-xl border border-border bg-card shadow-lg">
        <div class="flex items-center border-b border-border px-4">
          <Search :size="16" class="mr-2 text-muted-foreground" />
          <input ref="cmdInput" v-model="cmdQ" placeholder="Go to users, roles, database, collection…"
                 class="flex-1 bg-transparent py-3 text-sm outline-none placeholder:text-muted-foreground" />
          <kbd class="rounded border border-border px-1 text-[10px]">ESC</kbd>
        </div>
        <div class="max-h-80 overflow-auto py-1 text-sm">
          <button v-for="r in cmdResults" :key="r.href" class="flex w-full items-center gap-3 px-4 py-2.5 text-left hover:bg-accent" @click="go(r.href)">
            <component :is="r.icon" :size="15" class="text-muted-foreground" />
            <div>
              <div>{{ r.label }}</div>
              <div class="text-xs text-muted-foreground">{{ r.desc }}</div>
            </div>
            <span class="ml-auto text-xs text-muted-foreground">{{ r.shortcut }}</span>
          </button>
        </div>
        <div class="border-t border-border px-4 py-2 text-xs text-muted-foreground">
          Navigate by role • {{ userRole }} • {{ filteredNavCount }} items accessible
        </div>
      </div>
    </div>

    <ToastContainer />
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted, nextTick, watch } from 'vue'
import axios from 'axios'
import {
  LayoutDashboard, Database, FileText, FolderOpen,
  Users, Shield, KeyRound, Lock, ShieldCheck,
  FileEdit, ClipboardList, Activity, Settings, LayoutTemplate, Image as ImageIcon, Settings2, Wrench, Palette, Blocks, Inbox, ShoppingCart,
  Box, Menu, X, Plus, ChevronRight, ChevronDown, Search, LogOut, LogIn, PanelLeft, Sun, Moon,
} from '@lucide/vue'
import ToastContainer from '@/Components/ToastContainer.vue'

const drawerOpen = ref(false)
const userMenu = ref(false)
const collapsed = computed(() => window.innerWidth >= 1024 && !drawerOpen.value)
const syncDrawer = () => { drawerOpen.value = window.innerWidth >= 1024 }
const openCommand = ref(false)
const cmdQ = ref('')
const cmdInput = ref(null)

const authUser = ref(null)
const userRole = computed(()=> authUser.value?.role || authUser.value?.roles?.[0] || 'guest')

const databases = reactive([])
const expandedDbs = reactive(new Set())

// RBAC nav – single source of truth
const allNav = [
  // Access Control – admin+
  { label:'Users', href:'/users', icon:Users, roles:['admin','superadmin'], perm:'manage_users' },
  { label:'Roles', href:'/roles', icon:Shield, roles:['admin','superadmin'], perm:'manage_acl' },
  { label:'Permissions', href:'/permissions', icon:KeyRound, roles:['superadmin','admin'], perm:'manage_acl', badge:'NEW' },
  { label:'Tokens', href:'/tokens', icon:Lock, roles:['editor','admin','superadmin','user'], perm:'read' },
  { label:'ACL', href:'/acl', icon:ShieldCheck, roles:['admin','superadmin'], perm:'manage_acl' },
  // Editor
  { label:'Engine Types', href:'/engine/studio', icon:Blocks, roles:['admin','superadmin'], group:'admin', badge:'NEW' },
  { label:'Content', href:'/cms/pages', icon:LayoutTemplate, roles:['editor','admin','superadmin'], group:'editor', badge:'NEW' },
  { label:'Media Library', href:'/cms/media', icon:ImageIcon, roles:['editor','admin','superadmin'], group:'editor' },
  { label:'Singletons', href:'/cms/singletons', icon:Settings2, roles:['editor','admin','superadmin'], group:'editor' },
  { label:'Content Tools', href:'/cms/tools', icon:Wrench, roles:['admin','superadmin'], group:'admin' },
  { label:'Themes', href:'/cms/themes', icon:Palette, roles:['admin','superadmin'], group:'admin' },
  { label:'My Drafts', href:'/drafts', icon:FileEdit, roles:['editor','admin','superadmin'], group:'editor' },
  // Admin
  { label:'Audit Log', href:'/audit', icon:ClipboardList, roles:['admin','superadmin'], group:'admin' },
  { label:'Health', href:'/health', icon:Activity, roles:['superadmin'], group:'admin', ping:true },
  { label:'Config', href:'/config', icon:Settings, roles:['admin','superadmin'], group:'admin' },
]

const canSee = (item) => {
  if(!item.roles) return true
  return item.roles.includes(userRole.value) || userRole.value==='superadmin'
}
const accessNav = computed(()=> allNav.filter(n=> ['Users','Roles','Permissions','Tokens','ACL'].includes(n.label) && canSee(n)))
const editorNav = computed(()=> allNav.filter(n=> n.group==='editor' && canSee(n)))
const adminNav  = computed(()=> allNav.filter(n=> n.group==='admin' && canSee(n)))
const addonNav  = ref([])
const addonIcon = (name) => ({ Inbox, FileText, Users, ShoppingCart, Activity, Settings, LayoutTemplate, Box })[name] || Box
async function loadAddons(){
  try{
    const r = await axios.get('/addons')
    addonNav.value = r.data.navigation || []
  }catch{ addonNav.value = [] }
}
const filteredNavCount = computed(()=> accessNav.value.length + editorNav.value.length + adminNav.value.length + addonNav.value.length)

// load auth
onMounted(async ()=>{
  try{
    const r = await axios.get('/auth/me', {withCredentials:true})
    authUser.value = r.data.user || r.data
  }catch{
    try{
      const token = localStorage.getItem('token')
      if(token){
        axios.defaults.headers.common['Authorization']='Bearer '+token
        const r2 = await axios.get('/auth/me')
        authUser.value = r2.data.user
      }
    }catch{}
  }
  loadDatabases()
  loadAddons()
  syncDrawer()
  window.addEventListener('resize', syncDrawer)
  // ⌘K
  const onKey = (e)=>{ if((e.metaKey||e.ctrlKey) && e.key.toLowerCase()==='k'){ e.preventDefault(); openCommand.value=true; nextTick(()=>cmdInput.value?.focus()) } if(e.key==='Escape') openCommand.value=false }
  window.addEventListener('keydown', onKey)
  onUnmounted(()=> { window.removeEventListener('keydown', onKey); window.removeEventListener('resize', syncDrawer) })
})

async function loadDatabases(){
  try {
    const r = await axios.get('/databases', {withCredentials:true})
    const names = r.data.data || []
    databases.splice(0)
    names.forEach(n=> databases.push(reactive({name:n, collections:[], loading:false})))
  } catch {}
}

async function toggleDb(name){
  if(expandedDbs.has(name)){ expandedDbs.delete(name); return }
  expandedDbs.add(name)
  const db = databases.find(d=>d.name===name)
  if(!db || db.loading) return
  db.loading=true
  try{
    const r = await axios.get(`/databases/${name}/collections`, {withCredentials:true})
    db.collections = r.data.data || []
  }catch{ db.collections=[] }
  finally{ db.loading=false }
}

async function doLogout(){
  try{ await axios.post('/logout', {}, {withCredentials:true}) }catch{}
  try{ await axios.post('/auth/logout') }catch{}
  localStorage.removeItem('token')
  window.location.href='/auth/login'
}

function openCreateDb(){
  const name = prompt('Database name (a-z0-9_):')
  if(!name || !/^[a-z0-9_]+$/.test(name)) return
  axios.post('/databases', {name}, {withCredentials:true}).then(loadDatabases).catch(e=>alert(e.response?.data?.message||e.message))
}

const isActive = (href)=> href==='/' ? window.location.pathname==='/' : window.location.pathname.startsWith(href)
const isColActive = (db,col)=> window.location.pathname===`/databases/${db}/collections/${col}`
const navCls = (href)=> isActive(href) ? 'bg-primary/10 text-primary' : 'text-muted-foreground hover:bg-accent hover:text-foreground'
const can = (action)=>{
  const role = userRole.value
  if (role === 'superadmin' || role === 'admin') return true
  if (action === 'create' && ['editor','user'].includes(role)) return true
  return false
}
const showAccess = computed(()=> accessNav.value.length > 0)

// command palette results – RBAC filtered
const cmdResults = computed(()=>{
  const q = cmdQ.value.toLowerCase()
  const base = [
    {label:'Dashboard', href:'/', icon:LayoutDashboard, desc:'Overview & KPI', shortcut:'⌘1', roles:['guest','user','editor','admin','superadmin']},
    ...addonNav.value.map(n=>({label:n.label, href:n.href, icon:addonIcon(n.icon), desc:'Addon · '+n.addon, shortcut:'', roles:['editor','admin','superadmin']})),
    {label:'Engine Types', href:'/engine/studio', icon:Blocks, desc:'Define any content type + auto CRUD', shortcut:'', roles:['admin','superadmin']},
    {label:'Content / Pages', href:'/cms/pages', icon:LayoutTemplate, desc:'Visual page builder', shortcut:'', roles:['editor','admin','superadmin']},
    {label:'Media Library', href:'/cms/media', icon:ImageIcon, desc:'Assets & thumbnails', shortcut:'', roles:['editor','admin','superadmin']},
    {label:'Singletons', href:'/cms/singletons', icon:Settings2, desc:'Global config documents', shortcut:'', roles:['editor','admin','superadmin']},
    {label:'Content Tools', href:'/cms/tools', icon:Wrench, desc:'Webhooks, import/export, trash', shortcut:'', roles:['admin','superadmin']},
    {label:'Themes', href:'/cms/themes', icon:Palette, desc:'Templates & theme options', shortcut:'', roles:['admin','superadmin']},
    {label:'Users', href:'/users', icon:Users, desc:'Manage auth.users', shortcut:'', roles:['admin','superadmin']},
    {label:'Roles', href:'/roles', icon:Shield, desc:'auth.roles', shortcut:'', roles:['admin','superadmin']},
    {label:'Permissions', href:'/permissions', icon:KeyRound, desc:'auth.permissions – dynamic', shortcut:'', roles:['admin','superadmin']},
    {label:'Tokens & API Keys', href:'/tokens', icon:Lock, desc:'Refresh tokens + API keys', shortcut:'', roles:['editor','admin','superadmin','user']},
    {label:'ACL Matrix', href:'/acl', icon:ShieldCheck, desc:'Test access', shortcut:'', roles:['admin','superadmin']},
    ...databases.flatMap(d=> [
      {label:`DB: ${d.name}`, href:`/databases/${d.name}`, icon:Database, desc:'Open database', roles:['user','editor','admin','superadmin']},
      ...(d.collections||[]).map(c=>({label:`${d.name}.${c}`, href:`/databases/${d.name}/collections/${c}`, icon:FileText, desc:'Collection', roles:['user','editor','admin','superadmin']}))
    ])
  ]
  return base.filter(r => 
    r.roles.includes(userRole.value) &&
    (!q || r.label.toLowerCase().includes(q) || r.desc.toLowerCase().includes(q))
  ).slice(0,12)
})
function go(href){ openCommand.value=false; window.location.href=href }

const breadcrumb = computed(()=>{
  const p = window.location.pathname
  if(p==='/') return 'Dashboard'
  if(p.startsWith('/users')) return 'Access / Users'
  if(p.startsWith('/roles')) return 'Access / Roles'
  if(p.startsWith('/permissions')) return 'Access / Permissions'
  if(p.startsWith('/tokens')) return 'Access / Tokens'
  if(p.startsWith('/acl')) return 'Access / ACL'
  const m = p.match(/^\/databases\/([^/]+)(?:\/collections\/([^/]+))?/)
  if(m) return m[2] ? `${m[1]} / ${m[2]}` : m[1]
  return p.replace(/^\//,'') || 'Dashboard'
})
</script>

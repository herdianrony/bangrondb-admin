<template>
  <div class="drawer lg:drawer-open min-h-screen bg-base-100 text-base-content antialiased" :class="drawerOpen ? 'is-drawer-open' : 'is-drawer-close'">
    <input id="studio-drawer" v-model="drawerOpen" type="checkbox" class="drawer-toggle" />

    <!-- ── Drawer content: navbar + page ─────────────────────── -->
    <div class="drawer-content flex flex-col min-h-screen">
      <nav class="navbar sticky top-0 z-30 h-14 gap-2 bg-base-200/95 backdrop-blur border-b border-base-300/40 px-4">
        <label for="studio-drawer" class="btn btn-square btn-ghost drawer-button lg:hidden" aria-label="Buka sidebar">
          <Menu :size="18" />
        </label>
        <label for="studio-drawer" class="btn btn-square btn-ghost hidden lg:inline-flex" aria-label="Lipat sidebar">
          <PanelLeft :size="18" />
        </label>

        <div class="flex-1 min-w-0">
          <div class="hidden sm:block">
            <div class="breadcrumbs text-sm">
              <ul>
                <li><a href="/" class="text-base-content/60 hover:text-base-content">Home</a></li>
                <li class="text-base-content truncate">{{ breadcrumb }}</li>
              </ul>
            </div>
          </div>
          <div class="sm:hidden font-semibold text-sm truncate">Bangron Studio</div>
        </div>

        <button class="btn btn-ghost btn-sm hidden md:inline-flex" @click="openCommand=true">
          <Search :size="14" />
          <span class="hidden xl:inline">Search collections, docs…</span>
          <kbd class="kbd kbd-sm">⌘K</kbd>
        </button>

        <!-- Theme swapper (official theme-controller pattern) -->
        <label class="swap swap-rotate btn btn-square btn-ghost btn-sm" aria-label="Ganti tema">
          <input type="checkbox" class="theme-controller" value="light" />
          <Sun :size="16" class="swap-off" />
          <Moon :size="16" class="swap-on" />
        </label>

        <div v-if="authUser" class="indicator hidden lg:inline-flex" tabindex="0">
          <span class="indicator-item indicator-bottom badge badge-success badge-xs font-normal">{{ userRole }}</span>
          <span class="avatar placeholder">
            <span class="bg-primary text-primary-content rounded-full w-7 h-7 text-xs">{{ (authUser.username||'U').slice(0,1).toUpperCase() }}</span>
          </span>
        </div>

        <div class="dropdown dropdown-end" v-if="authUser">
          <div tabindex="0" role="button" class="btn btn-ghost btn-sm gap-1">
            <span class="avatar placeholder">
              <span class="bg-secondary text-secondary-content rounded-full w-7 h-7 text-xs">{{ (authUser.username||'U').slice(0,1).toUpperCase() }}</span>
            </span>
            <span class="hidden xl:inline text-xs">{{ authUser.username }}</span>
            <ChevronDown :size="12" />
          </div>
          <ul tabindex="0" class="dropdown-content menu bg-base-200 border border-base-300/40 rounded-box z-50 w-60 p-2 shadow-xl">
            <li class="menu-title"><span>{{ authUser.name || authUser.username }} · {{ userRole }}</span></li>
            <li><a href="/tokens"><Lock :size="14" /> API Keys &amp; Tokens</a></li>
            <li v-if="['admin','superadmin'].includes(userRole)"><a href="/users"><Users :size="14" /> User Management</a></li>
            <li><button class="text-error" @click="doLogout"><LogOut :size="14" /> Sign out</button></li>
          </ul>
        </div>
        <a v-else href="/auth/login" class="btn btn-primary btn-sm">Sign in</a>
      </nav>

      <main class="flex-1 w-full max-w-7xl mx-auto p-4 lg:p-8">
        <slot />
      </main>

      <footer class="footer footer-center border-t border-base-300/40 py-3 text-xs text-base-content/50">
        <aside>Bangron Studio v2.3 Clarity • RBAC user→role→resource→action</aside>
      </footer>
    </div>

    <!-- ── Drawer sidebar ────────────────────────────────────── -->
    <div class="drawer-side z-40">
      <label for="studio-drawer" class="drawer-overlay" aria-label="Tutup sidebar"></label>
      <aside class="flex min-h-full w-64 flex-col border-r border-base-300/40 bg-base-200 transition-all duration-200 is-drawer-close:w-16 is-drawer-open:w-64">
        <div class="flex h-14 shrink-0 items-center gap-3 border-b border-base-300/40 px-4">
          <div class="grid size-8 shrink-0 place-items-center rounded-box bg-gradient-to-br from-primary to-secondary">
            <Box :size="16" class="text-primary-content" />
          </div>
          <div class="min-w-0 is-drawer-close:hidden">
            <div class="truncate text-sm font-semibold">Bangron Studio</div>
            <div class="text-xs text-base-content/55">v2.3 • RBAC</div>
          </div>
        </div>

        <ul class="menu w-full grow gap-0.5 px-2 py-3">
          <li class="menu-title is-drawer-close:hidden"><span>General</span></li>
          <li>
            <a href="/" :class="navCls('/')" class="is-drawer-close:tooltip is-drawer-close:tooltip-right" data-tip="Dashboard">
              <LayoutDashboard :size="16" /> <span class="is-drawer-close:hidden">Dashboard</span>
            </a>
          </li>

          <li class="menu-title mt-2 is-drawer-close:hidden">
            <span class="flex items-center justify-between">
              Content
              <button v-if="can('create')" class="btn btn-ghost btn-xs" @click="openCreateDb"><Plus :size="12" /></button>
            </span>
          </li>
          <li v-for="db in databases" :key="db.name">
            <a :href="`/databases/${db.name}`" :class="navCls(`/databases/${db.name}`)"
               class="justify-between is-drawer-close:tooltip is-drawer-close:tooltip-right" :data-tip="db.name"
               @click.prevent="toggleDb(db.name)">
              <span class="flex items-center gap-2 truncate"><Database :size="14" /><span class="is-drawer-close:hidden">{{ db.name }}</span></span>
              <ChevronRight :size="12" :class="['transition', expandedDbs.has(db.name)?'rotate-90':'']" />
            </a>
            <ul v-if="expandedDbs.has(db.name)">
              <li v-for="c in db.collections" :key="c">
                <a :href="`/databases/${db.name}/collections/${c}`" :class="isColActive(db.name,c)?'menu-active':''" class="text-xs">
                  <FileText :size="13" /> <span class="truncate">{{ c }}</span>
                </a>
              </li>
              <li v-if="!db.collections?.length"><span class="text-xs opacity-50">empty</span></li>
            </ul>
          </li>

          <template v-if="showAccess">
            <li class="menu-title mt-2 is-drawer-close:hidden"><span>Access Control</span></li>
            <li v-for="n in accessNav" :key="n.href">
              <a :href="n.href" :class="navCls(n.href)" class="is-drawer-close:tooltip is-drawer-close:tooltip-right" :data-tip="n.label">
                <component :is="n.icon" :size="15" /> <span class="is-drawer-close:hidden">{{ n.label }}</span>
                <span v-if="n.badge" class="badge badge-warning badge-xs ml-auto is-drawer-close:hidden">{{ n.badge }}</span>
              </a>
            </li>
          </template>

          <template v-if="editorNav.length">
            <li class="menu-title mt-2 is-drawer-close:hidden"><span>Workflow</span></li>
            <li v-for="n in editorNav" :key="n.href">
              <a :href="n.href" :class="navCls(n.href)" class="is-drawer-close:tooltip is-drawer-close:tooltip-right" :data-tip="n.label">
                <component :is="n.icon" :size="15" /> <span class="is-drawer-close:hidden">{{ n.label }}</span>
              </a>
            </li>
          </template>

          <template v-if="addonNav.length">
            <li class="menu-title mt-2 is-drawer-close:hidden"><span>Addons</span></li>
            <li v-for="n in addonNav" :key="n.href">
              <a :href="n.href" :class="navCls(n.href)" class="is-drawer-close:tooltip is-drawer-close:tooltip-right" :data-tip="n.label">
                <component :is="addonIcon(n.icon)" :size="15" /> <span class="is-drawer-close:hidden">{{ n.label }}</span>
              </a>
            </li>
          </template>

          <template v-if="adminNav.length">
            <li class="menu-title mt-2 is-drawer-close:hidden"><span>System</span></li>
            <li v-for="n in adminNav" :key="n.href">
              <a :href="n.href" :class="navCls(n.href)" class="is-drawer-close:tooltip is-drawer-close:tooltip-right" :data-tip="n.label">
                <component :is="n.icon" :size="15" /> <span class="is-drawer-close:hidden">{{ n.label }}</span>
                <span v-if="n.ping" class="ml-auto size-1.5 rounded-full bg-success animate-pulse is-drawer-close:hidden"></span>
              </a>
            </li>
          </template>
        </ul>

        <div class="shrink-0 border-t border-base-300/40 p-3">
          <div v-if="authUser" class="flex items-center gap-2 is-drawer-close:hidden">
            <div class="avatar placeholder">
              <div class="w-8 h-8 rounded-full bg-gradient-to-br from-primary to-secondary text-xs font-bold text-primary-content">
                {{ (authUser.username||'U').slice(0,2).toUpperCase() }}
              </div>
            </div>
            <div class="min-w-0 flex-1">
              <div class="truncate text-xs">{{ authUser.username }}</div>
              <div class="text-xs text-base-content/70">{{ userRole }} • session</div>
            </div>
            <div class="tooltip tooltip-left" data-tip="Logout">
              <button class="btn btn-ghost btn-xs text-error" @click="doLogout"><LogOut :size="14" /></button>
            </div>
          </div>
          <a v-else href="/auth/login" class="btn btn-primary btn-sm w-full is-drawer-close:hidden">Sign in</a>
        </div>
      </aside>
    </div>

    <!-- ── Command palette ⌘K ────────────────────────────────── -->
    <div v-if="openCommand" class="modal modal-open" @click.self="openCommand=false">
      <div class="modal-box max-w-lg p-0">
        <div class="flex items-center border-b border-base-300/40 px-4">
          <Search :size="16" class="mr-2 text-base-content/55" />
          <input ref="cmdInput" v-model="cmdQ" placeholder="Go to users, roles, database, collection…"
                 class="flex-1 bg-transparent py-3 text-sm outline-none placeholder-base-content/40" />
          <kbd class="kbd kbd-sm">ESC</kbd>
        </div>
        <div class="max-h-80 overflow-auto py-1 text-sm">
          <button v-for="r in cmdResults" :key="r.href" class="flex w-full items-center gap-3 px-4 py-2.5 text-left hover:bg-base-300/20" @click="go(r.href)">
            <component :is="r.icon" :size="15" class="text-base-content/70" />
            <div>
              <div>{{ r.label }}</div>
              <div class="text-xs text-base-content/55">{{ r.desc }}</div>
            </div>
            <span class="ml-auto text-xs text-base-content/50">{{ r.shortcut }}</span>
          </button>
        </div>
        <div class="border-t border-base-300/40 px-4 py-2 text-xs text-base-content/55">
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
const navCls = (href)=> isActive(href) ? 'menu-active' : ''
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

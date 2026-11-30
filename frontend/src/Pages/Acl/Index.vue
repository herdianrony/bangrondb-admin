<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Access Control"
      description="RBAC with field-level rules, row-level filters, JWT, and audit logging"
      :icon="ShieldIcon"
    >
      <template #badge>
        <span v-if="authUser" class="badge badge-info">
          <UserIcon :size="12" class="inline mr-1" />
          {{ authUser.username || authUser.sub }} · {{ (authUser.roles || []).join(',') }}
        </span>
        <span v-else class="badge">guest</span>
      </template>
      <template #actions>
        <div class="flex items-center gap-2 text-xs">
          <button v-if="authToken" class="btn btn-ghost btn-sm" @click="logout">
            <LogOutIcon :size="14" class="inline mr-1" /> Logout
          </button>
        </div>
      </template>
    </UiPageHeader>

    <!-- Auth / JWT login bar -->
    <UiCard :padding="false">
      <div class="p-4 border-b border-border flex items-center justify-between">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-lg bg-primary/10 border border-primary grid place-items-center">
            <ShieldIcon class="w-4 h-4 text-primary" />
          </div>
          <div>
            <div class="text-sm font-medium text-foreground">JWT / API Access</div>
            <div class="text-xs text-muted-foreground">Login and manage access tokens</div>
          </div>
        </div>
        <div class="flex items-end gap-2">
          <button v-if="authToken" class="btn btn-ghost btn-sm" @click="copyToken" title="Copy token">
            <CopyIcon :size="14" />
          </button>
          <button v-if="authToken" class="btn btn-ghost btn-sm" @click="testMe" title="Test /auth/me">
            <PlayIcon :size="14" class="inline mr-1" /> /auth/me
          </button>
        </div>
      </div>

      <!-- JWT login mini -->
      <div v-if="!authToken" class="p-4 grid md:grid-cols-4 gap-2 items-end">
        <UiInput v-model="loginForm.username" placeholder="username / email" class="input-sm" />
        <UiInput v-model="loginForm.password" type="password" placeholder="password" class="input-sm" />
        <UiButton @click="doLogin">
          <LogInIcon :size="14" class="inline mr-1" />
          Sign In
        </UiButton>
        <UiButton variant="ghost" @click="doRegister">Register</UiButton>
      </div>

      <div v-else class="p-4 text-xs text-foreground break-all flex items-center gap-2">
        <span>Token: {{ authToken.slice(0, 60) }}…</span>
      </div>
    </UiCard>

    <!-- collection selector + ACL toggle -->
    <UiCard :padding="false">
      <div class="p-4 border-b border-border flex flex-wrap gap-3 items-end">
        <div class="w-full sm:w-36">
          <div class="block text-xs font-medium text-foreground mb-1.5">DB</div>
          <UiInput v-model="db" class="input-sm w-full" placeholder="app" />
        </div>
        <div class="w-full sm:w-44">
          <div class="block text-xs font-medium text-foreground mb-1.5">Collection</div>
          <UiInput v-model="col" class="input-sm w-full" placeholder="users" />
        </div>
        <UiButton @click="load">
          <RefreshCwIcon :size="14" class="inline mr-1" />
          Load ACL
        </UiButton>
        <UiButton @click="save">
          <SaveIcon :size="14" class="inline mr-1" />
          Save ACL
        </UiButton>
        <label class="flex items-center gap-2 text-sm ml-auto">
          <input type="checkbox" v-model="acl.enabled" class="rounded" />
          <span :class="acl.enabled ? 'text-success' : 'text-foreground'">
            {{ acl.enabled ? 'ACL ON' : 'ACL OFF' }}
          </span>
        </label>
        <select v-model="acl.default_role" class="bg-accent border border-border rounded-lg px-2 py-1.5 text-xs ml-auto">
          <option v-for="r in Object.keys(acl.roles)" :key="r" :value="r">default: {{ r }}</option>
        </select>
      </div>
    </UiCard>

    <div class="grid lg:grid-cols-3 gap-4">
      <!-- roles matrix -->
      <div class="card lg:col-span-2">
        <div class="p-4 border-b border-border flex items-center justify-between">
          <div class="flex items-center gap-2">
            <ShieldIcon :size="20" class="text-primary" />
            <h3 class="font-semibold">Roles & Permissions</h3>
          </div>
        </div>
        <div class="p-2 overflow-x-auto">
        <table class="table table-zebra table-sm min-w-full">
          <thead>
            <tr>
              <th class="text-left">Role</th>
              <th v-for="p in allPerms" :key="p" class="text-center text-xs px-1">{{ p }}</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(perms, role) in acl.roles" :key="role">
              <td class="pr-2">
                <input :value="role" @change="renameRole(role, $event.target.value)"
                       class="bg-transparent outline-none w-28 font-mono text-primary"/>
              </td>
              <td v-for="p in allPerms" :key="p" class="text-center">
                <input type="checkbox"
                  :checked="perms.includes('*') || perms.includes(p)"
                  :disabled="perms.includes('*') && p!=='*'"
                  @change="togglePerm(role,p,$event.target.checked)"
                  class="rounded"/>
              </td>
              <td class="text-right">
                <UiButton variant="ghost" size="sm" @click="removeRole(role)" title="Remove role" class="text-destructive px-2">
                  <XIcon :size="14" />
                </UiButton>
              </td>
            </tr>
          </tbody>
        </table>
        </div>
        <div class="p-4 flex gap-2 items-center border-t border-border">
          <input v-model="newRole" placeholder="new_role" class="input input-sm w-40" />
          <UiButton variant="ghost" size="sm" @click="addRole">
            <PlusIcon :size="14" class="inline mr-1" />
            Role
          </UiButton>
          <span class="text-xs text-foreground ml-auto">* = all · read=find · create=insert · update · delete</span>
        </div>
      </div>

      <!-- test + auth -->
      <div class="card space-y-3">
        <div class="p-4 border-b border-border">
          <h3 class="font-semibold">Test Access</h3>
        </div>
        <div class="p-4 space-y-3">
          <div class="flex items-center gap-2">
            <UiInput v-model="testRole" placeholder="editor,user" class="input-sm" />
            <UiSelect v-model="testAction" class="input-sm w-40" :options="allPerms.filter(x=>x!=='*').map(p=>({value:p,label:p}))" />
          </div>
          <div class="grid grid-cols-2 gap-2">
            <UiButton @click="testAccess">
              <PlayIcon :size="14" class="inline mr-1" />
              Test API
            </UiButton>
            <UiButton variant="ghost" @click="testWithToken">
              <KeyIcon :size="14" class="inline mr-1" />
              Test + JWT
            </UiButton>
          </div>
          <div class="rounded-md border border-border bg-muted p-2 overflow-auto">
            <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">{{ testResult }}</pre>
          </div>
          <div class="text-xs text-foreground">
            Headers used by server:<br />
            <code>X-Role: admin,editor</code><br />
            <code>X-API-Key: sk_...</code><br />
            <code>Authorization: Bearer &lt;jwt&gt;</code>
          </div>
        </div>
      </div>
    </div>

    <!-- field-level allow/deny + row filter -->
    <div class="grid lg:grid-cols-2 gap-4">
      <div class="card">
        <div class="p-4 border-b border-border flex items-center justify-between">
          <div class="flex items-center gap-2">
            <ShieldIcon :size="16" class="text-warning" />
            <h3 class="font-semibold">Field-level ACL</h3>
          </div>
          <UiBadge color="warning" size="sm">allowlist & denylist</UiBadge>
        </div>
        <div class="p-4">
          <div v-for="role in Object.keys(acl.roles)" :key="role" class="mb-4 border border-border rounded-xl p-3">
            <div class="flex justify-between items-center mb-2">
              <b class="text-primary">{{ role }}</b>
              <select :value="getFieldMode(role)" @change="setFieldMode(role, $event.target.value)"
                class="bg-accent border border-border rounded px-2 py-1 text-xs">
                <option value="deny">Deny list (default allow)</option>
                <option value="allow">Allow list (default deny)</option>
              </select>
            </div>
            <div v-for="(mode, field) in getFieldRules(role)" :key="field" class="flex gap-2 mb-1 items-center">
              <input :value="field" disabled class="input input-sm flex-1 opacity-80" />
              <select :value="mode" @change="setFieldRule(role, field, $event.target.value)"
                class="bg-accent border border-border rounded px-2 py-1 text-xs w-24">
                <option value="allow">allow</option>
                <option value="deny">deny</option>
              </select>
              <UiButton variant="ghost" size="sm" @click="removeFieldRule(role, field)" title="Remove" class="text-destructive px-2">
                <XIcon :size="14" />
              </UiButton>
            </div>
            <div class="flex gap-2 mt-2">
              <input v-model="fieldRuleInput[role]" @keyup.enter="addFieldRule(role,'deny')"
                placeholder="field.path" class="input input-sm flex-1" />
              <UiButton variant="ghost" size="sm" @click="addFieldRule(role,'deny')">deny</UiButton>
              <UiButton variant="ghost" size="sm" @click="addFieldRule(role,'allow')">allow</UiButton>
            </div>
            <p class="text-xs text-foreground mt-1.5">
              {{ Object.keys(getFieldRules(role)).length }} field rules for {{ role }}
            </p>
          </div>
          <p class="text-xs text-foreground">Allowlist mode: only explicitly allowed fields are returned. Deny always overrides allow.</p>
        </div>
      </div>

      <div class="card">
        <div class="p-4 border-b border-border">
          <h3 class="font-semibold">Row-level filter</h3>
        </div>
        <div class="p-4 space-y-3">
          <div v-for="role in Object.keys(acl.roles)" :key="role" class="mb-3">
            <label class="block text-xs font-medium text-foreground mb-1.5">{{ role }}</label>
            <textarea :value="JSON.stringify(acl.row_filters?.[role] || {}, null, 2)"
              @change="setRowFilter(role, $event.target.value)"
              rows="2" class="input font-mono text-xs"></textarea>
          </div>
          <div class="text-xs text-foreground">
            Example:<br />
            editor → <code>{"status":{"$ne":"draft"}}</code><br />
            user → <code>{"owner_id":"$user.sub"}</code> (supports variables)
          </div>
        </div>
      </div>
    </div>

    <!-- API keys + Audit -->
    <div class="grid lg:grid-cols-2 gap-4">
      <div class="card">
        <div class="p-4 border-b border-border flex items-center gap-2">
          <KeyIcon :size="16" class="text-primary" />
          <h3 class="font-semibold">API Keys</h3>
        </div>
        <div class="p-2 overflow-x-auto">
          <table class="table table-zebra table-sm min-w-full">
            <thead>
              <tr><th class="text-left">Key</th><th>Roles</th><th></th></tr>
            </thead>
            <tbody>
              <tr v-for="(k,i) in acl.api_keys" :key="i">
                <td class="font-mono">{{ k.key }}</td>
                <td>{{ (k.roles||[]).join(', ') }}</td>
                <td class="text-right">
                  <UiButton variant="ghost" size="sm" @click="acl.api_keys.splice(i,1)" title="Delete" class="text-destructive px-2">
                    <XIcon :size="14" />
                  </UiButton>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="p-4 flex gap-2 border-t border-border">
          <input v-model="newApiKey" placeholder="sk_..." class="input input-sm flex-1" />
          <input v-model="newApiRoles" placeholder="roles" class="input input-sm w-32" />
          <UiButton variant="ghost" size="sm" @click="addApiKey">
            <PlusIcon :size="14" class="inline mr-1" />
            Add
          </UiButton>
          <UiButton variant="ghost" size="sm" @click="genApiKey">
            <RefreshCwIcon :size="14" class="inline mr-1" />
            Generate
          </UiButton>
        </div>
      </div>

      <div class="card">
        <div class="p-4 border-b border-border flex items-center justify-between">
          <div class="flex items-center gap-2">
            <FileTextIcon :size="16" class="text-primary" />
            <h3 class="font-semibold">Audit Log</h3>
          </div>
          <UiButton variant="ghost" size="sm" @click="loadAudit" title="Refresh">
            <RefreshCwIcon :size="14" />
          </UiButton>
        </div>
        <div class="p-2 overflow-auto max-h-64 text-xs">
          <table class="table table-zebra table-sm w-full">
            <thead>
              <tr>
                <th class="text-left">time</th><th>user</th><th>action</th><th>target</th><th>status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="a in audit" :key="a._id">
                <td>{{ new Date(a.created_at).toLocaleTimeString() }}</td>
                <td>{{ a.username || a.user_id || 'anon' }}<br><span class="text-xs text-muted-foreground">{{ (a.roles||[]).join(',') }}</span></td>
                <td class="font-mono">{{ a.action }}</td>
                <td>{{ a.db }}<span v-if="a.collection">.{{a.collection}}</span></td>
                <td>
                  <span class="badge" :class="a.status==='ok' || a.status==='allowed' ? 'badge-success' : a.status==='forbidden' ? 'badge-error' : 'badge-warning'">
                    {{ a.status }}
                  </span>
                </td>
              </tr>
              <tr v-if="!audit.length"><td colspan="5" class="text-center py-4 text-xs text-muted-foreground">No audit logs yet — make a request with X-Role / JWT</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <details class="card">
      <summary class="cursor-pointer text-sm text-foreground p-4 border-b border-border">View Full ACL JSON</summary>
      <div class="p-4">
        <div class="rounded-md border border-border bg-muted p-2 overflow-auto">
          <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">{{ JSON.stringify(acl, null, 2) }}</pre>
        </div>
      </div>
    </details>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import axios from 'axios'
import { Shield, User, Lock, Unlock, Plus, X, RefreshCw, Play, Key, FileText, LogIn, LogOut, Copy } from '@lucide/vue'
import { useToast } from '@/composables/useToast'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput, UiSelect } from '@/Components/UI'

const toast = useToast()

const db = ref('app')
const col = ref('users')

const acl = reactive({
  enabled: false,
  default_role: 'guest',
  roles: {
    admin: ['*'],
    editor: ['read','find','count','create','update'],
    user: ['read','find'],
    guest: []
  },
  field_rules: {},
  row_filters: {},
  api_keys: []
})

const allPerms = ['*','read','find','count','create','update','delete','manage_schema']
const newRole = ref('')
const testRole = ref('editor')
const testAction = ref('read')
const testResult = ref('{}')
const fieldRuleInput = reactive({})
const newApiKey = ref('')
const newApiRoles = ref('editor')

// auth JWT
const authToken = ref(localStorage.getItem('bangrondb_jwt') || '')
const authUser = ref(JSON.parse(localStorage.getItem('bangrondb_user')||'null'))
const loginForm = reactive({username:'admin', password:'admin123'})

if(authToken.value){
  axios.defaults.headers.common['Authorization'] = 'Bearer ' + authToken.value
}

async function doRegister(){
  try{
    await axios.post('/auth/register', {
      username: loginForm.username,
      email: loginForm.username + '@local',
      password: loginForm.password,
      role: 'admin'
    })
    await doLogin()
  }catch(e){ toast.error(e.response?.data?.message || e.message) }
}
async function doLogin(){
  try{
    const r = await axios.post('/auth/login', {
      username: loginForm.username,
      password: loginForm.password
    })
    authToken.value = r.data.token
    authUser.value = r.data.user
    localStorage.setItem('bangrondb_jwt', authToken.value)
    localStorage.setItem('bangrondb_user', JSON.stringify(authUser.value))
    axios.defaults.headers.common['Authorization'] = 'Bearer ' + authToken.value
    testResult.value = 'Logged in as ' + (authUser.value.username||'?') + ' roles: ' + (r.data.roles||[]).join(',')
  }catch(e){ toast.error(e.response?.data?.message || e.message) }
}
function logout(){
  authToken.value=''; authUser.value=null
  localStorage.removeItem('bangrondb_jwt'); localStorage.removeItem('bangrondb_user')
  delete axios.defaults.headers.common['Authorization']
}
function copyToken(){ if(authToken.value) navigator.clipboard.writeText(authToken.value) }
async function testMe(){
  const r = await axios.get('/auth/me').catch(e=>e.response)
  testResult.value = JSON.stringify(r.data, null, 2)
}

// ACL CRUD
async function load(){
  const r = await axios.get(`/databases/${db.value}/collections/${col.value}/acl`).catch(()=>({data:{}}))
  if(r.data?.acl){ Object.keys(acl).forEach(k=>delete acl[k]); Object.assign(acl, r.data.acl) }
  testResult.value = JSON.stringify(r.data, null, 2)
  loadAudit()
}
async function save(){
  await axios.put(`/databases/${db.value}/collections/${col.value}/acl`, {acl})
  testResult.value = 'ACL saved to '+db.value+'.'+col.value
  loadAudit()
}

// roles
function addRole(){ const n=newRole.value.trim(); if(n && !acl.roles[n]) { acl.roles[n]=[]; newRole.value='' } }
function removeRole(r){ delete acl.roles[r] }
function renameRole(oldName, newName){
  newName=newName.trim(); if(!newName || newName===oldName || acl.roles[newName]) return
  acl.roles[newName]=acl.roles[oldName]; delete acl.roles[oldName]
}
function togglePerm(role, perm, on){
  const list = acl.roles[role] || []
  if(on){ if(!list.includes(perm)) list.push(perm) }
  else { const i=list.indexOf(perm); if(i>=0) list.splice(i,1) }
  acl.roles[role] = [...new Set(list)]
}

// test
async function testAccess(){
  const r = await axios.post(`/databases/${db.value}/collections/${col.value}/acl/test`, {
    roles: testRole.value.split(',').map(s=>s.trim()),
    action: testAction.value
  }).catch(e=>e.response)
  testResult.value = JSON.stringify(r.data, null, 2)
}
async function testWithToken(){
  // actually hit documents endpoint with current JWT
  const r = await axios.get(`/databases/${db.value}/collections/${col.value}/documents?limit=1`).catch(e=>e.response)
  testResult.value = JSON.stringify({status:r.status, data:r.data}, null, 2)
  loadAudit()
}

// field rules allow/deny
function getFieldMode(role){
  const rules = acl.field_rules?.[role] || {}
  return rules.__mode || 'deny'
}
function setFieldMode(role, mode){
  if(!acl.field_rules[role]) acl.field_rules[role] = {}
  acl.field_rules[role].__mode = mode
}
function addFieldRule(role, mode='deny'){
  const f = (fieldRuleInput[role]||'').trim()
  if(!f) return
  if(!acl.field_rules[role]) acl.field_rules[role] = {}
  acl.field_rules[role][f] = mode
  fieldRuleInput[role]=''
}
function removeFieldRule(role, field){ if(acl.field_rules[role]) delete acl.field_rules[role][field] }
function setFieldRule(role, field, mode){ if(acl.field_rules[role]) acl.field_rules[role][field]=mode }

// row filter
function setRowFilter(role, txt){
  try{
    const o = txt.trim() ? JSON.parse(txt) : {}
    if(!acl.row_filters) acl.row_filters = {}
    acl.row_filters[role] = o
  }catch(e){ toast.error('JSON invalid '+e.message) }
}

// api keys
function addApiKey(){
  if(!newApiKey.value) return
  acl.api_keys.push({key:newApiKey.value, roles: newApiRoles.value.split(',').map(s=>s.trim())})
  newApiKey.value=''; newApiRoles.value='editor'
}
function genApiKey(){
  const r = Array.from(crypto.getRandomValues(new Uint8Array(24))).map(b=>b.toString(16).padStart(2,'0')).join('')
  newApiKey.value = 'sk_'+r.slice(0,32)
}

// audit
const audit = ref([])
async function loadAudit(){
  const r = await axios.get('/audit/logs?limit=50').catch(()=>({data:{data:[]}}))
  audit.value = r.data.data || []
}

onMounted(()=>{ load(); loadAudit(); setInterval(loadAudit, 8000) })
</script>

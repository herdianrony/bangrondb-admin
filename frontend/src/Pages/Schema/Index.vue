<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Schema Builder"
      description="Design collection schemas with visual builder"
      :icon="PuzzleIcon"
    >
      <template #actions>
        <div class="flex items-end gap-2">
          <UiInput v-model="db" placeholder="app" class="w-36" />
          <UiInput v-model="col" placeholder="users" class="w-44" />
          <UiButton variant="ghost" @click="loadSchema">
            <RefreshCwIcon :size="14" />
            Load Schema
          </UiButton>
          <UiButton @click="saveSchema">
            <SaveIcon :size="14" />
            Save Schema
          </UiButton>
          <UiButton variant="ghost" size="sm" @click="loadPreset('task')">
            <DatabaseIcon :size="12" />
            Task Example
          </UiButton>
        </div>
      </template>
    </UiPageHeader>

    <div class="text-xs text-foreground mt-2 mb-2">
      Design your collection schema. Changes are saved directly to BangronDB.
      <span class="text-success">Schema includes UI metadata for automatic form generation.</span>
    </div>

    <!-- Builder -->
    <div v-if="tab === 'builder'" class="grid lg:grid-cols-3 gap-4">
      <UiCard class="lg:col-span-2">
        <CardHeader>
          <CardTitle class="text-base font-semibold">Schema Builder</CardTitle>
        </CardHeader>
        <CardContent class="pt-0 p-2">
          <SchemaBuilder v-model="schema" @validate="validateDoc()" />
        </CardContent>
      </UiCard>

      <UiCard>
        <CardHeader>
          <CardTitle class="text-base font-semibold">Summary</CardTitle>
        </CardHeader>
        <CardContent class="pt-0 space-y-3">
          <div class="flex items-center gap-4 text-xs">
            <span><b class="text-foreground">{{ Object.keys(schema).length }}</b> fields</span>
            <span class="text-success">{{ requiredCount }} required</span>
            <span class="text-warning">{{ uniqueCount }} unique</span>
            <span class="text-accent">{{ relationCount }} relations</span>
            <span class="text-primary">{{ indexedCount }} indexed</span>
          </div>
        </CardContent>
      </UiCard>
    </div>

    <!-- JSON -->
    <div v-if="tab === 'json'" class="grid lg:grid-cols-2 gap-4">
      <UiCard>
        <CardHeader class="flex items-center gap-2">
          <CardTitle class="text-base font-semibold flex items-center gap-2">
            <FileJsonIcon :size="14" />
            Enhanced Schema JSON
          </CardTitle>
          <div class="flex gap-2 text-xs ml-auto">
            <UiButton variant="ghost" size="sm" @click="syncFromBuilder">
              <ArrowLeftRightIcon :size="12" />
              Sync from Builder
            </UiButton>
            <UiButton variant="ghost" size="sm" @click="syncToBuilder">
              <ArrowLeftRightIcon :size="12" />
              Sync to Builder
            </UiButton>
          </div>
        </CardHeader>
        <CardContent class="pt-0 p-2">
          <UiTextarea v-model="schemaText" rows="22" class="font-mono text-xs" />
          <div class="text-xs text-foreground mt-2">
            Save via <b>Save Schema</b> — BangronDB validates automatically (enhanced types natively supported after patch).
          </div>
        </CardContent>
      </UiCard>

      <UiCard>
        <CardHeader>
          <CardTitle class="text-base font-semibold flex items-center gap-2">
            <Code2Icon :size="16" />
            Native validation preview
          </CardTitle>
        </CardHeader>
        <CardContent class="pt-0 p-2">
          <div class="rounded-md border border-border bg-muted p-2 overflow-auto h-[420px]">
            <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">{{ nativePreview }}</pre>
          </div>
          <div class="text-xs text-foreground mt-2">
            Auto-derived from the enhanced schema.<br />
            BangronDB core patched: supports relation/date/tags/text/enum types.
          </div>
        </CardContent>
      </UiCard>
    </div>

    <!-- Validate -->
    <div v-if="tab === 'validate'" class="grid lg:grid-cols-2 gap-4">
      <UiCard>
        <CardHeader>
          <CardTitle class="text-base font-semibold">Test Document</CardTitle>
        </CardHeader>
        <CardContent class="pt-0 space-y-3">
          <UiTextarea v-model="docText" rows="14" class="font-mono text-sm" />
          <div class="flex gap-2 mt-2 text-xs flex-wrap">
            <UiButton variant="ghost" size="sm" @click="validate">Validate via API</UiButton>
            <UiButton variant="ghost" size="sm" @click="loadPreset('task')">Task Example</UiButton>
            <UiButton variant="ghost" size="sm" @click="loadPreset('user')">User Example</UiButton>
            <UiButton variant="ghost" size="sm" @click="seedExampleDoc">Auto fill defaults</UiButton>
            <UiButton variant="ghost" size="sm" @click="clearSchema">Clear</UiButton>
          </div>
        </CardContent>
      </UiCard>

      <UiCard>
        <CardHeader>
          <CardTitle class="text-base font-semibold">Result</CardTitle>
        </CardHeader>
        <CardContent class="pt-0 p-2">
          <div class="rounded-md border border-border bg-muted p-2 overflow-auto h-[380px]">
            <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">{{ result }}</pre>
          </div>
        </CardContent>
      </UiCard>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import axios from 'axios'
import SchemaBuilder from '@/Components/SchemaBuilder.vue'
import { useToast } from '@/composables/useToast'
import { confirm as confirmDialog } from '@/composables/useConfirm'
import { Puzzle as PuzzleIcon, FileJson as FileJsonIcon, Check as CheckIcon, Save as SaveIcon, Code2 as Code2Icon, ArrowLeftRight as ArrowLeftRightIcon, Database as DatabaseIcon } from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput, UiTextarea } from '@/Components/UI'
import { CardHeader, CardTitle, CardContent } from '@/components/ui/card'

const toast = useToast()

const db = ref('app')
const col = ref('users')
const tab = ref('builder')

const schema = ref({
  username: { type: 'string', label: 'Username', required: true, min: 3, max: 50, filterable: true, sortable: true },
  email: { type: 'email', label: 'Email', required: true, unique: true, regex: "/^[^\\s@]+@[^\\s@]+\\.[^\\s@]+$/", searchable: true },
  age: { type: 'int', label: 'Age', min: 13, max: 120 },
  role: { type: 'enum', label: 'Role', options: ['admin', 'user', 'moderator'], default: 'user', filterable: true, ui: { badge: true, color: { admin: 'red', moderator: 'amber', user: 'blue' } } }
})

const schemaText = ref(JSON.stringify(schema.value, null, 2))
const docText = ref(JSON.stringify({ username: 'john', email: 'john@example.com', age: 25, role: 'admin' }, null, 2))
const result = ref('{}')

watch(schema, v => { schemaText.value = JSON.stringify(v, null, 2) }, { deep: true })
function syncFromBuilder() { schemaText.value = JSON.stringify(schema.value, null, 2) }
function syncToBuilder() {
  try { schema.value = JSON.parse(schemaText.value); tab.value = 'builder' }
  catch (e) { toast.error('JSON tidak valid: ' + e.message) }
}

const requiredCount = computed(() => Object.values(schema.value).filter(f => f?.required).length)
const uniqueCount = computed(() => Object.values(schema.value).filter(f => f?.unique).length)
const relationCount = computed(() => Object.values(schema.value).filter(f => f?.type === 'relation').length)
const indexedCount = computed(() => Object.values(schema.value).filter(f => f?.index || f?.sortable || f?.filterable).length)

const nativePreview = computed(() => {
  const out = {}
  const typeMap = {
    text: 'string', email: 'string', password: 'string', url: 'string', slug: 'string', tags: 'array',
    date: 'string', datetime: 'string', time: 'string', relation: 'string', enum: 'string',
    int: 'int', integer: 'int',
    float: 'float', double: 'float', number: 'float', decimal: 'float',
    bool: 'bool', boolean: 'bool', checkbox: 'bool', switch: 'bool',
    array: 'array', object: 'object', json: 'object'
  }
  for (const [field, def] of Object.entries(schema.value)) {
    if (!def || typeof def !== 'object') continue
    const nativeType = typeMap[def.type] || def.type || 'string'
    const r = { type: nativeType }
    ;['required', 'min', 'max', 'regex', 'unique'].forEach(k => { if (def[k] !== undefined) r[k] = def[k] })
    const enumVals = def.options || def.enum
    if (enumVals) r.enum = enumVals
    out[field] = r
  }
  return JSON.stringify(out, null, 2)
})

async function loadSchema() {
  try {
    const r = await axios.get(`/databases/${db.value}/collections/${col.value}/schema`)
    const s = r.data.schema || {}
    if (Object.keys(s).length) {
      schema.value = s
      result.value = JSON.stringify({ source: 'bangrondb', schema: s, config: r.data.config }, null, 2)
      tab.value = 'builder'
      return
    }
    result.value = JSON.stringify({ info: 'schema kosong', ...r.data }, null, 2)
  } catch (e) {
    result.value = JSON.stringify({ error: e.response?.data?.message || e.message }, null, 2)
  }
}

async function saveSchema() {
  try {
    const payload = typeof schema.value === 'object' ? schema.value : JSON.parse(schemaText.value)
    const r = await axios.post(`/databases/${db.value}/collections/${col.value}/schema`, { schema: payload })
    result.value = JSON.stringify({ saved: true, ...r.data }, null, 2)
    tab.value = 'validate'
    toast.success('Schema berhasil disimpan ke BangronDB!')
  } catch (e) {
    result.value = JSON.stringify({ error: e.response?.data?.message || e.message }, null, 2)
    toast.error('Gagal save: ' + (e.response?.data?.message || e.message))
  }
}

async function validate() {
  try {
    const doc = JSON.parse(docText.value)
    const r = await axios.post(`/databases/${db.value}/collections/${col.value}/schema/validate`, doc)
    result.value = JSON.stringify(r.data, null, 2)
  } catch (e) {
    result.value = JSON.stringify({ error: e.response?.data?.message || e.message }, null, 2)
  }
}

function validateDoc() { validate() }

const taskExample = {
  projectId: { type: 'relation', label: 'Project', required: true, relation: { db: 'projects', collection: 'projects', field: '_id', display: 'name' }, filterable: true },
  title: { type: 'string', label: 'Task Title', required: true, min: 3, searchable: true, sortable: true, index: true, ui: { placeholder: 'Enter task title', icon: 'list-checks' } },
  description: { type: 'text', label: 'Description', rows: 4 },
  assignee: { type: 'string', label: 'Assignee Name', readonly: true, sortable: true },
  assigneeId: { type: 'relation', label: 'Assigned To', relation: { db: 'auth', collection: 'users', field: '_id', display: 'name' }, filterable: true, index: true },
  due: { type: 'date', label: 'Due Date', sortable: true },
  priority: { type: 'enum', label: 'Priority', options: ['low', 'medium', 'high', 'urgent'], default: 'medium', filterable: true, sortable: true, ui: { badge: true, color: { low: 'gray', medium: 'blue', high: 'amber', urgent: 'red' } } },
  status: { type: 'enum', label: 'Status', options: ['pending', 'progress', 'completed', 'overdue'], default: 'pending', filterable: true, sortable: true, index: true, ui: { badge: true, color: { pending: 'gray', progress: 'blue', completed: 'green', overdue: 'red' } } },
  note: { type: 'text', label: 'Notes', rows: 3 },
  parentId: { type: 'relation', label: 'Parent Task', relation: { db: 'projects', collection: 'tasks', field: '_id', display: 'title' }, hidden: true },
  blockedBy: { type: 'array', label: 'Blocked By', hidden: true },
  estimatedHours: { type: 'float', label: 'Estimated Hours', min: 0, default: 0 },
  actualHours: { type: 'float', label: 'Actual Hours', min: 0, default: 0, readonly: true },
  labels: { type: 'tags', label: 'Labels', filterable: true },
  stage: { type: 'string', label: 'Stage', filterable: true }
}

async function loadPreset(name) {
  if (name === 'task') {
    schema.value = JSON.parse(JSON.stringify(taskExample))
    db.value = 'projects'; col.value = 'tasks'
    tab.value = 'builder'
    result.value = JSON.stringify({ preset: 'task', fields: Object.keys(taskExample).length, note: 'Enhanced schema – langsung bisa di-save ke BangronDB' }, null, 2)
    return
  }
  if (name === 'user') {
    schema.value = {
      username: { type: 'string', label: 'Username', required: true, min: 3 },
      email: { type: 'email', label: 'Email', required: true, unique: true },
      role: { type: 'enum', label: 'Role', options: ['admin', 'user'], default: 'user', ui: { badge: true } }
    }
    db.value = 'app'; col.value = 'users'
    tab.value = 'builder'
  }
}

function seedExampleDoc() {
  const out = {}
  for (const [f, def] of Object.entries(schema.value)) {
    if (def.default !== undefined) { out[f] = def.default; continue }
    out[f] = (
      ['int', 'integer'].includes(def.type) ? (def.min || 0) :
        ['float', 'double', 'number', 'decimal'].includes(def.type) ? 0 :
          ['bool', 'boolean', 'checkbox', 'switch'].includes(def.type) ? false :
            ['array', 'tags'].includes(def.type) ? [] :
              ['object', 'json'].includes(def.type) ? {} :
                (def.options?.[0] || def.enum?.[0] || 'sample')
    )
    if (def.type === 'email') out[f] = 'test@example.com'
    if (f === 'username') out[f] = 'john'
    if (f === 'title') out[f] = 'Sample Task'
    if (f === 'name') out[f] = 'Sample'
  }
  docText.value = JSON.stringify(out, null, 2)
}

async function clearSchema() {
  if (await confirmDialog({ title: 'Clear Schema', message: 'Clear semua field?', confirmText: 'Clear', danger: true })) { schema.value = {}; }
}

// initial sync
syncFromBuilder()
</script>

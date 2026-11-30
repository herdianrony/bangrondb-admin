<template>
  <div class="space-y-5">
    <!-- Page Header -->
    <UiPageHeader
      title="Collections"
      description="Manage collections and their schemas across your databases"
      :icon="DatabaseIcon"
    >
      <template #actions>
        <UiButton @click="openCreateModal">
          <PlusIcon :size="14" />
          New Collection
        </UiButton>
      </template>
    </UiPageHeader>

    <!-- Toolbar -->
    <UiCard :padding="false">
      <div class="p-4 border-b border-border flex flex-wrap gap-3 items-end">
        <div class="w-full sm:w-52">
          <div class="flex items-center gap-1.5">
            <DatabaseIcon :size="13" class="text-foreground" />
            <span class="text-xs font-medium text-foreground">Database</span>
          </div>
          <UiSelect
            v-model="db"
            @change="load"
            :options="dbs.map(d => ({ value: d, label: d }))"
            placeholder="Select database…"
          />
        </div>
        <div v-if="db && collections.length" class="flex items-center gap-2 ml-auto text-xs text-foreground">
          <UiBadge color="info" size="sm">{{ collections.length }} collection{{ collections.length !== 1 ? 's' : '' }}</UiBadge>
        </div>
      </div>
    </UiCard>

    <!-- KPI Row -->
    <div v-if="db && collections.length" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
      <UiCard class="bg-muted shadow-sm">
        <CardContent class="p-3">
          <div class="text-xs text-foreground mb-1">Collections</div>
          <div class="text-xl font-bold text-foreground">{{ collections.length }}</div>
        </CardContent>
      </UiCard>
      <UiCard class="bg-muted shadow-sm">
        <CardContent class="p-3">
          <div class="text-xs text-foreground mb-1">Total Documents</div>
          <div class="text-xl font-bold text-foreground">{{ totalDocs }}</div>
        </CardContent>
      </UiCard>
      <UiCard class="bg-muted shadow-sm">
        <CardContent class="p-3">
          <div class="text-xs text-foreground mb-1">Schema Fields</div>
          <div class="text-xl font-bold text-foreground">{{ totalFields }}</div>
        </CardContent>
      </UiCard>
      <UiCard class="bg-muted shadow-sm">
        <CardContent class="p-3">
          <div class="text-xs text-foreground mb-1">Relations</div>
          <div class="text-xl font-bold text-foreground">{{ totalRelations }}</div>
        </CardContent>
      </UiCard>
    </div>

    <!-- Collection Grid -->
    <div v-if="collections.length" class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
      <div
        v-for="col in collections"
        :key="col.name"
        class="hover:shadow-xl transition-shadow group"
        :class="{ 'border-destructive': deleteTarget === col.name }"
      >
        <!-- Delete confirmation -->
        <div v-if="deleteTarget === col.name" class="p-4 rounded-xl border border-destructive bg-destructive/5">
          <div class="flex items-start gap-3 mb-4">
            <div class="w-9 h-9 rounded-xl bg-destructive border border-destructive grid place-items-center flex-shrink-0 mt-0.5">
              <AlertCircleIcon class="w-5 h-5 text-destructive" />
            </div>
            <div>
              <div class="font-semibold text-foreground text-sm">Delete "{{ col.name }}"?</div>
              <div class="text-xs text-foreground mt-1">Semua dokumen dan schema akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.</div>
            </div>
          </div>
          <div class="flex gap-2 justify-end">
            <UiButton variant="ghost" size="sm" @click="deleteTarget = null">Cancel</UiButton>
            <UiButton variant="destructive" size="sm" @click="confirmDelete(col.name)">Delete</UiButton>
          </div>
        </div>

        <!-- Card content -->
        <template v-else>
          <div class="p-4 rounded-xl border border-border bg-card flex flex-col group-hover:shadow-md transition-shadow">
            <div class="flex items-start justify-between mb-4">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-secondary border border-secondary grid place-items-center">
                  <FolderOpenIcon class="w-5 h-5 text-secondary" />
                </div>
                <div>
                  <div class="font-bold text-foreground">{{ col.name }}</div>
                  <div class="text-xs text-foreground font-mono">{{ db }}.{{ col.name }}</div>
                </div>
              </div>
              <UiButton
                variant="ghost"
                size="sm"
                class="opacity-0 group-hover:opacity-100 !text-destructive !border-destructive/40 hover:!bg-destructive/20 transition-opacity px-2"
                @click="deleteTarget = col.name"
                title="Delete collection"
              >
                <Trash2Icon class="w-3.5 h-3.5" />
              </UiButton>
            </div>

            <!-- Stats row -->
            <div class="flex flex-wrap gap-2 mb-4">
              <UiBadge>
                <HashIcon class="w-3 h-3 mr-1 text-foreground" />
                {{ col.docCount ?? '–' }} docs
              </UiBadge>
              <UiBadge>
                <LayersIcon class="w-3 h-3 mr-1 text-foreground" />
                {{ col.fieldCount ?? 0 }} fields
              </UiBadge>
              <UiBadge v-if="col.relationCount" color="secondary" size="sm">
                <LinkIcon class="w-3 h-3 mr-1" />
                {{ col.relationCount }} relation{{ col.relationCount > 1 ? 's' : '' }}
              </UiBadge>
            </div>

            <!-- Quick actions -->
            <div class="flex gap-2 mt-auto">
              <a
                :href="`/app/documents?db=${db}&col=${col.name}`"
                class="UiButton btn-ghost btn-sm flex-1 text-center flex items-center justify-center gap-1.5"
              >
                <ExternalLinkIcon class="w-3.5 h-3.5" />
                Documents
              </a>
              <a
                :href="`/app/schema?db=${db}&col=${col.name}`"
                class="UiButton btn-ghost btn-sm flex-1 text-center flex items-center justify-center gap-1.5"
              >
                <PencilIcon class="w-3.5 h-3.5" />
                Edit Schema
              </a>
            </div>
          </div>
        </template>
      </div>
    </div>

    <!-- Empty State -->
    <div v-if="!collections.length && db" class="p-8 text-center">
      <div class="w-16 h-16 rounded-2xl bg-primary border border-primary grid place-items-center mb-5 mx-auto">
        <FolderPlusIcon class="w-8 h-8 text-primary" />
      </div>
      <div class="font-semibold text-foreground text-lg mb-1">No collections yet</div>
      <div class="text-sm text-foreground mb-5">Create your first collection in <span class="text-foreground font-mono">{{ db }}</span></div>
      <UiButton @click="openCreateModal">
        <PlusIcon class="w-4 h-4" />
        Create your first collection
      </UiButton>
    </div>

    <!-- No DB selected -->
    <div v-if="!db" class="p-8 text-center">
      <div class="w-16 h-16 rounded-2xl bg-muted border border-border grid place-items-center mb-5 mx-auto">
        <DatabaseIcon class="w-8 h-8 text-foreground" />
      </div>
      <div class="font-semibold text-foreground text-lg mb-1">Select a database</div>
      <div class="text-sm text-foreground">Choose a database from the dropdown above to view its collections</div>
    </div>

    <!-- Create Collection Modal -->
    <div
      v-if="showCreateModal"
      class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4 z-50 overflow-y-auto"
      @click.self="closeCreateModal"
    >
      <div class="rounded-xl border border-border bg-card shadow-2xl w-full max-w-2xl my-8">
        <div class="flex items-center justify-between p-6 border-b border-border">
          <div>
            <h3 class="font-bold text-lg text-foreground flex items-center gap-2">
              <FolderPlusIcon class="w-5 h-5 text-primary" />
              New Collection
            </h3>
            <p class="text-xs text-muted-foreground mt-1">Create in <span class="font-mono text-foreground">{{ db }}</span></p>
          </div>
          <button class="btn-ghost btn-sm" @click="closeCreateModal">
            <XIcon class="w-4 h-4" />
          </button>
        </div>

        <!-- Collection name -->
        <div class="p-6">
          <div class="mb-4">
            <div class="block text-xs font-medium text-foreground mb-1.5">Collection Name</div>
            <div class="relative">
              <FolderOpenIcon class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
              <UiInput
                v-model="newColName"
                placeholder="e.g. products, users, articles"
                ref="nameInput"
                @keyup.enter="createCollection"
              />
            </div>
            <p v-if="createError" class="text-destructive text-xs mt-1.5 flex items-center gap-1">
              <AlertCircleIcon :size="12" />
              {{ createError }}
            </p>
          </div>

          <!-- Template selector -->
          <div class="mb-6">
            <div class="block text-xs font-medium text-foreground mb-1.5">Starter Template</div>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 mt-2">
              <button
                v-for="(tpl, key) in templates"
                :key="key"
                class="text-left p-3.5 rounded-xl border transition-all duration-150"
                :class="selectedTemplate === key ? 'bg-primary border-primary ring-1 ring-indigo-500/20' : 'bg-muted border-border hover:border-border hover:bg-muted'"
                @click="selectedTemplate = key"
              >
                <component
                  :is="tpl.icon"
                  class="w-5 h-5 mb-2"
                  :class="{ 'text-foreground': selectedTemplate !== key, 'text-primary': selectedTemplate === key }"
                />
                <div class="text-sm font-semibold text-foreground">{{ tpl.label }}</div>
                <div class="text-xs text-foreground mt-0.5 leading-snug">{{ tpl.desc }}</div>
                <div v-if="Object.keys(tpl.schema).length" class="text-xs text-foreground mt-1.5">
                  {{ Object.keys(tpl.schema).length }} fields
                </div>
              </button>
            </div>
          </div>

          <!-- Actions -->
          <div class="flex justify-end gap-2 pt-4 border-t border-border">
            <button class="btn-ghost btn-sm" @click="closeCreateModal">Cancel</button>
            <UiButton @click="createCollection" :disabled="!newColName.trim() || creating" class="w-auto">
              <Plus v-if="!creating" class="w-4 h-4" />
              <span v-if="creating" class="w-4 h-4 border-2 border-border border-t-white rounded-full animate-spin"></span>
              Create Collection
            </UiButton>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import axios from 'axios'
import { useToast } from '@/composables/useToast'
import {
  FolderOpen,
  FolderPlus,
  Plus,
  ExternalLink,
  Pencil,
  Trash2,
  FileText,
  BookOpen,
  Package,
  ListChecks,
  Layout,
  X,
  Database,
  ChevronRight,
  Hash,
  Link,
  Layers,
  Search,
  AlertCircle,
  FolderPlus as FolderPlusIcon,
} from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput, UiSelect, UiEmptyState } from '@/Components/UI'
import { CardContent } from '@/components/ui/card'

const api = axios.create({ baseURL: '' })
const toast = useToast()

// ── State ──
const dbs = ref([])
const db = ref('app')
const collections = ref([])
const loading = ref(false)

// Create modal
const showCreateModal = ref(false)
const newColName = ref('')
const selectedTemplate = ref('blank')
const creating = ref(false)
const createError = ref('')
const nameInput = ref(null)

// Delete
const deleteTarget = ref(null)

// ── Templates ──
const templates = {
  blank: {
    label: 'Blank',
    icon: FileText,
    desc: 'Start from scratch',
    color: 'slate',
    schema: {},
  },
  blog: {
    label: 'Blog Post',
    icon: BookOpen,
    desc: 'Title, content, author, status, tags',
    color: 'blue',
    schema: {
      title: { type: 'string', label: 'Title', required: true, min: 3, max: 200, searchable: true, sortable: true, index: true },
      slug: { type: 'string', label: 'Slug', required: true, unique: true, regex: '/^[a-z0-9-]+$/', ui: { placeholder: 'auto-generated-from-title' } },
      content: { type: 'text', label: 'Content', required: true, rows: 8 },
      excerpt: { type: 'text', label: 'Excerpt', rows: 3 },
      status: { type: 'enum', label: 'Status', options: ['draft', 'published', 'archived'], default: 'draft', filterable: true, sortable: true, index: true, ui: { badge: true, color: { draft: 'gray', published: 'green', archived: 'amber' } } },
      author_id: { type: 'relation', label: 'Author', required: true, relation: { db: 'auth', collection: 'users', field: '_id', display: 'name' }, filterable: true },
      category: { type: 'string', label: 'Category', filterable: true, sortable: true },
      tags: { type: 'tags', label: 'Tags', filterable: true },
      published_at: { type: 'datetime', label: 'Published At', sortable: true },
      featured_image: { type: 'url', label: 'Featured Image', ui: { placeholder: 'https://...' } },
    },
  },
  product: {
    label: 'Product',
    icon: Package,
    desc: 'Name, price, category, stock, images',
    color: 'violet',
    schema: {
      name: { type: 'string', label: 'Product Name', required: true, min: 1, max: 200, searchable: true, sortable: true, index: true },
      description: { type: 'text', label: 'Description', rows: 5 },
      price: { type: 'float', label: 'Price', required: true, min: 0, sortable: true, filterable: true },
      compare_price: { type: 'float', label: 'Compare Price', min: 0 },
      category: { type: 'string', label: 'Category', filterable: true, sortable: true, index: true },
      sku: { type: 'string', label: 'SKU', unique: true, ui: { placeholder: 'e.g. PRD-001' } },
      stock: { type: 'int', label: 'Stock', default: 0, min: 0, sortable: true, filterable: true },
      in_stock: { type: 'bool', label: 'In Stock', default: true, filterable: true, sortable: true },
      images: { type: 'array', label: 'Images' },
      tags: { type: 'tags', label: 'Tags', filterable: true },
      status: { type: 'enum', label: 'Status', options: ['active', 'draft', 'archived'], default: 'active', filterable: true, sortable: true, ui: { badge: true, color: { active: 'green', draft: 'gray', archived: 'amber' } } },
    },
  },
  task: {
    label: 'Task',
    icon: ListChecks,
    desc: 'Title, status, priority, assignee, due date',
    color: 'amber',
    schema: {
      title: { type: 'string', label: 'Title', required: true, min: 2, searchable: true, sortable: true, index: true },
      description: { type: 'text', label: 'Description', rows: 4 },
      status: { type: 'enum', label: 'Status', options: ['backlog', 'todo', 'in_progress', 'review', 'done'], default: 'todo', filterable: true, sortable: true, index: true, ui: { badge: true, color: { backlog: 'gray', todo: 'slate', in_progress: 'blue', review: 'amber', done: 'green' } } },
      priority: { type: 'enum', label: 'Priority', options: ['low', 'medium', 'high', 'urgent'], default: 'medium', filterable: true, sortable: true, ui: { badge: true, color: { low: 'gray', medium: 'blue', high: 'amber', urgent: 'red' } } },
      assignee_id: { type: 'relation', label: 'Assignee', relation: { db: 'auth', collection: 'users', field: '_id', display: 'name' }, filterable: true },
      due_date: { type: 'date', label: 'Due Date', sortable: true, filterable: true },
      completed_at: { type: 'datetime', label: 'Completed At', sortable: true, hidden: true },
      tags: { type: 'tags', label: 'Labels', filterable: true },
    },
  },
  page: {
    label: 'Page',
    icon: Layout,
    desc: 'Title, slug, content, meta data',
    color: 'emerald',
    schema: {
      title: { type: 'string', label: 'Title', required: true, min: 1, max: 200, searchable: true, sortable: true },
      slug: { type: 'string', label: 'Slug', required: true, unique: true, regex: '/^[a-z0-9-]+$/' },
      content: { type: 'text', label: 'Content', required: true, rows: 10 },
      meta_title: { type: 'string', label: 'Meta Title', max: 60 },
      meta_description: { type: 'string', label: 'Meta Description', max: 160 },
      status: { type: 'enum', label: 'Status', options: ['draft', 'published'], default: 'draft', filterable: true, sortable: true, ui: { badge: true, color: { draft: 'gray', published: 'green' } } },
    },
  },
}

// ── KPI Computed ──
const totalDocs = computed(() =>
  collections.value.reduce((sum, c) => sum + (c.docCount || 0), 0)
)
const totalFields = computed(() =>
  collections.value.reduce((sum, c) => sum + (c.fieldCount || 0), 0)
)
const totalRelations = computed(() =>
  collections.value.reduce((sum, c) => sum + (c.relationCount || 0), 0)
)

// ── Lifecycle ──
onMounted(async () => {
  const r = await api.get('/databases')
  dbs.value = r.data.data
  if (dbs.value.length) {
    db.value = dbs.value[0]
    await load()
  }
})

// ── Load Collections ──
async function load() {
  if (!db.value) {
    collections.value = []
    return
  }
  loading.value = true
  try {
    const r = await api.get(`/databases/${db.value}/collections`)
    const names = r.data.data || []

    collections.value = await Promise.all(
      names.map(async (name) => {
        const meta = { name, docCount: 0, fieldCount: 0, relationCount: 0 }
        try {
          const dr = await api.get(`/databases/${db.value}/collections/${name}/documents`, {
            params: { limit: 1, skip: 0 },
          })
          meta.docCount = dr.data.total ?? dr.data.data?.length ?? 0
        } catch (_) { }
        try {
          const sr = await api.get(`/databases/${db.value}/collections/${name}/schema`)
          const schema = sr.data.schema || {}
          meta.fieldCount = Object.keys(schema).length
          meta.relationCount = Object.values(schema).filter(
            (f) => f.type === 'relation' && f.relation
          ).length
        } catch (_) { }
        return meta
      })
    )
  } catch (e) {
    collections.value = []
  } finally {
    loading.value = false
  }
}

// ── Create Modal ──
function openCreateModal() {
  newColName.value = ''
  selectedTemplate.value = 'blank'
  createError.value = ''
  showCreateModal.value = true
  nextTick(() => {
    if (nameInput.value) nameInput.value.focus()
  })
}
function closeCreateModal() {
  showCreateModal.value = false
  createError.value = ''
}

async function createCollection() {
  const name = newColName.value.trim()
  if (!name) {
    createError.value = 'Nama collection tidak boleh kosong'
    return
  }
  if (!/^[a-z0-9_]+$/.test(name)) {
    createError.value = 'Nama collection hanya boleh berisi huruf kecil, angka, dan underscore'
    return
  }
  if (collections.value.some((c) => c.name === name)) {
    createError.value = `Collection "${name}" sudah ada di database "${db.value}"`
    return
  }

  creating.value = true
  createError.value = ''
  try {
    await api.post(`/databases/${db.value}/collections`, { name })

    const tpl = templates[selectedTemplate.value]
    if (tpl && Object.keys(tpl.schema).length) {
      try {
        await api.post(`/databases/${db.value}/collections/${name}/schema`, { schema: tpl.schema })
      } catch (e) {
        console.warn('Schema save failed:', e)
      }
    }

    closeCreateModal()
    await load()
  } catch (e) {
    const msg = e.response?.data?.message || e.response?.data?.error || e.message
    createError.value = msg || 'Gagal membuat collection'
  } finally {
    creating.value = false
  }
}

// ── Delete ──
async function confirmDelete(name) {
  try {
    await api.delete(`/databases/${db.value}/collections/${name}`)
    deleteTarget.value = null
    await load()
  } catch (e) {
    toast.error('Gagal menghapus collection: ' + (e.response?.data?.message || e.message))
  }
}
</script>

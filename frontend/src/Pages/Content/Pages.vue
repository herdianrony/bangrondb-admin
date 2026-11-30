<template>
  <div class="space-y-5 animate-fade-in">
    <!-- Header -->
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary to-secondary border border-primary grid place-items-center">
          <LayoutTemplate class="w-5 h-5 text-primary" />
        </div>
        <div>
          <h1 class="text-2xl font-bold tracking-tight text-base-content">Content Studio</h1>
          <p class="text-base-content/55 text-sm mt-0.5">Kelola halaman, blok, dan publishing dari satu tempat</p>
        </div>
      </div>
      <div class="flex flex-wrap gap-2">
        <button v-if="!installed" class="btn flex items-center gap-2" @click="installCms" :disabled="busy">
          <Download :size="15" /> Install CMS
        </button>
        <button class="btn btn-ghost flex items-center gap-2" @click="loadAll" :disabled="busy">
          <RefreshCw :size="14" :class="{ 'animate-spin': busy }" /> Refresh
        </button>
        <button class="btn flex items-center gap-2" @click="newPage" :disabled="!installed">
          <Plus :size="15" /> Halaman Baru
        </button>
      </div>
    </div>

    <div v-if="!installed" class="card border-dashed border-base-300/40 text-center py-14">
      <LayoutTemplate class="w-10 h-10 mx-auto text-base-content/50 mb-3" />
      <p class="text-base-content font-medium">CMS belum diinisialisasi</p>
      <p class="text-base-content/55 text-sm mt-1">Klik <span class="text-primary">Install CMS</span> untuk membuat 9 koleksi konten di database <code class="font-mono">cms</code>.</p>
    </div>

    <template v-else>
      <!-- Page list -->
      <div class="card">
        <div class="flex items-center justify-between mb-3">
          <h2 class="text-sm font-semibold text-base-content">Halaman <span class="text-base-content/55 font-normal">({{ pages.length }})</span></h2>
          <input v-model="search" placeholder="Cari judul / slug…" class="input text-sm w-56" />
        </div>
        <div v-if="filteredPages.length === 0" class="text-center py-10 text-base-content/55 text-sm">Belum ada halaman.</div>
        <div v-else class="space-y-2">
          <div v-for="p in filteredPages" :key="p._id"
               class="group flex flex-wrap items-center gap-3 px-3 py-2.5 rounded-lg border border-base-300/40 bg-base-300/20 hover:border-primary transition-colors">
            <button class="flex-1 min-w-0 text-left" @click="editPage(p)">
              <div class="flex items-center gap-2">
                <span class="text-sm font-medium text-base-content truncate">{{ p.title }}</span>
                <span class="badge" :class="statusClass(p.status)">{{ p.status }}</span>
              </div>
              <div class="text-[11px] text-base-content/55 font-mono truncate">/{{ p.slug }} · v{{ p.version }}</div>
            </button>
            <span class="text-[11px] text-base-content/55 hidden sm:block">{{ formatDate(p.updated_at) }}</span>
            <div class="flex gap-1 opacity-60 group-hover:opacity-100 transition-opacity">
              <button class="p-1.5 rounded hover:bg-base-300/20 text-base-content/70 hover:text-primary" title="Preview" @click="preview(p)"><Eye :size="14" /></button>
              <button class="p-1.5 rounded hover:bg-base-300/20 text-base-content/70 hover:text-success" title="Publish" v-if="p.status !== 'published'" @click="setStatus(p, 'published')"><Send :size="14" /></button>
              <button class="p-1.5 rounded hover:bg-base-300/20 text-base-content/70 hover:text-warning" title="Unpublish" v-else @click="setStatus(p, 'draft')"><Undo2 :size="14" /></button>
              <button class="p-1.5 rounded hover:bg-base-300/20 text-base-content/70 hover:text-error" title="Hapus" @click="removePage(p)"><Trash2 :size="14" /></button>
            </div>
          </div>
        </div>
      </div>

      <!-- Editor -->
      <div v-if="form" class="grid lg:grid-cols-[minmax(0,1fr)_320px] gap-4 items-start">
        <!-- Canvas -->
        <div class="space-y-4">
          <div class="card">
            <div class="flex items-center justify-between mb-3">
              <h2 class="text-sm font-semibold text-base-content">{{ form._id ? 'Edit Halaman' : 'Halaman Baru' }}</h2>
              <div class="flex gap-2">
                <button class="btn btn-ghost btn-sm" @click="cancelEdit">Batal</button>
                <button class="btn btn-sm flex items-center gap-1.5" @click="save" :disabled="busy"><Save :size="13" /> Simpan Draft</button>
              </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
              <div>
                <label class="section-label">Judul</label>
                <input v-model="form.title" class="input text-sm" placeholder="Judul halaman" @input="syncSlug" />
              </div>
              <div>
                <label class="section-label">Slug</label>
                <input v-model="form.slug" class="input text-sm font-mono" placeholder="slug-halaman" />
              </div>
              <div>
                <label class="section-label">Status</label>
                <select v-model="form.status" class="input text-sm">
                  <option value="draft">draft</option>
                  <option value="scheduled">scheduled</option>
                  <option value="published">published</option>
                  <option value="archived">archived</option>
                </select>
              </div>
              <div>
                <label class="section-label">Template</label>
                <select v-model="form.template" class="input text-sm">
                  <option v-for="t in templates" :key="t._id" :value="t.name">{{ t.label }}</option>
                </select>
              </div>
              <div>
                <label class="section-label">Locale</label>
                <input v-model="form.locale" class="input text-sm" />
              </div>
              <div>
                <label class="section-label">Site</label>
                <input v-model="form.site" class="input text-sm" />
              </div>
            </div>
          </div>

          <!-- Block canvas -->
          <div class="card">
            <div class="flex items-center justify-between mb-3">
              <h2 class="text-sm font-semibold text-base-content">Blok Konten <span class="text-base-content/55 font-normal">({{ form.blocks.length }})</span></h2>
              <span class="text-[11px] text-base-content/55">Klik blok untuk mengedit properti</span>
            </div>
            <div v-if="form.blocks.length === 0" class="rounded-lg border border-dashed border-base-300/40 py-10 text-center text-base-content/55 text-sm">
              Belum ada blok. Tambahkan dari panel kanan.
            </div>
            <div class="space-y-2">
              <div v-for="(b, i) in form.blocks" :key="b._id || i"
                   class="rounded-lg border px-3 py-2.5 cursor-pointer transition-colors"
                   :class="selectedBlock === i ? 'border-primary bg-primary/[0.06]' : 'border-base-300/40 bg-base-300/20 hover:border-base-300/60'"
                   @click="selectedBlock = i">
                <div class="flex items-center gap-2">
                  <span class="text-[10px] font-mono text-base-content/50 w-5">{{ i + 1 }}</span>
                  <component :is="iconFor(componentById(b.type)?.icon)" :size="14" class="text-primary" />
                  <span class="text-sm font-medium text-base-content">{{ componentById(b.type)?.label || b.type }}</span>
                  <span class="badge badge-outline text-[10px]">{{ b.type }}</span>
                  <div class="ml-auto flex gap-0.5" @click.stop>
                    <button class="p-1 rounded hover:bg-base-300/20 text-base-content/55 hover:text-base-content" :disabled="i===0" @click="moveBlock(i,-1)" title="Naik"><ArrowUp :size="13" /></button>
                    <button class="p-1 rounded hover:bg-base-300/20 text-base-content/55 hover:text-base-content" :disabled="i===form.blocks.length-1" @click="moveBlock(i,1)" title="Turun"><ArrowDown :size="13" /></button>
                    <button class="p-1 rounded hover:bg-base-300/20 text-base-content/55 hover:text-base-content" @click="duplicateBlock(i)" title="Duplikat"><Copy :size="13" /></button>
                    <button class="p-1 rounded hover:bg-error hover:text-error" @click="removeBlock(i)" title="Hapus"><Trash2 :size="13" /></button>
                  </div>
                </div>
                <div class="mt-1.5 text-[11px] text-base-content/55 truncate pl-7">{{ blockSummary(b) }}</div>
              </div>
            </div>
          </div>

          <!-- Inspector -->
          <div v-if="selectedBlockData" class="card">
            <div class="flex items-center justify-between mb-3">
              <h2 class="text-sm font-semibold text-base-content">Properti: {{ componentById(selectedBlockData.type)?.label || selectedBlockData.type }}</h2>
              <button class="text-[11px] text-base-content/55 hover:text-base-content" @click="selectedBlock = -1">Tutup</button>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
              <div v-for="(def, key) in (componentById(selectedBlockData.type)?.schema || {})" :key="key">
                <label class="section-label">{{ def.label || key }}</label>
                <select v-if="def.type === 'enum'" v-model="selectedBlockData.props[key]" class="input text-sm">
                  <option v-for="o in (def.options || [])" :key="o" :value="o">{{ o }}</option>
                </select>
                <input v-else-if="def.type === 'bool' || def.type === 'boolean'" type="checkbox" v-model="selectedBlockData.props[key]" class="rounded" />
                <textarea v-else-if="def.type === 'text'" v-model="selectedBlockData.props[key]" class="input text-sm" :rows="def.rows || 4"></textarea>
                <input v-else v-model="selectedBlockData.props[key]" class="input text-sm" :type="def.type === 'int' ? 'number' : 'text'" />
              </div>
            </div>
          </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-4">
          <div class="card">
            <h2 class="text-sm font-semibold text-base-content mb-2">Tambah Blok</h2>
            <div class="space-y-1.5">
              <button v-for="c in enabledComponents" :key="c._id"
                      class="w-full flex items-center gap-2 px-2.5 py-2 rounded-lg border border-base-300/40 bg-base-300/20 hover:border-primary hover:bg-primary/[0.06] text-left transition-colors"
                      @click="addBlock(c)">
                <component :is="iconFor(c.icon)" :size="14" class="text-primary" />
                <span class="text-sm text-base-content">{{ c.label }}</span>
                <span class="ml-auto text-[10px] text-base-content/50">{{ c.category }}</span>
              </button>
            </div>
          </div>

          <div class="card">
            <h2 class="text-sm font-semibold text-base-content mb-2">SEO</h2>
            <div class="space-y-2">
              <div>
                <label class="section-label">Meta title</label>
                <input v-model="form.seo.title" class="input text-sm" />
              </div>
              <div>
                <label class="section-label">Meta description</label>
                <textarea v-model="form.seo.description" class="input text-sm" rows="3"></textarea>
              </div>
            </div>
          </div>

          <div class="card" v-if="form._id">
            <h2 class="text-sm font-semibold text-base-content mb-2">Publish & Version</h2>
            <div class="space-y-2">
              <button v-if="form.status !== 'published'" class="btn w-full flex items-center justify-center gap-2" @click="setStatus(form, 'published')">
                <Send :size="14" /> Publish
              </button>
              <button v-else class="btn-ghost w-full" @click="setStatus(form, 'draft')">Unpublish</button>
              <button class="btn-ghost w-full flex items-center justify-center gap-2" @click="preview(form)"><Eye :size="14" /> Preview</button>
            </div>
            <div class="mt-3 pt-3 border-t border-base-300/40">
              <div class="flex items-center justify-between cursor-pointer" @click="showVersions = !showVersions">
                <span class="text-xs text-base-content/70">Riwayat versi</span>
                <ChevronDown :size="13" class="text-base-content/55" :class="{ 'rotate-180': showVersions }" />
              </div>
              <div v-if="showVersions" class="mt-2 space-y-1 max-h-52 overflow-y-auto">
                <div v-for="v in versions" :key="v._id" class="flex items-center justify-between text-[11px] px-2 py-1.5 rounded bg-base-300/20">
                  <span class="text-base-content/70">v{{ v.version }} · {{ formatDate(v.created_at) }}</span>
                  <button class="text-primary hover:text-primary" @click="restore(v)">Pulihkan</button>
                </div>
                <div v-if="versions.length===0" class="text-[11px] text-base-content/50">Belum ada riwayat.</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import {
  LayoutTemplate, Download, RefreshCw, Plus, Eye, Send, Undo2, Trash2, Save,
  ArrowUp, ArrowDown, Copy, ChevronDown,
  PanelsTopLeft, TextQuote, Image as ImageIcon, LayoutGrid, Code2, Box
} from '@lucide/vue'
import { useToast } from '@/composables/useToast'
import { confirm as confirmDialog } from '@/composables/useConfirm'

const toast = useToast()
const busy = ref(false)
const installed = ref(false)
const pages = ref([])
const components = ref([])
const templates = ref([])
const search = ref('')
const form = ref(null)
const selectedBlock = ref(-1)
const showVersions = ref(false)
const versions = ref([])

const filteredPages = computed(() => {
  const q = search.value.trim().toLowerCase()
  if (!q) return pages.value
  return pages.value.filter(p => (p.title || '').toLowerCase().includes(q) || (p.slug || '').toLowerCase().includes(q))
})
const enabledComponents = computed(() => components.value.filter(c => c.enabled !== false))
const selectedBlockData = computed(() => selectedBlock.value >= 0 ? form.value?.blocks?.[selectedBlock.value] : null)

function componentById(type) { return components.value.find(c => c.name === type || c._id === type) }
function iconFor(name) {
  return ({ PanelsTopLeft, TextQuote, Image: ImageIcon, LayoutGrid, Code2 })[name] || Box
}
function statusClass(s) {
  return ({
    published: 'badge badge-success', draft: 'badge badge-warning',
    scheduled: 'badge badge-info', archived: 'badge badge-ghost'
  })[s] || 'badge badge-ghost'
}
function formatDate(v) {
  if (!v) return '—'
  const d = new Date(v)
  return isNaN(d.getTime()) ? String(v).slice(0, 16) : d.toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' })
}
function blockSummary(b) {
  const props = b.props || {}
  return Object.entries(props).slice(0, 3).map(([k, v]) => `${k}: ${typeof v === 'object' ? JSON.stringify(v).slice(0, 30) : String(v).slice(0, 30)}`).join(' · ') || '—'
}

async function loadAll() {
  busy.value = true
  try {
    const st = await axios.get('/content/status')
    installed.value = st.data.installed
    if (installed.value) {
      const [p, c, t] = await Promise.all([
        axios.get('/content/pages?limit=100'),
        axios.get('/content/components?limit=100'),
        axios.get('/content/templates?limit=100'),
      ])
      pages.value = p.data.data || []
      components.value = c.data.data || []
      templates.value = t.data.data || []
    }
  } catch (e) { toast.error('Gagal memuat content studio') }
  finally { busy.value = false }
}

async function installCms() {
  busy.value = true
  try {
    await axios.post('/content/install')
    toast.success('CMS berhasil diinstall')
    await loadAll()
  } catch (e) { toast.error(e.response?.data?.message || 'Gagal install CMS') }
  finally { busy.value = false }
}

function newPage() {
  form.value = {
    title: '', slug: '', status: 'draft', template: 'default',
    locale: 'id', site: 'default', seo: { title: '', description: '' }, blocks: []
  }
  selectedBlock.value = -1
  versions.value = []
}
function editPage(p) {
  form.value = JSON.parse(JSON.stringify(p))
  form.value.seo = form.value.seo || { title: '', description: '' }
  form.value.blocks = (form.value.blocks || []).map(b => ({ ...b, props: b.props || {} }))
  selectedBlock.value = -1
  versions.value = []
  loadVersions()
}
function cancelEdit() { form.value = null; selectedBlock.value = -1 }

let slugTouched = false
function syncSlug() {
  if (form.value?._id || slugTouched) return
  const s = (form.value.title || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')
  form.value.slug = s
}

function addBlock(c) {
  const schema = c.schema || {}
  const props = {}
  for (const [k, def] of Object.entries(schema)) props[k] = def.default ?? (def.type === 'bool' ? false : '')
  form.value.blocks.push({
    _id: Math.random().toString(16).slice(2),
    type: c.name,
    props: Object.keys(props).length ? props : { ...(c.default_props || {}) }
  })
  selectedBlock.value = form.value.blocks.length - 1
}
function moveBlock(i, dir) {
  const j = i + dir
  if (j < 0 || j >= form.value.blocks.length) return
  const arr = form.value.blocks
  ;[arr[i], arr[j]] = [arr[j], arr[i]]
  selectedBlock.value = j
}
function duplicateBlock(i) {
  const copy = JSON.parse(JSON.stringify(form.value.blocks[i]))
  copy._id = Math.random().toString(16).slice(2)
  form.value.blocks.splice(i + 1, 0, copy)
  selectedBlock.value = i + 1
}
function removeBlock(i) {
  form.value.blocks.splice(i, 1)
  selectedBlock.value = -1
}

async function save() {
  if (!form.value.title?.trim()) { toast.error('Judul wajib diisi'); return }
  busy.value = true
  try {
    const r = await axios.post('/content/pages', form.value)
    form.value = r.data.page
    toast.success('Halaman disimpan')
    await loadAll()
  } catch (e) { toast.error(e.response?.data?.message || 'Gagal menyimpan') }
  finally { busy.value = false }
}

async function setStatus(p, status) {
  if (!p._id) return
  try {
    await axios.post(`/content/pages/${p._id}/${status === 'published' ? 'publish' : 'unpublish'}`)
    toast.success(status === 'published' ? 'Halaman dipublish' : 'Halaman jadi draft')
    if (form.value?._id === p._id) form.value.status = status
    await loadAll()
  } catch (e) { toast.error(e.response?.data?.message || 'Gagal mengubah status') }
}

async function removePage(p) {
  if (!(await confirmDialog({ title: 'Hapus halaman', message: `Hapus halaman "${p.title}"?`, danger: true }))) return
  try {
    await axios.delete(`/content/pages/${p._id}`)
    toast.success('Halaman dihapus')
    if (form.value?._id === p._id) cancelEdit()
    await loadAll()
  } catch (e) { toast.error('Gagal menghapus') }
}

async function preview(p) {
  try {
    const r = await axios.post(`/content/pages/${p._id}/preview-token`, { ttl: 3600 })
    window.open(r.data.url, '_blank')
  } catch (e) { toast.error('Gagal membuat preview') }
}

async function loadVersions() {
  if (!form.value?._id) return
  try {
    const r = await axios.get(`/content/pages/${form.value._id}/versions`)
    versions.value = r.data.data || []
  } catch (e) { versions.value = [] }
}

async function restore(v) {
  try {
    const r = await axios.post(`/content/pages/${form.value._id}/restore`, { version: v.version })
    form.value = r.data.page
    toast.success(`Versi ${v.version} dipulihkan`)
    await loadAll()
    await loadVersions()
  } catch (e) { toast.error(e.response?.data?.message || 'Gagal memulihkan') }
}

onMounted(loadAll)
</script>

<template>
  <div class="space-y-5">
    <!-- Header -->
    <section class="hero bg-base-200 rounded-box border border-base-300 py-6">
      <div class="hero-content w-full max-w-none px-6 flex-col lg:flex-row lg:justify-between gap-4">
        <div class="flex items-center gap-4">
          <div class="grid size-11 place-items-center rounded-box bg-primary text-primary-content"><LayoutTemplate class="size-5" /></div>
          <div>
            <h1 class="text-2xl font-bold">Content Studio</h1>
            <p class="text-sm text-base-content/60">Halaman, blok, dan publishing dalam satu tempat</p>
          </div>
        </div>
        <div class="flex flex-wrap gap-2">
          <button v-if="!installed" class="btn btn-primary" @click="installCms" :disabled="busy"><Download class="size-4" /> Install CMS</button>
          <button class="btn btn-ghost" @click="loadAll" :disabled="busy"><RefreshCw class="size-4" :class="{'animate-spin':busy}" /> Refresh</button>
          <button v-if="installed" class="btn btn-primary" @click="newPage"><Plus class="size-4" /> Halaman Baru</button>
        </div>
      </div>
    </section>

    <div v-if="!installed" role="alert" class="alert alert-warning">
      <LayoutTemplate class="size-5" />
      <span>CMS belum diinisialisasi. Klik <b>Install CMS</b> untuk membuat 12 koleksi konten.</span>
    </div>

    <template v-else>
      <!-- Tabs -->
      <div role="tablist" class="tabs tabs-box bg-base-200 border border-base-300 w-fit">
        <button role="tab" class="tab" :class="{'tab-active':tab==='pages'}" @click="tab='pages'">Halaman</button>
        <button role="tab" class="tab" :class="{'tab-active':tab==='components'}" @click="tab='components'">Komponen</button>
        <button role="tab" class="tab" :class="{'tab-active':tab==='templates'}" @click="tab='templates'">Template</button>
      </div>

      <!-- Pages -->
      <div v-if="tab==='pages'" class="space-y-5">
        <section class="card card-border bg-base-200">
          <div class="card-body">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <h2 class="card-title text-base">Daftar Halaman <span class="badge badge-ghost">{{ pages.length }}</span></h2>
              <label class="input input-sm w-56"><Search class="size-3.5 opacity-60" /><input v-model="search" placeholder="Cari judul / slug…" /></label>
            </div>
            <div class="overflow-x-auto rounded-box border border-base-300">
              <table class="table table-zebra table-sm">
                <thead><tr><th>Judul</th><th>Slug</th><th>Status</th><th>Versi</th><th>Update</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                  <tr v-for="p in filteredPages" :key="p._id" class="hover">
                    <td><button class="link link-hover font-medium" @click="editPage(p)">{{ p.title }}</button></td>
                    <td class="font-mono text-xs text-base-content/60">/{{ p.slug }}</td>
                    <td><span class="badge badge-sm" :class="statusClass(p.status)">{{ p.status }}</span></td>
                    <td class="text-xs">v{{ p.version }}</td>
                    <td class="text-xs text-base-content/60">{{ formatDate(p.updated_at) }}</td>
                    <td>
                      <div class="join justify-end">
                        <button class="btn btn-ghost btn-xs join-item" title="Edit" @click="editPage(p)"><Pencil class="size-3.5" /></button>
                        <button class="btn btn-ghost btn-xs join-item" title="Preview" @click="preview(p)"><Eye class="size-3.5" /></button>
                        <button v-if="p.status!=='published'" class="btn btn-ghost btn-xs join-item text-success" title="Publish" @click="setStatus(p,'published')"><Send class="size-3.5" /></button>
                        <button v-else class="btn btn-ghost btn-xs join-item text-warning" title="Unpublish" @click="setStatus(p,'draft')"><Undo2 class="size-3.5" /></button>
                        <button class="btn btn-ghost btn-xs join-item text-error" title="Hapus" @click="removePage(p)"><Trash2 class="size-3.5" /></button>
                      </div>
                    </td>
                  </tr>
                  <tr v-if="!filteredPages.length"><td colspan="6" class="text-center text-base-content/60 py-8">Belum ada halaman.</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- Editor -->
        <div v-if="form" class="grid lg:grid-cols-[minmax(0,1fr)_320px] gap-4 items-start">
          <div class="space-y-4">
            <section class="card card-border bg-base-200">
              <div class="card-body">
                <div class="flex items-center justify-between">
                  <h2 class="card-title text-base">{{ form._id ? 'Edit Halaman' : 'Halaman Baru' }}</h2>
                  <div class="card-actions"><button class="btn btn-ghost btn-sm" @click="cancelEdit">Batal</button><button class="btn btn-primary btn-sm" @click="save" :disabled="busy"><Save class="size-3.5" /> Simpan</button></div>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                  <fieldset class="fieldset"><legend class="fieldset-legend">Judul</legend><input class="input w-full" v-model="form.title" @input="syncSlug" /></fieldset>
                  <fieldset class="fieldset"><legend class="fieldset-legend">Slug</legend><input class="input w-full font-mono" v-model="form.slug" /></fieldset>
                  <fieldset class="fieldset"><legend class="fieldset-legend">Status</legend><select class="select w-full" v-model="form.status"><option v-for="o in ['draft','scheduled','published','archived']" :key="o">{{ o }}</option></select></fieldset>
                  <fieldset class="fieldset"><legend class="fieldset-legend">Template</legend><select class="select w-full" v-model="form.template"><option v-for="t in templates" :key="t._id" :value="t.name">{{ t.label }}</option></select></fieldset>
                  <fieldset class="fieldset"><legend class="fieldset-legend">Locale</legend><input class="input w-full" v-model="form.locale" /></fieldset>
                  <fieldset class="fieldset"><legend class="fieldset-legend">Site</legend><input class="input w-full" v-model="form.site" /></fieldset>
                </div>
              </div>
            </section>

            <section class="card card-border bg-base-200">
              <div class="card-body">
                <h2 class="card-title text-base">Blok Konten <span class="badge badge-ghost badge-sm">{{ form.blocks.length }}</span></h2>
                <div v-if="!form.blocks.length" class="text-center py-10 text-base-content/60">Belum ada blok. Tambahkan dari panel kanan.</div>
                <div class="space-y-2">
                  <div v-for="(b,i) in form.blocks" :key="b._id||i" class="collapse collapse-arrow bg-base-100 border border-base-300" :class="selectedBlock===i?'border-primary':''" @click="selectedBlock=i">
                    <input type="checkbox" :checked="selectedBlock===i" />
                    <div class="collapse-title text-sm flex items-center gap-2">
                      <component :is="iconFor(componentById(b.type)?.icon)" class="size-4 text-primary" />
                      <span>{{ componentById(b.type)?.label || b.type }}</span>
                      <span class="badge badge-ghost badge-xs ml-auto">{{ b.type }}</span>
                    </div>
                    <div class="collapse-content grid sm:grid-cols-2 gap-3" @click.stop>
                      <fieldset v-for="(def,key) in (componentById(b.type)?.schema || {})" :key="key" class="fieldset">
                        <legend class="fieldset-legend">{{ def.label || key }}</legend>
                        <select v-if="def.type==='enum'" class="select w-full" v-model="b.props[key]"><option v-for="o in (def.options||[])" :key="o">{{ o }}</option></select>
                        <input v-else-if="def.type==='bool'" type="checkbox" class="toggle toggle-primary" v-model="b.props[key]" />
                        <textarea v-else-if="def.type==='text'" class="textarea w-full" rows="3" v-model="b.props[key]"></textarea>
                        <input v-else class="input w-full" v-model="b.props[key]" />
                      </fieldset>
                      <div class="sm:col-span-2 join justify-end">
                        <button class="btn btn-ghost btn-xs join-item" :disabled="i===0" @click="moveBlock(i,-1)"><ArrowUp class="size-3" /></button>
                        <button class="btn btn-ghost btn-xs join-item" :disabled="i===form.blocks.length-1" @click="moveBlock(i,1)"><ArrowDown class="size-3" /></button>
                        <button class="btn btn-ghost btn-xs join-item" @click="duplicateBlock(i)"><Copy class="size-3" /></button>
                        <button class="btn btn-ghost btn-xs join-item text-error" @click="removeBlock(i)"><Trash2 class="size-3" /></button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </section>
          </div>

          <aside class="space-y-4">
            <section class="card card-border bg-base-200">
              <div class="card-body">
                <h2 class="card-title text-base">Tambah Blok</h2>
                <ul class="menu w-full">
                  <li v-for="c in enabledComponents" :key="c._id"><button @click="addBlock(c)"><component :is="iconFor(c.icon)" class="size-4 text-primary" />{{ c.label }}<span class="badge badge-ghost badge-xs ml-auto">{{ c.category }}</span></button></li>
                </ul>
              </div>
            </section>
            <section class="card card-border bg-base-200">
              <div class="card-body">
                <h2 class="card-title text-base">SEO</h2>
                <fieldset class="fieldset"><legend class="fieldset-legend">Meta title</legend><input class="input w-full" v-model="form.seo.title" /></fieldset>
                <fieldset class="fieldset"><legend class="fieldset-legend">Deskripsi</legend><textarea class="textarea w-full" rows="3" v-model="form.seo.description"></textarea></fieldset>
              </div>
            </section>
            <section v-if="form._id" class="card card-border bg-base-200">
              <div class="card-body">
                <h2 class="card-title text-base">Publish</h2>
                <button v-if="form.status!=='published'" class="btn btn-primary btn-block btn-sm" @click="setStatus(form,'published')"><Send class="size-4" /> Publish</button>
                <button v-else class="btn btn-ghost btn-block btn-sm" @click="setStatus(form,'draft')">Unpublish</button>
                <button class="btn btn-ghost btn-block btn-sm" @click="preview(form)"><Eye class="size-4" /> Preview</button>
                <div class="divider text-xs">Versi</div>
                <ul class="menu w-full max-h-52 overflow-auto">
                  <li v-for="v in versions" :key="v._id"><button @click="restore(v)"><span class="font-mono text-xs">v{{ v.version }}</span><span class="text-base-content/60 text-xs ml-auto">{{ formatDate(v.created_at) }}</span></button></li>
                  <li v-if="!versions.length"><span class="text-base-content/50 text-xs">Belum ada riwayat.</span></li>
                </ul>
              </div>
            </section>
          </aside>
        </div>
      </div>

      <!-- Components -->
      <section v-else-if="tab==='components'" class="card card-border bg-base-200">
        <div class="card-body">
          <h2 class="card-title text-base">Component Registry <span class="badge badge-ghost">{{ components.length }}</span></h2>
          <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <div v-for="c in components" :key="c._id" class="card card-border bg-base-100">
              <div class="card-body">
                <h3 class="card-title text-sm"><component :is="iconFor(c.icon)" class="size-4 text-primary" />{{ c.label }}</h3>
                <p class="text-xs text-base-content/60">{{ c.category }} · {{ c.name }}</p>
                <div class="card-actions"><span class="badge badge-success badge-sm" v-if="c.enabled">aktif</span><span class="badge badge-ghost badge-sm" v-else>nonaktif</span></div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Templates -->
      <section v-else class="card card-border bg-base-200">
        <div class="card-body">
          <h2 class="card-title text-base">Templates <span class="badge badge-ghost">{{ templates.length }}</span></h2>
          <div class="grid sm:grid-cols-2 gap-3">
            <div v-for="t in templates" :key="t._id" class="card card-border bg-base-100">
              <div class="card-body"><h3 class="card-title text-sm">{{ t.label }}</h3><p class="text-xs text-base-content/60">{{ t.name }} · {{ t.layout }}</p></div>
            </div>
          </div>
        </div>
      </section>
    </template>
  </div>
</template>

  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import {
  LayoutTemplate, Download, RefreshCw, Plus, Eye, Send, Undo2, Trash2, Save,
  ArrowUp, ArrowDown, Copy, ChevronDown, Search, Pencil,
  PanelsTopLeft, TextQuote, Image as ImageIcon, LayoutGrid, Code2, Box
} from '@lucide/vue'
import { useToast } from '@/composables/useToast'
import { confirm as confirmDialog } from '@/composables/useConfirm'

const toast = useToast()
const tab = ref('pages')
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
    published: 'badge-success', draft: 'badge-warning',
    scheduled: 'badge-info', archived: 'badge-ghost'
  })[s] || 'badge-ghost'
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

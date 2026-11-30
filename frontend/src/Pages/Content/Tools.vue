<template>
  <div class="space-y-5 animate-fade-in">
    <div class="flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500/15 to-blue-600/10 border border-sky-500/20 grid place-items-center">
        <Wrench class="w-5 h-5 text-accent" />
      </div>
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Content Tools</h1>
        <p class="text-base-content/55 text-sm mt-0.5">Webhook, import/export, trash, dan riwayat revisi lintas koleksi</p>
      </div>
    </div>

    <div class="flex gap-1 border-b border-base-300/40 pb-2">
      <button v-for="t in tabs" :key="t.key" class="px-3 py-1.5 rounded-lg text-sm transition-colors"
              :class="tab===t.key ? 'bg-primary text-indigo-200 border border-primary' : 'text-base-content/55 hover:text-base-content'"
              @click="tab=t.key">{{ t.label }}</button>
    </div>

    <!-- Webhooks -->
    <div v-if="tab==='webhooks'" class="card">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-semibold text-base-content">Webhook</h2>
        <button class="btn-sm flex items-center gap-1.5" @click="saveHook"><Plus :size="13" /> Tambah</button>
      </div>
      <div class="grid lg:grid-cols-[minmax(0,1fr)_300px] gap-4">
        <div class="space-y-2">
          <div v-for="h in hooks" :key="h._id" class="flex items-center gap-3 px-3 py-2.5 rounded-lg border border-base-300/40 bg-base-300/20">
            <span class="w-2 h-2 rounded-full" :class="h.active ? 'bg-success' : 'bg-slate-600'"></span>
            <div class="min-w-0 flex-1">
              <div class="text-sm text-base-content truncate">{{ h.name }}</div>
              <div class="text-[11px] text-base-content/55 truncate font-mono">{{ h.url }}</div>
              <div class="text-[10px] text-base-content/50">{{ (h.events || []).join(', ') || '*' }}</div>
            </div>
            <button class="text-[11px] text-primary hover:text-primary" @click="testHook(h)">Test</button>
            <button class="text-[11px] text-error hover:text-error" @click="deleteHook(h)">Hapus</button>
          </div>
          <div v-if="hooks.length===0" class="text-center py-10 text-base-content/55 text-sm">Belum ada webhook.</div>
        </div>
        <div class="space-y-2 rounded-lg border border-base-300/40 bg-base-300/20 p-3">
          <div><label class="section-label">Nama</label><input v-model="hookForm.name" class="input text-sm" /></div>
          <div><label class="section-label">URL</label><input v-model="hookForm.url" class="input text-sm" placeholder="https://…" /></div>
          <div><label class="section-label">Events (koma)</label><input v-model="hookEvents" class="input text-sm" placeholder="content.page.published, form.submitted" /></div>
          <div><label class="section-label">Secret (opsional)</label><input v-model="hookForm.secret" class="input text-sm" /></div>
          <label class="flex items-center gap-2 text-xs text-base-content/70 cursor-pointer"><input type="checkbox" v-model="hookForm.active" class="rounded" /> Aktif</label>
        </div>
      </div>
    </div>

    <!-- Import / Export -->
    <div v-else-if="tab==='import'" class="grid lg:grid-cols-2 gap-4">
      <div class="card">
        <h2 class="text-sm font-semibold text-base-content mb-3">Export</h2>
        <div class="space-y-2">
          <div><label class="section-label">Database</label><select v-model="dbName" class="input text-sm"><option v-for="d in dbs" :key="d" :value="d">{{ d }}</option></select></div>
          <div><label class="section-label">Collection</label><select v-model="colName" class="input text-sm"><option v-for="c in collections" :key="c" :value="c">{{ c }}</option></select></div>
          <button class="btn-sm flex items-center gap-1.5" @click="doExport"><Download :size="13" /> Download JSON</button>
          <textarea v-if="exportJson" v-model="exportJson" class="input text-xs font-mono mt-2" rows="10" readonly></textarea>
        </div>
      </div>
      <div class="card">
        <h2 class="text-sm font-semibold text-base-content mb-3">Import</h2>
        <div class="space-y-2">
          <div><label class="section-label">Database</label><select v-model="impDb" class="input text-sm"><option v-for="d in dbs" :key="d" :value="d">{{ d }}</option></select></div>
          <div><label class="section-label">Collection</label><input v-model="impCol" class="input text-sm" placeholder="posts" /></div>
          <div><label class="section-label">JSON (array dokumen)</label><textarea v-model="impJson" class="input text-xs font-mono" rows="8" placeholder='[{"title":"Contoh"}]'></textarea></div>
          <label class="flex items-center gap-2 text-xs text-base-content/70 cursor-pointer"><input type="checkbox" v-model="impReplace" class="rounded" /> Timpa data lama</label>
          <button class="btn btn-sm flex items-center gap-1.5" @click="doImport"><Upload :size="13" /> Import</button>
        </div>
      </div>
    </div>

    <!-- Trash -->
    <div v-else-if="tab==='trash'" class="card">
      <div class="flex flex-wrap items-center gap-2 mb-3">
        <h2 class="text-sm font-semibold text-base-content mr-auto">Trash</h2>
        <select v-model="dbName" class="input text-sm w-36"><option v-for="d in dbs" :key="d" :value="d">{{ d }}</option></select>
        <select v-model="colName" class="input text-sm w-40"><option v-for="c in collections" :key="c" :value="c">{{ c }}</option></select>
        <button class="btn-ghost-sm" @click="loadTrash">Muat</button>
      </div>
      <div v-if="trash.length===0" class="text-center py-10 text-base-content/55 text-sm">Tidak ada dokumen terhapus.</div>
      <div v-for="d in trash" :key="d._id" class="flex items-center gap-3 px-3 py-2 rounded-lg border border-base-300/40 bg-base-300/20 mb-1.5">
        <span class="text-sm text-base-content flex-1 truncate">{{ d.title || d.name || d._id }}</span>
        <span class="text-[10px] text-base-content/55">{{ d.deleted_at || '' }}</span>
        <button class="text-[11px] text-success hover:text-emerald-200" @click="restoreTrash(d)">Pulihkan</button>
        <button class="text-[11px] text-error hover:text-error" @click="forceDelete(d)">Hapus permanen</button>
      </div>
    </div>

    <!-- Revisions -->
    <div v-else class="card">
      <div class="flex flex-wrap items-center gap-2 mb-3">
        <h2 class="text-sm font-semibold text-base-content mr-auto">Revisi</h2>
        <select v-model="dbName" class="input text-sm w-36"><option v-for="d in dbs" :key="d" :value="d">{{ d }}</option></select>
        <select v-model="colName" class="input text-sm w-40"><option v-for="c in collections" :key="c" :value="c">{{ c }}</option></select>
        <input v-model="docId" class="input text-sm w-52" placeholder="document _id" />
        <button class="btn btn-ghost btn-sm" @click="loadRevisions">Muat</button>
      </div>
      <div v-for="r in revisions" :key="r._id" class="flex items-center gap-3 px-3 py-2 rounded-lg border border-base-300/40 bg-base-300/20 mb-1.5">
        <span class="text-xs font-mono text-primary">v{{ r.revision }}</span>
        <span class="badge text-[10px]">{{ r.action }}</span>
        <span class="text-[11px] text-base-content/55 flex-1">{{ r.note || '—' }} · {{ r.created_at }}</span>
        <button class="text-[11px] text-success hover:text-emerald-200" @click="restoreRevision(r)">Pulihkan</button>
      </div>
      <div v-if="revisions.length===0" class="text-center py-10 text-base-content/55 text-sm">Belum ada revisi untuk dokumen ini.</div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import axios from 'axios'
import { Wrench, Plus, Download, Upload } from '@lucide/vue'
import { useToast } from '@/composables/useToast'
import { confirm as confirmDialog } from '@/composables/useConfirm'

const toast = useToast()
const tabs = [
  { key: 'webhooks', label: 'Webhook' },
  { key: 'import', label: 'Import / Export' },
  { key: 'trash', label: 'Trash' },
  { key: 'revisions', label: 'Revisi' },
]
const tab = ref('webhooks')

const dbs = ref([])
const dbName = ref('cms')
const collections = ref([])
const colName = ref('pages')
const exportJson = ref('')
const impDb = ref('cms')
const impCol = ref('pages')
const impJson = ref('')
const impReplace = ref(false)
const docId = ref('')
const trash = ref([])
const revisions = ref([])
const hooks = ref([])
const hookForm = ref({ name: '', url: '', secret: '', active: true })
const hookEvents = ref('content.page.published, form.submitted')

async function loadDbs() {
  try {
    const r = await axios.get('/databases')
    dbs.value = r.data.data || []
    if (dbs.value.length && !dbs.value.includes(dbName.value)) dbName.value = dbs.value[0]
    if (dbs.value.length && !dbs.value.includes(impDb.value)) impDb.value = dbs.value[0]
  } catch (e) {}
}
async function loadCollections() {
  if (!dbName.value) return
  try {
    const r = await axios.get(`/databases/${dbName.value}/collections`)
    collections.value = r.data.data || []
    if (collections.value.length && !collections.value.includes(colName.value)) colName.value = collections.value[0]
  } catch (e) { collections.value = [] }
}
async function loadHooks() {
  try {
    const r = await axios.get('/content/webhooks?limit=100')
    hooks.value = r.data.data || []
  } catch (e) {}
}
watch(dbName, loadCollections)
watch(tab, (v) => { if (v === 'webhooks') loadHooks() })

async function saveHook() {
  if (!hookForm.value.name || !hookForm.value.url) { toast.error('Nama dan URL wajib'); return }
  try {
    const events = hookEvents.value.split(',').map(s => s.trim()).filter(Boolean)
    await axios.post('/content/webhooks', { ...hookForm.value, events, created_at: new Date().toISOString() })
    toast.success('Webhook disimpan')
    hookForm.value = { name: '', url: '', secret: '', active: true }
    await loadHooks()
  } catch (e) { toast.error('Gagal menyimpan webhook') }
}
async function testHook(h) {
  try {
    const r = await axios.post('/content/webhooks/test', { event: h.events?.[0] || 'test' })
    toast.info(`${r.data.delivered} webhook dipanggil`)
  } catch (e) { toast.error('Gagal test') }
}
async function deleteHook(h) {
  if (!(await confirmDialog({ title: 'Hapus webhook', message: `Hapus "${h.name}"?`, danger: true }))) return
  try { await axios.delete(`/content/webhooks/${h._id}`); await loadHooks() }
  catch (e) { toast.error('Gagal menghapus') }
}

async function doExport() {
  try {
    const r = await axios.get(`/content/export/${colName.value}?db=${encodeURIComponent(dbName.value)}`)
    exportJson.value = JSON.stringify(r.data, null, 2)
    const blob = new Blob([exportJson.value], { type: 'application/json' })
    const a = document.createElement('a')
    a.href = URL.createObjectURL(blob)
    a.download = `${colName.value}.json`
    a.click()
    URL.revokeObjectURL(a.href)
    toast.success('Export selesai')
  } catch (e) { toast.error('Gagal export') }
}
async function doImport() {
  let docs
  try { docs = JSON.parse(impJson.value) } catch (e) { toast.error('JSON tidak valid'); return }
  if (!Array.isArray(docs)) { toast.error('JSON harus array'); return }
  try {
    const r = await axios.post(`/content/import/${impCol.value}`, { db: impDb.value, documents: docs, replace: impReplace.value })
    toast.success(`${r.data.inserted} dokumen diimport`)
  } catch (e) { toast.error(e.response?.data?.message || 'Gagal import') }
}

async function loadTrash() {
  try {
    const r = await axios.get(`/content/trash/${dbName.value}/${colName.value}`)
    trash.value = r.data.data || []
  } catch (e) { toast.error('Gagal memuat trash'); trash.value = [] }
}
async function restoreTrash(d) {
  try {
    await axios.post(`/content/trash/${dbName.value}/${colName.value}/${d._id}/restore`)
    toast.success('Dipulihkan'); await loadTrash()
  } catch (e) { toast.error('Gagal memulihkan') }
}
async function forceDelete(d) {
  if (!(await confirmDialog({ title: 'Hapus permanen', message: 'Data tidak bisa dikembalikan. Lanjut?', danger: true }))) return
  try {
    await axios.post(`/content/trash/${dbName.value}/${colName.value}/${d._id}/force-delete`)
    toast.success('Dihapus permanen'); await loadTrash()
  } catch (e) { toast.error('Gagal menghapus') }
}

async function loadRevisions() {
  if (!docId.value) { toast.error('Isi document _id'); return }
  try {
    const r = await axios.get(`/content/revisions/${dbName.value}/${colName.value}/${docId.value}`)
    revisions.value = r.data.data || []
  } catch (e) { toast.error('Gagal memuat revisi'); revisions.value = [] }
}
async function restoreRevision(r) {
  try {
    await axios.post('/content/revisions/restore', { revision_id: r._id })
    toast.success(`Revisi v${r.revision} dipulihkan`); await loadRevisions()
  } catch (e) { toast.error('Gagal memulihkan') }
}

onMounted(() => { loadDbs(); loadHooks() })
</script>

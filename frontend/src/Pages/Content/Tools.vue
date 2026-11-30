<template>
  <div class="space-y-5">
    <section class="hero bg-base-200 rounded-box border border-base-300 py-6">
      <div class="hero-content w-full max-w-none px-6">
        <div class="flex items-center gap-4">
          <div class="grid size-11 place-items-center rounded-box bg-primary text-primary-content"><Wrench class="size-5" /></div>
          <div><h1 class="text-2xl font-bold">Content Tools</h1><p class="text-sm text-base-content/60">Webhook, import/export, trash, dan revisi</p></div>
        </div>
      </div>
    </section>

    <div role="tablist" class="tabs tabs-box bg-base-200 border border-base-300 w-fit">
      <button role="tab" class="tab" :class="{'tab-active':tab==='webhooks'}" @click="tab='webhooks'">Webhook</button>
      <button role="tab" class="tab" :class="{'tab-active':tab==='import'}" @click="tab='import'">Import / Export</button>
      <button role="tab" class="tab" :class="{'tab-active':tab==='trash'}" @click="tab='trash'">Trash</button>
      <button role="tab" class="tab" :class="{'tab-active':tab==='revisions'}" @click="tab='revisions'">Revisi</button>
    </div>

    <section v-if="tab==='webhooks'" class="card card-border bg-base-200">
      <div class="card-body">
        <div class="flex justify-between"><h2 class="card-title text-base">Webhook</h2><button class="btn btn-primary btn-sm" @click="saveHook"><Plus class="size-4" /> Tambah</button></div>
        <div class="grid lg:grid-cols-[minmax(0,1fr)_300px] gap-4">
          <ul class="menu w-full">
            <li v-for="h in hooks" :key="h._id">
              <div class="flex items-center gap-3"><span class="size-2 rounded-full" :class="h.active?'bg-success':'bg-base-content/30'"></span>
                <div class="min-w-0 flex-1"><div class="truncate text-sm">{{ h.name }}</div><div class="font-mono text-[10px] text-base-content/60 truncate">{{ h.url }}</div><div class="text-[10px] text-base-content/50">{{ (h.events||[]).join(', ')||'*' }}</div></div>
                <button class="btn btn-ghost btn-xs" @click="testHook(h)">Test</button><button class="btn btn-ghost btn-xs text-error" @click="deleteHook(h)"><Trash2 class="size-3" /></button>
              </div>
            </li>
            <li v-if="!hooks.length"><span class="text-base-content/50 text-xs">Belum ada webhook.</span></li>
          </ul>
          <div class="space-y-2">
            <fieldset class="fieldset"><legend class="fieldset-legend">Nama</legend><input class="input w-full" v-model="hookForm.name" /></fieldset>
            <fieldset class="fieldset"><legend class="fieldset-legend">URL</legend><input class="input w-full" v-model="hookForm.url" /></fieldset>
            <fieldset class="fieldset"><legend class="fieldset-legend">Events</legend><input class="input w-full" v-model="hookEvents" /></fieldset>
            <fieldset class="fieldset"><legend class="fieldset-legend">Secret</legend><input class="input w-full" v-model="hookForm.secret" /></fieldset>
            <label class="label cursor-pointer justify-start gap-2"><input type="checkbox" class="toggle toggle-primary" v-model="hookForm.active" /><span class="label-text">Aktif</span></label>
          </div>
        </div>
      </div>
    </section>

    <div v-else-if="tab==='import'" class="grid lg:grid-cols-2 gap-4">
      <section class="card card-border bg-base-200"><div class="card-body">
        <h2 class="card-title text-base">Export</h2>
        <fieldset class="fieldset"><legend class="fieldset-legend">Database</legend><select class="select w-full" v-model="dbName"><option v-for="d in dbs" :key="d">{{ d }}</option></select></fieldset>
        <fieldset class="fieldset"><legend class="fieldset-legend">Collection</legend><select class="select w-full" v-model="colName"><option v-for="c in collections" :key="c">{{ c }}</option></select></fieldset>
        <button class="btn btn-primary btn-sm" @click="doExport"><Download class="size-4" /> Download JSON</button>
        <textarea v-if="exportJson" class="textarea w-full font-mono text-xs" rows="10" readonly v-model="exportJson"></textarea>
      </div></section>
      <section class="card card-border bg-base-200"><div class="card-body">
        <h2 class="card-title text-base">Import</h2>
        <fieldset class="fieldset"><legend class="fieldset-legend">Database</legend><select class="select w-full" v-model="impDb"><option v-for="d in dbs" :key="d">{{ d }}</option></select></fieldset>
        <fieldset class="fieldset"><legend class="fieldset-legend">Collection</legend><input class="input w-full" v-model="impCol" /></fieldset>
        <fieldset class="fieldset"><legend class="fieldset-legend">JSON</legend><textarea class="textarea w-full font-mono text-xs" rows="8" v-model="impJson" placeholder='[{"title":"Contoh"}]'></textarea></fieldset>
        <label class="label cursor-pointer justify-start gap-2"><input type="checkbox" class="toggle toggle-primary" v-model="impReplace" /><span class="label-text">Timpa data lama</span></label>
        <button class="btn btn-primary btn-sm" @click="doImport"><Upload class="size-4" /> Import</button>
      </div></section>
    </div>

    <section v-else-if="tab==='trash'" class="card card-border bg-base-200"><div class="card-body">
      <div class="flex flex-wrap gap-3 items-end">
        <fieldset class="fieldset"><legend class="fieldset-legend">Database</legend><select class="select select-sm" v-model="dbName"><option v-for="d in dbs" :key="d">{{ d }}</option></select></fieldset>
        <fieldset class="fieldset"><legend class="fieldset-legend">Collection</legend><select class="select select-sm" v-model="colName"><option v-for="c in collections" :key="c">{{ c }}</option></select></fieldset>
        <button class="btn btn-ghost btn-sm" @click="loadTrash">Muat</button>
      </div>
      <ul class="menu w-full mt-3">
        <li v-for="d in trash" :key="d._id"><div class="flex items-center gap-3"><span class="truncate flex-1">{{ d.title||d.name||d._id }}</span><span class="text-[10px] text-base-content/50">{{ d.deleted_at||'' }}</span><button class="btn btn-ghost btn-xs text-success" @click="restoreTrash(d)">Pulihkan</button><button class="btn btn-ghost btn-xs text-error" @click="forceDelete(d)">Hapus permanen</button></div></li>
        <li v-if="!trash.length"><span class="text-base-content/50 text-xs">Tidak ada dokumen terhapus.</span></li>
      </ul>
    </div></section>

    <section v-else class="card card-border bg-base-200"><div class="card-body">
      <div class="flex flex-wrap gap-3 items-end">
        <fieldset class="fieldset"><legend class="fieldset-legend">Database</legend><select class="select select-sm" v-model="dbName"><option v-for="d in dbs" :key="d">{{ d }}</option></select></fieldset>
        <fieldset class="fieldset"><legend class="fieldset-legend">Collection</legend><select class="select select-sm" v-model="colName"><option v-for="c in collections" :key="c">{{ c }}</option></select></fieldset>
        <fieldset class="fieldset"><legend class="fieldset-legend">Document ID</legend><input class="input input-sm w-52" v-model="docId" /></fieldset>
        <button class="btn btn-ghost btn-sm" @click="loadRevisions">Muat</button>
      </div>
      <ul class="menu w-full mt-3">
        <li v-for="r in revisions" :key="r._id"><div class="flex items-center gap-3"><span class="badge badge-primary badge-sm">v{{ r.revision }}</span><span class="badge badge-ghost badge-xs">{{ r.action }}</span><span class="text-xs text-base-content/60 flex-1">{{ r.note||'—' }} · {{ r.created_at }}</span><button class="btn btn-ghost btn-xs text-success" @click="restoreRevision(r)">Pulihkan</button></div></li>
        <li v-if="!revisions.length"><span class="text-base-content/50 text-xs">Belum ada revisi.</span></li>
      </ul>
    </div></section>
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

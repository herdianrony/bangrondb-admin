<template>
  <div class="space-y-5">
    <section class="hero bg-base-200 rounded-box border border-base-300 py-6">
      <div class="hero-content w-full max-w-none px-6 flex-col lg:flex-row lg:justify-between gap-4">
        <div class="flex items-center gap-4">
          <div class="grid size-11 place-items-center rounded-box bg-primary text-primary-content"><Blocks class="size-5" /></div>
          <div><h1 class="text-2xl font-bold">Engine Types</h1><p class="text-sm text-base-content/60">Definisikan tipe data apa pun — koleksi & CRUD otomatis</p></div>
        </div>
        <button class="btn btn-primary" @click="showNew=true"><Plus class="size-4" /> Tipe Baru</button>
      </div>
    </section>

    <div class="grid lg:grid-cols-[280px_minmax(0,1fr)] gap-4 items-start">
      <section class="card card-bordered bg-base-200">
        <div class="card-body">
          <h2 class="card-title text-base">Tipe <span class="badge badge-ghost badge-sm">{{ types.length }}</span></h2>
          <ul class="menu w-full">
            <li v-for="t in types" :key="t.handle">
              <button :class="current?.handle===t.handle?'active':''" @click="select(t)"><Box class="size-4" />{{ t.label }}<span class="badge badge-ghost badge-xs ml-auto">{{ t.handle }}</span></button>
            </li>
            <li v-if="!types.length"><span class="text-base-content/50 text-xs">Belum ada tipe.</span></li>
          </ul>
        </div>
      </section>

      <div v-if="current" class="space-y-4">
        <section class="card card-bordered bg-base-200">
          <div class="card-body">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div><h2 class="card-title text-base">{{ current.label }}</h2><p class="text-xs text-base-content/60">{{ current.description || current.handle }} · {{ dataList.total }} record</p></div>
              <div class="card-actions">
                <button class="btn btn-ghost btn-sm" @click="showSchema=!showSchema"><Code2 class="size-4" /> Schema</button>
                <button class="btn btn-primary btn-sm" @click="showAdd=true"><Plus class="size-4" /> Tambah Data</button>
              </div>
            </div>
            <div v-if="showSchema" class="space-y-2">
              <textarea class="textarea w-full font-mono text-xs" rows="8" v-model="schemaJson"></textarea>
              <button class="btn btn-ghost btn-sm" @click="saveSchema">Simpan Schema</button>
            </div>
          </div>
        </section>

        <section class="card card-bordered bg-base-200">
          <div class="card-body">
            <div class="overflow-x-auto rounded-box border border-base-300">
              <table class="table table-zebra table-sm">
                <thead><tr><th v-for="f in fieldNames" :key="f">{{ f }}</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                  <tr v-for="(d,i) in dataList.data" :key="d._id||i">
                    <td v-for="f in fieldNames" :key="f" class="max-w-xs truncate">{{ display(d[f]) }}</td>
                    <td class="text-right"><button class="btn btn-ghost btn-xs text-error" @click="removeRow(d)"><Trash2 class="size-3.5" /></button></td>
                  </tr>
                  <tr v-if="!dataList.data.length"><td :colspan="fieldNames.length+1" class="text-center text-base-content/60 py-8">Belum ada data.</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </div>
      <div v-else class="card card-bordered bg-base-200"><div class="card-body text-center text-base-content/60">Pilih tipe untuk melihat datanya.</div></div>
    </div>

    <div v-if="showNew" class="modal modal-open">
      <div class="modal-box max-w-xl">
        <h3 class="font-bold text-lg">Daftarkan Tipe Baru</h3>
        <div class="grid sm:grid-cols-2 gap-3 mt-4">
          <fieldset class="fieldset"><legend class="fieldset-legend">Handle</legend><input class="input w-full font-mono" v-model="newType.handle" placeholder="products" /></fieldset>
          <fieldset class="fieldset"><legend class="fieldset-legend">Label</legend><input class="input w-full" v-model="newType.label" placeholder="Products" /></fieldset>
        </div>
        <fieldset class="fieldset"><legend class="fieldset-legend">Deskripsi</legend><input class="input w-full" v-model="newType.description" /></fieldset>
        <fieldset class="fieldset"><legend class="fieldset-legend">Fields (JSON)</legend><textarea class="textarea w-full font-mono text-xs" rows="10" v-model="newFields"></textarea></fieldset>
        <div class="modal-action"><button class="btn btn-ghost" @click="showNew=false">Batal</button><button class="btn btn-primary" @click="createType">Daftarkan</button></div>
      </div>
      <div class="modal-backdrop" @click="showNew=false"></div>
    </div>

    <div v-if="showAdd && current" class="modal modal-open">
      <div class="modal-box max-w-lg">
        <h3 class="font-bold text-lg">Tambah Data — {{ current.label }}</h3>
        <div class="space-y-3 mt-4">
          <fieldset v-for="f in fieldNames" :key="f" class="fieldset">
            <legend class="fieldset-legend">{{ f }}</legend>
            <select v-if="fieldDefs[f]?.type==='enum'" class="select w-full" v-model="newRow[f]"><option v-for="o in (fieldDefs[f].options||[])" :key="o">{{ o }}</option></select>
            <input v-else-if="fieldDefs[f]?.type==='bool'" type="checkbox" class="toggle toggle-primary" v-model="newRow[f]" />
            <textarea v-else-if="fieldDefs[f]?.type==='text'" class="textarea w-full" rows="3" v-model="newRow[f]"></textarea>
            <input v-else class="input w-full" v-model="newRow[f]" />
          </fieldset>
        </div>
        <div class="modal-action"><button class="btn btn-ghost" @click="showAdd=false">Batal</button><button class="btn btn-primary" @click="createRow">Simpan</button></div>
      </div>
      <div class="modal-backdrop" @click="showAdd=false"></div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { Blocks, Box, Plus } from '@lucide/vue'
import { useToast } from '@/composables/useToast'
import { confirm as confirmDialog } from '@/composables/useConfirm'

const toast = useToast()
const types = ref([])
const current = ref(null)
const dataList = ref({ data: [], total: 0 })
const showNew = ref(false)
const showAdd = ref(false)
const showSchema = ref(false)
const schemaJson = ref('{}')
const newType = ref({ handle: '', label: '', description: '' })
const newFields = ref('{"name":{"type":"string","required":true}}')
const newRow = ref({})

const fieldDefs = computed(() => current.value?.fields || {})
const fieldNames = computed(() => Object.keys(fieldDefs.value))
function display(v) {
  if (v === null || v === undefined) return '—'
  return typeof v === 'object' ? JSON.stringify(v) : String(v)
}

async function load() {
  try {
    const r = await axios.get('/engine/types')
    types.value = r.data.data || []
    if (types.value.length) select(types.value[0])
  } catch (e) { toast.error('Gagal memuat tipe') }
}
function select(t) {
  current.value = t
  schemaJson.value = JSON.stringify(t.fields || {}, null, 2)
  showSchema.value = false
  loadData()
}
async function loadData() {
  if (!current.value) return
  try {
    const r = await axios.get(`/engine/data/${current.value.handle}?limit=100`)
    dataList.value = { data: r.data.data || [], total: r.data.total || 0 }
  } catch (e) { toast.error('Gagal memuat data'); dataList.value = { data: [], total: 0 } }
}

async function createType() {
  let fields
  try { fields = JSON.parse(newFields.value) } catch (e) { toast.error('Fields JSON tidak valid'); return }
  try {
    await axios.post('/engine/types', { ...newType.value, fields })
    toast.success('Tipe terdaftar — koleksi & CRUD otomatis tersedia')
    showNew.value = false
    newType.value = { handle: '', label: '', description: '' }
    await load()
  } catch (e) { toast.error(e.response?.data?.message || 'Gagal mendaftarkan tipe') }
}

async function saveSchema() {
  let fields
  try { fields = JSON.parse(schemaJson.value) } catch (e) { toast.error('Schema JSON tidak valid'); return }
  try {
    await axios.put(`/engine/types/${current.value.handle}`, { fields })
    toast.success('Schema disimpan & blind index diperbarui')
    await load()
  } catch (e) { toast.error('Gagal menyimpan schema') }
}

async function createRow() {
  try {
    await axios.post(`/engine/data/${current.value.handle}`, newRow.value)
    toast.success('Data disimpan')
    newRow.value = {}
    showAdd.value = false
    await loadData()
  } catch (e) { toast.error(e.response?.data?.message || 'Gagal menyimpan data') }
}

async function removeRow(d) {
  if (!(await confirmDialog({ title: 'Hapus data', message: 'Hapus record ini?', danger: true }))) return
  try {
    await axios.delete(`/engine/data/${current.value.handle}/${d._id}`)
    await loadData()
  } catch (e) { toast.error('Gagal menghapus') }
}

onMounted(load)
</script>

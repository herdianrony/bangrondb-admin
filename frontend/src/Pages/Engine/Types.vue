<template>
  <div class="space-y-5 animate-fade-in">
    <div class="flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-500/15 to-sky-600/10 border border-cyan-500/20 grid place-items-center">
        <Blocks class="w-5 h-5 text-cyan-300" />
      </div>
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-white">Engine Types</h1>
        <p class="text-slate-500 text-sm mt-0.5">Definisikan tipe data apa pun — koleksi, schema, dan CRUD otomatis dibuat</p>
      </div>
      <button class="ml-auto btn flex items-center gap-2" @click="showNew=true"><Plus :size="15" /> Tipe Baru</button>
    </div>

    <div class="grid lg:grid-cols-[280px_minmax(0,1fr)] gap-4 items-start">
      <div class="card">
        <h2 class="text-sm font-semibold text-slate-200 mb-3">Tipe terdaftar <span class="text-slate-500 font-normal">({{ types.length }})</span></h2>
        <div class="space-y-1.5">
          <button v-for="t in types" :key="t.handle"
                  class="w-full flex items-center gap-2 px-3 py-2.5 rounded-lg border text-left transition-colors"
                  :class="current?.handle===t.handle ? 'border-cyan-500/40 bg-cyan-500/[0.07]' : 'border-white/[0.06] bg-white/[0.02] hover:border-white/15'"
                  @click="select(t)">
            <Box :size="14" class="text-cyan-300" />
            <span class="text-sm text-slate-200 truncate">{{ t.label }}</span>
            <span class="ml-auto text-[10px] text-slate-600 font-mono">{{ t.handle }}</span>
          </button>
        </div>
        <div v-if="types.length===0" class="text-center py-10 text-slate-500 text-xs">Belum ada tipe.</div>
      </div>

      <div v-if="current" class="space-y-4">
        <div class="card">
          <div class="flex items-center justify-between">
            <div>
              <h2 class="text-sm font-semibold text-slate-100">{{ current.label }}</h2>
              <p class="text-[11px] text-slate-500">{{ current.description || current.handle }} · {{ dataList.total || 0 }} record</p>
            </div>
            <div class="flex gap-2">
              <button class="btn-ghost-sm" @click="showSchema=!showSchema">Schema</button>
              <button class="btn-sm flex items-center gap-1.5" @click="showAdd=true"><Plus :size="13" /> Tambah Data</button>
            </div>
          </div>
          <div v-if="showSchema" class="mt-3 pt-3 border-t border-white/[0.06]">
            <textarea v-model="schemaJson" class="input text-xs font-mono" rows="8"></textarea>
            <button class="btn-ghost-sm mt-2" @click="saveSchema">Simpan Schema</button>
          </div>
        </div>

        <div class="card">
          <div v-if="dataList.data.length===0" class="text-center py-12 text-slate-500 text-sm">Belum ada data untuk tipe ini.</div>
          <div v-else class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead>
                <tr class="text-left text-[11px] uppercase tracking-wider text-slate-500 border-b border-white/[0.07]">
                  <th v-for="f in fieldNames" :key="f" class="px-3 py-2 font-medium">{{ f }}</th>
                  <th class="px-3 py-2"></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(d,i) in dataList.data" :key="d._id||i" class="border-b border-white/[0.04] hover:bg-white/[0.02]">
                  <td v-for="f in fieldNames" :key="f" class="px-3 py-2 text-slate-300 max-w-xs truncate">{{ display(d[f]) }}</td>
                  <td class="px-3 py-2 text-right">
                    <button class="text-[11px] text-red-400 hover:text-red-300" @click="removeRow(d)">Hapus</button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div v-else class="card text-center py-16 text-slate-500 text-sm">Pilih tipe untuk melihat datanya.</div>
    </div>

    <!-- New type modal -->
    <div v-if="showNew" class="fixed inset-0 z-50 bg-black/70 grid place-items-center p-4" @click.self="showNew=false">
      <div class="card w-full max-w-xl space-y-3">
        <h2 class="text-sm font-semibold text-slate-100">Daftarkan Tipe Baru</h2>
        <div class="grid grid-cols-2 gap-3">
          <div><label class="section-label">Handle</label><input v-model="newType.handle" class="input text-sm font-mono" placeholder="products" /></div>
          <div><label class="section-label">Label</label><input v-model="newType.label" class="input text-sm" placeholder="Products" /></div>
        </div>
        <div><label class="section-label">Deskripsi</label><input v-model="newType.description" class="input text-sm" /></div>
        <div>
          <label class="section-label">Fields (JSON)</label>
          <textarea v-model="newFields" class="input text-xs font-mono" rows="10"></textarea>
          <p class="text-[10px] text-slate-600 mt-1">Contoh: {"name":{"type":"string","required":true},"price":{"type":"int","filterable":true}}</p>
        </div>
        <div class="flex justify-end gap-2">
          <button class="btn-ghost-sm" @click="showNew=false">Batal</button>
          <button class="btn-sm" @click="createType">Daftarkan</button>
        </div>
      </div>
    </div>

    <!-- Add row modal -->
    <div v-if="showAdd && current" class="fixed inset-0 z-50 bg-black/70 grid place-items-center p-4" @click.self="showAdd=false">
      <div class="card w-full max-w-lg space-y-3">
        <h2 class="text-sm font-semibold text-slate-100">Tambah Data — {{ current.label }}</h2>
        <div v-for="f in fieldNames" :key="f">
          <label class="section-label">{{ f }}</label>
          <select v-if="fieldDefs[f]?.type==='enum'" v-model="newRow[f]" class="input text-sm">
            <option v-for="o in (fieldDefs[f].options||[])" :key="o" :value="o">{{ o }}</option>
          </select>
          <input v-else-if="fieldDefs[f]?.type==='bool'" type="checkbox" v-model="newRow[f]" class="rounded" />
          <textarea v-else-if="fieldDefs[f]?.type==='text'" v-model="newRow[f]" class="input text-sm" rows="3"></textarea>
          <input v-else v-model="newRow[f]" class="input text-sm" :type="fieldDefs[f]?.type==='int'?'number':'text'" />
        </div>
        <div class="flex justify-end gap-2">
          <button class="btn-ghost-sm" @click="showAdd=false">Batal</button>
          <button class="btn-sm" @click="createRow">Simpan</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { Blocks, Box, Plus } from 'lucide-vue-next'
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

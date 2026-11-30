<template>
  <div class="space-y-5">
    <div class="flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500/15 to-orange-600/10 border border-warning grid place-items-center">
        <Settings2 class="w-5 h-5 text-warning" />
      </div>
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Singletons</h1>
        <p class="text-base-content/55 text-sm mt-0.5">Dokumen tunggal untuk pengaturan global — seperti Cockpit Singletons</p>
      </div>
    </div>

    <div class="grid lg:grid-cols-[280px_minmax(0,1fr)] gap-4 items-start">
      <div class="card">
        <h2 class="text-sm font-semibold text-base-content mb-3">Daftar Singleton</h2>
        <div class="space-y-1.5">
          <button v-for="s in items" :key="s._id"
                  class="w-full flex items-center gap-2 px-3 py-2.5 rounded-lg border text-left transition-colors"
                  :class="current?._id === s._id ? 'border-warning bg-warning/[0.07]' : 'border-base-300/40 bg-base-300/20 hover:border-base-300/60'"
                  @click="select(s)">
            <component :is="iconFor(s.icon)" :size="14" class="text-warning" />
            <span class="text-sm text-base-content">{{ s.label || s.name }}</span>
            <span class="ml-auto text-[10px] text-base-content/50 font-mono">{{ s.handle }}</span>
          </button>
        </div>
        <div v-if="items.length === 0" class="text-center py-10 text-base-content/55 text-xs">Belum ada singleton.</div>
      </div>

      <div v-if="current" class="card">
        <div class="flex items-center justify-between mb-4">
          <div>
            <h2 class="text-sm font-semibold text-base-content">{{ current.label || current.name }}</h2>
            <p class="text-[11px] text-base-content/55">{{ current.description || current.handle }}</p>
          </div>
          <div class="flex gap-2">
            <button class="btn btn-ghost btn-sm" @click="copyJson">Salin JSON</button>
            <button class="btn-sm flex items-center gap-1.5" @click="save" :disabled="busy"><Save :size="13" /> Simpan</button>
          </div>
        </div>

        <div v-if="schemaFields.length" class="grid sm:grid-cols-2 gap-3">
          <div v-for="(def, key) in schemaFields" :key="key">
            <label class="block text-xs font-medium text-base-content/60 mb-1.5">{{ def.label || key }}</label>
            <select v-if="def.type === 'enum'" v-model="data[key]" class="input text-sm">
              <option v-for="o in (def.options || [])" :key="o" :value="o">{{ o }}</option>
            </select>
            <input v-else-if="def.type === 'bool' || def.type === 'boolean'" type="checkbox" v-model="data[key]" class="rounded" />
            <textarea v-else-if="def.type === 'text'" v-model="data[key]" class="input text-sm" rows="4"></textarea>
            <textarea v-else-if="def.type === 'object'" v-model="jsonFields[key]" class="input text-sm font-mono" rows="4" @change="parseJsonField(key)"></textarea>
            <input v-else v-model="data[key]" class="input text-sm" :type="def.type === 'int' ? 'number' : 'text'" />
          </div>
        </div>
        <div v-else class="text-base-content/55 text-sm">Singleton ini belum punya schema. Data mentah:</div>

        <div class="mt-4">
          <label class="block text-xs font-medium text-base-content/60 mb-1.5">Raw data (JSON)</label>
          <textarea v-model="rawJson" class="input text-sm font-mono" rows="8" @change="parseRaw"></textarea>
          <p v-if="rawError" class="text-[11px] text-error mt-1">{{ rawError }}</p>
        </div>
      </div>
      <div v-else class="card text-center py-16 text-base-content/55 text-sm">Pilih singleton di sebelah kiri.</div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { Settings2, Save, Settings, SlidersHorizontal, Box } from '@lucide/vue'
import { useToast } from '@/composables/useToast'

const toast = useToast()
const items = ref([])
const current = ref(null)
const data = ref({})
const rawJson = ref('{}')
const rawError = ref('')
const busy = ref(false)
const jsonFields = ref({})

const schemaFields = computed(() => current.value?.schema || {})

function iconFor(name) {
  return ({ Settings, SlidersHorizontal })[name] || Box
}

function select(s) {
  current.value = s
  data.value = JSON.parse(JSON.stringify(s.data || {}))
  syncRaw()
  jsonFields.value = {}
  for (const [k, v] of Object.entries(data.value)) {
    if (typeof v === 'object' && v !== null) jsonFields.value[k] = JSON.stringify(v, null, 2)
  }
}
function syncRaw() { rawJson.value = JSON.stringify(data.value, null, 2); rawError.value = '' }
function parseRaw() {
  try { data.value = JSON.parse(rawJson.value); rawError.value = '' }
  catch (e) { rawError.value = e.message }
}
function parseJsonField(key) {
  try { data.value[key] = JSON.parse(jsonFields.value[key]); rawError.value = ''; syncRaw() }
  catch (e) { rawError.value = `Field ${key}: ${e.message}` }
}

async function load() {
  try {
    const r = await axios.get('/content/singletons?limit=100')
    items.value = r.data.data || []
    if (items.value.length) select(items.value[0])
  } catch (e) { toast.error('Gagal memuat singleton') }
}

async function save() {
  if (rawError.value) { toast.error('Perbaiki JSON dulu'); return }
  busy.value = true
  try {
    const r = await axios.post(`/content/singletons/${current.value.handle}`, data.value)
    current.value = r.data.singleton
    toast.success('Singleton disimpan')
    await load()
  } catch (e) { toast.error(e.response?.data?.message || 'Gagal menyimpan') }
  finally { busy.value = false }
}

async function copyJson() {
  try { await navigator.clipboard.writeText(JSON.stringify(data.value, null, 2)); toast.success('JSON disalin') }
  catch (e) { toast.info('Salin manual dari textarea') }
}

onMounted(load)
</script>

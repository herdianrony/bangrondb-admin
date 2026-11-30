<template>
  <div class="space-y-5 animate-fade-in">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-secondary to-secondary border border-secondary grid place-items-center">
          <component :is="iconFor(addon?.icon)" :size="20" class="text-secondary" />
        </div>
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-bold tracking-tight text-base-content">{{ page.label || page.handle }}</h1>
            <span class="badge badge-outline text-[10px]">addon · {{ addon.slug }}</span>
          </div>
          <p class="text-base-content/55 text-sm mt-0.5">{{ page.description || addon.label }}</p>
        </div>
      </div>
      <div class="flex flex-wrap gap-2">
        <button v-for="a in (page.actions || [])" :key="a.action" class="btn btn-ghost btn-sm" @click="runAction(a)">
          <component :is="iconFor(a.icon)" :size="13" /> {{ a.label }}
        </button>
        <button v-if="page.collection" class="btn btn-ghost btn-sm" @click="load"><RefreshCw :size="13" :class="{ 'animate-spin': busy }" /> Refresh</button>
      </div>
    </div>

    <div v-if="error" class="card border-error text-sm text-error">{{ error }}</div>

    <div v-if="stats.length" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div v-for="s in stats" :key="s.label" class="card">
        <div class="text-[11px] text-base-content/55 uppercase tracking-wider">{{ s.label }}</div>
        <div class="text-2xl font-bold text-base-content mt-1">{{ s.value }}</div>
      </div>
    </div>

    <div v-if="notice" class="card text-sm text-base-content">{{ notice }}</div>

    <div v-if="page.collection" class="card">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-semibold text-base-content">Data <span class="text-base-content/55 font-normal">({{ total }})</span></h2>
        <input v-model="search" placeholder="Cari…" class="input text-sm w-52" />
      </div>
      <div v-if="filtered.length===0" class="text-center py-12 text-base-content/55 text-sm">Belum ada data.</div>
      <div v-else class="overflow-x-auto">
        <table class="table table-zebra table-sm w-full">
          <thead>
            <tr class="text-left text-[11px] uppercase tracking-wider text-base-content/55 border-b border-base-300/40">
              <th v-for="f in columns" :key="f.name" class="px-3 py-2 font-medium">{{ f.label || f.name }}</th>
              <th class="px-3 py-2"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(d, i) in filtered" :key="d._id || i" class="border-b border-base-300/40 hover:bg-base-300/20">
              <td v-for="f in columns" :key="f.name" class="px-3 py-2.5 text-base-content max-w-xs truncate">
                {{ display(d[f.name], f.type) }}
              </td>
              <td class="px-3 py-2.5 text-right">
                <button v-if="page.rowActions" v-for="a in page.rowActions" :key="a.action"
                        class="text-[11px] text-primary hover:text-primary ml-2"
                        @click="runAction(a, d)">{{ a.label }}</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import {
  RefreshCw, Inbox, Box, Calendar, FileText, Users, ShoppingCart,
  Activity, Settings, Play, Trash2, Check
} from '@lucide/vue'
import { useToast } from '@/composables/useToast'
import { confirm as confirmDialog } from '@/composables/useConfirm'

const props = defineProps({ addon: Object, page: Object })
const toast = useToast()
const stats = ref([])
const documents = ref([])
const total = ref(0)
const search = ref('')
const busy = ref(false)
const error = ref('')
const notice = ref('')

const columns = computed(() => props.page?.fields || [])
const filtered = computed(() => {
  const q = search.value.trim().toLowerCase()
  if (!q) return documents.value
  return documents.value.filter(d => JSON.stringify(d).toLowerCase().includes(q))
})

function iconFor(name) {
  return ({ Inbox, Calendar, FileText, Users, ShoppingCart, Activity, Settings, Play, Trash2, Check })[name] || Box
}
function display(v, type) {
  if (v === null || v === undefined) return '—'
  if (type === 'bool') return v ? 'Ya' : 'Tidak'
  if (typeof v === 'object') return JSON.stringify(v)
  return String(v)
}

async function load() {
  busy.value = true
  error.value = ''
  try {
    const r = await axios.get(`/addons/api/${props.addon.slug}/pages/${props.page.handle}`)
    stats.value = r.data.stats || []
    documents.value = r.data.documents || []
    total.value = r.data.total || 0
    notice.value = r.data.notice || ''
  } catch (e) {
    error.value = e.response?.data?.message || 'Gagal memuat halaman addon'
  } finally { busy.value = false }
}

async function runAction(action, row) {
  if (action.confirm && !(await confirmDialog({
    title: action.label, message: action.confirm, danger: !!action.danger
  }))) return
  try {
    const payload = { ...(action.payload || {}) }
    if (row?._id) payload.id = row._id
    const r = await axios.post(`/addons/${props.addon.slug}/action/${action.action}`, payload)
    toast.success(r.data?.message || `${action.label} berhasil`)
    await load()
  } catch (e) {
    toast.error(e.response?.data?.message || 'Aksi gagal')
  }
}

onMounted(load)
</script>

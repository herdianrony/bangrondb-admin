<template>
  <div class="space-y-5 animate-fade-in">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-success to-success border border-success grid place-items-center">
          <ImageIcon class="w-5 h-5 text-success" />
        </div>
        <div>
          <h1 class="text-2xl font-bold tracking-tight text-base-content">Media Library</h1>
          <p class="text-base-content/55 text-sm mt-0.5">Upload aset, kelola alt text, dan dapatkan URL thumbnail</p>
        </div>
      </div>
      <label class="btn flex items-center gap-2 cursor-pointer">
        <Upload :size="15" /> Upload
        <input type="file" class="hidden" multiple @change="uploadFiles" />
      </label>
    </div>

    <div v-if="uploading" class="card text-sm text-primary">Mengunggah {{ uploadCount }} file…</div>

    <div class="card">
      <div class="flex flex-wrap items-center gap-3 mb-4">
        <input v-model="search" placeholder="Cari nama / alt…" class="input text-sm w-56" />
        <select v-model="folder" class="input text-sm w-40">
          <option value="">Semua folder</option>
          <option v-for="f in folders" :key="f" :value="f">{{ f }}</option>
        </select>
        <span class="ml-auto text-xs text-base-content/55">{{ filtered.length }} aset</span>
      </div>

      <div v-if="filtered.length === 0" class="text-center py-14 text-base-content/55 text-sm">
        Belum ada aset. Klik <span class="text-success">Upload</span> untuk menambahkan.
      </div>
      <div v-else class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        <div v-for="m in filtered" :key="m._id"
             class="group rounded-xl border border-base-300/40 bg-base-300/20 overflow-hidden hover:border-success transition-colors">
          <div class="aspect-square bg-base-200 grid place-items-center overflow-hidden">
            <img v-if="isImage(m)" :src="assetUrl(m._id, 240, 240)" :alt="m.alt || m.name" class="w-full h-full object-cover" />
            <FileText v-else class="w-9 h-9 text-base-content/50" />
          </div>
          <div class="p-2.5">
            <div class="text-[12px] text-base-content truncate" :title="m.name">{{ m.name }}</div>
            <div class="text-[10px] text-base-content/55 mt-0.5">{{ formatSize(m.size) }} · {{ m.folder }}</div>
            <input v-model="m.alt" class="input text-[11px] mt-2 !py-1" placeholder="Alt text" @change="saveAlt(m)" />
            <div class="flex items-center gap-1 mt-2">
              <button class="text-[10px] text-primary hover:text-primary truncate flex-1 text-left" @click="copyUrl(m)">Salin URL</button>
              <button class="text-[10px] text-error hover:text-error" @click="remove(m)">Hapus</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { Image as ImageIcon, Upload, FileText } from '@lucide/vue'
import { useToast } from '@/composables/useToast'
import { confirm as confirmDialog } from '@/composables/useConfirm'

const toast = useToast()
const items = ref([])
const search = ref('')
const folder = ref('')
const uploading = ref(false)
const uploadCount = ref(0)

const folders = computed(() => [...new Set(items.value.map(m => m.folder || '/'))].sort())
const filtered = computed(() => {
  const q = search.value.trim().toLowerCase()
  return items.value.filter(m => {
    if (folder.value && (m.folder || '/') !== folder.value) return false
    if (!q) return true
    return (m.name || '').toLowerCase().includes(q) || (m.alt || '').toLowerCase().includes(q)
  })
})

function isImage(m) { return (m.mime || '').startsWith('image/') }
function formatSize(n) {
  if (!n) return '—'
  return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.round(n / 1024) + ' KB'
}
function assetUrl(id, w, h) {
  const q = w || h ? `?w=${w || ''}&h=${h || ''}` : ''
  return `/content/assets/${id}${q}`
}

async function load() {
  try {
    const r = await axios.get('/content/media?limit=200')
    items.value = r.data.data || []
  } catch (e) { toast.error('Gagal memuat media') }
}

async function uploadFiles(e) {
  const files = Array.from(e.target.files || [])
  if (!files.length) return
  uploading.value = true
  uploadCount.value = files.length
  for (const f of files) {
    const fd = new FormData()
    fd.append('file', f)
    fd.append('folder', folder.value || '/')
    try { await axios.post('/content/assets/upload', fd) } catch (err) { toast.error(`Gagal upload ${f.name}`) }
  }
  toast.success(`${files.length} file diunggah`)
  uploading.value = false
  uploadCount.value = 0
  e.target.value = ''
  await load()
}

async function saveAlt(m) {
  try {
    await axios.put(`/content/media/${m._id}`, m)
    toast.success('Alt text disimpan')
  } catch (e) { toast.error('Gagal menyimpan') }
}

async function remove(m) {
  if (!(await confirmDialog({ title: 'Hapus aset', message: `Hapus "${m.name}"?`, danger: true }))) return
  try {
    await axios.delete(`/content/media/${m._id}`)
    toast.success('Aset dihapus dari library')
    await load()
  } catch (e) { toast.error('Gagal menghapus') }
}

async function copyUrl(m) {
  const url = window.location.origin + assetUrl(m._id)
  try {
    await navigator.clipboard.writeText(url)
    toast.success('URL disalin')
  } catch (e) { toast.info(url) }
}

onMounted(load)
</script>

<template>
  <div class="space-y-5">
    <section class="hero bg-base-200 rounded-box border border-base-300 py-6">
      <div class="hero-content w-full max-w-none px-6 flex-col lg:flex-row lg:justify-between gap-4">
        <div class="flex items-center gap-4">
          <div class="grid size-11 place-items-center rounded-box bg-primary text-primary-content"><ImageIcon class="size-5" /></div>
          <div><h1 class="text-2xl font-bold">Media Library</h1><p class="text-sm text-base-content/60">Upload aset, alt text, dan thumbnail otomatis</p></div>
        </div>
        <label class="btn btn-primary cursor-pointer"><Upload class="size-4" /> Upload<input type="file" class="hidden" multiple @change="uploadFiles" /></label>
      </div>
    </section>

    <div v-if="uploading" role="alert" class="alert alert-info"><span class="loading loading-spinner loading-sm"></span>Mengunggah {{ uploadCount }} file…</div>

    <section class="card card-border bg-base-200">
      <div class="card-body">
        <div class="flex flex-wrap gap-3 items-end">
          <fieldset class="fieldset"><legend class="fieldset-legend">Cari</legend><label class="input input-sm"><Search class="size-3.5 opacity-60" /><input v-model="search" placeholder="Nama / alt…" /></label></fieldset>
          <fieldset class="fieldset"><legend class="fieldset-legend">Folder</legend><select class="select select-sm w-40" v-model="folder"><option value="">Semua folder</option><option v-for="f in folders" :key="f" :value="f">{{ f }}</option></select></fieldset>
          <span class="badge badge-ghost ml-auto">{{ filtered.length }} aset</span>
        </div>

        <div v-if="!filtered.length" class="text-center py-14 text-base-content/60">Belum ada aset. Klik Upload untuk menambahkan.</div>
        <div v-else class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
          <div v-for="m in filtered" :key="m._id" class="card card-border bg-base-100 shadow-sm">
            <figure class="aspect-square bg-base-300 overflow-hidden">
              <img v-if="isImage(m)" :src="assetUrl(m._id,240,240)" :alt="m.alt||m.name" class="w-full h-full object-cover" />
              <FileText v-else class="size-10 text-base-content/40" />
            </figure>
            <div class="card-body p-3 gap-2">
              <h3 class="card-title text-xs truncate" :title="m.name">{{ m.name }}</h3>
              <p class="text-[10px] text-base-content/60">{{ formatSize(m.size) }} · {{ m.folder }}</p>
              <input class="input input-xs w-full" v-model="m.alt" placeholder="Alt text" @change="saveAlt(m)" />
              <div class="card-actions justify-end">
                <button class="btn btn-ghost btn-xs" @click="copyUrl(m)">URL</button>
                <button class="btn btn-ghost btn-xs text-error" @click="remove(m)"><Trash2 class="size-3" /></button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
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

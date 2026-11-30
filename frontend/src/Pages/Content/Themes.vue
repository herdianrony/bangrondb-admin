<template>
  <div class="space-y-5 animate-fade-in">
    <div class="flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-secondary to-purple-600/10 border border-secondary grid place-items-center">
        <Palette class="w-5 h-5 text-secondary" />
      </div>
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Themes</h1>
        <p class="text-base-content/55 text-sm mt-0.5">Aktifkan tema, ubah opsi, dan lihat hasil render halaman</p>
      </div>
      <a href="/t/tentang" target="_blank" class="ml-auto btn btn-ghost btn-sm flex items-center gap-1.5"><ExternalLink :size="13" /> Lihat situs</a>
    </div>

    <div class="grid lg:grid-cols-[minmax(0,1fr)_320px] gap-4 items-start">
      <div class="grid sm:grid-cols-2 gap-3">
        <div v-for="t in themes" :key="t.slug"
             class="rounded-xl border p-4 transition-colors"
             :class="t.active ? 'border-secondary bg-secondary/[0.07]' : 'border-base-300/40 bg-base-300/20 hover:border-base-300/60'">
          <div class="flex items-start justify-between">
            <div>
              <div class="flex items-center gap-2">
                <h2 class="text-sm font-semibold text-base-content">{{ t.label || t.name }}</h2>
                <span v-if="t.active" class="badge badge-success text-[10px]">aktif</span>
              </div>
              <p class="text-[11px] text-base-content/55 mt-1">{{ t.description }}</p>
              <p class="text-[10px] text-base-content/50 font-mono mt-2">{{ t.slug }} · v{{ t.version }}</p>
            </div>
            <Palette :size="18" class="text-base-content/50" />
          </div>
          <div class="flex gap-2 mt-4">
            <button v-if="!t.active" class="btn-sm" @click="activate(t)">Aktifkan</button>
            <button v-else class="btn-ghost-sm" @click="select(t)">Opsi</button>
            <a :href="`/t/tentang`" target="_blank" class="btn-ghost-sm flex items-center gap-1"><ExternalLink :size="12" /> Preview</a>
          </div>
        </div>
      </div>

      <div v-if="current" class="card">
        <h2 class="text-sm font-semibold text-base-content mb-1">Opsi: {{ current.label }}</h2>
        <p class="text-[11px] text-base-content/55 mb-3">Disimpan di <code class="font-mono">storage/config/theme.json</code></p>
        <div class="space-y-3">
          <div v-for="(def, key) in (current.options || {})" :key="key">
            <label class="section-label">{{ def.label || key }}</label>
            <input v-if="def.type === 'color'" type="color" v-model="optionValues[key]" class="input h-10 !p-1" />
            <input v-else-if="def.type === 'bool' || def.type === 'boolean'" type="checkbox" v-model="optionValues[key]" class="rounded" />
            <input v-else v-model="optionValues[key]" class="input text-sm" />
          </div>
          <div v-if="!Object.keys(current.optionsSchema || current.options_def || {}).length" class="text-xs text-base-content/50">Tema ini tidak mendefinisikan opsi.</div>
          <button class="btn-sm w-full" @click="saveOptions" :disabled="busy">Simpan Opsi</button>
        </div>
      </div>
      <div v-else class="card text-center py-12 text-base-content/55 text-sm">Pilih tema untuk mengedit opsi.</div>
    </div>

    <div class="card">
      <h2 class="text-sm font-semibold text-base-content mb-2">Template hierarchy</h2>
      <p class="text-xs text-base-content/55 leading-relaxed">
        <code class="font-mono">page-{slug}.php</code> → <code class="font-mono">page-{id}.php</code> →
        <code class="font-mono">page-{template}.php</code> → <code class="font-mono">page.php</code> →
        <code class="font-mono">index.php</code>. Tema juga bisa meng-override render blok lewat
        <code class="font-mono">functions.php</code>.
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { Palette, ExternalLink } from '@lucide/vue'
import { useToast } from '@/composables/useToast'

const toast = useToast()
const themes = ref([])
const current = ref(null)
const optionValues = ref({})
const busy = ref(false)

function select(t) {
  current.value = t
  optionValues.value = { ...(t.settings || {}) }
}

async function load() {
  try {
    const r = await axios.get('/themes')
    themes.value = r.data.themes || []
    const active = themes.value.find(t => t.active)
    if (active) select(active)
  } catch (e) { toast.error('Gagal memuat tema') }
}

async function activate(t) {
  try {
    await axios.post(`/themes/${t.slug}/activate`)
    toast.success(`Tema ${t.label} diaktifkan`)
    await load()
  } catch (e) { toast.error('Gagal mengaktifkan tema') }
}

async function saveOptions() {
  if (!current.value) return
  busy.value = true
  try {
    await axios.post(`/themes/${current.value.slug}/options`, optionValues.value)
    toast.success('Opsi tema disimpan')
    await load()
  } catch (e) { toast.error('Gagal menyimpan opsi') }
  finally { busy.value = false }
}

onMounted(load)
</script>
